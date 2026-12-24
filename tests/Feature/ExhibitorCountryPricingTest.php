<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentRequest;
use App\Models\Exhibitor;
use App\Models\User;
use App\Models\Space;
use App\Services\OrderService;
use App\Support\ExhibitorPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExhibitorCountryPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_country_selects_mad_or_eur_and_the_full_iso_alpha2_list(): void
    {
        $this->assertCount(249, ExhibitorPricing::countries());

        $moroccan = new Exhibitor(['country_code' => 'MA']);
        $french = new Exhibitor(['country_code' => 'FR']);
        $japanese = new Exhibitor(['country_code' => 'JP']);
        $equipment = new Equipment(['price' => '125.50', 'price_eur' => '20.00']);

        $this->assertSame('MAD', ExhibitorPricing::currency($moroccan));
        $this->assertSame('EUR', ExhibitorPricing::currency($french));
        $this->assertSame('EUR', ExhibitorPricing::currency($japanese));
        $this->assertSame(['amount' => '125.50', 'currency' => 'MAD'], ExhibitorPricing::equipment($moroccan, $equipment));
        $this->assertSame(['amount' => '20.00', 'currency' => 'EUR'], ExhibitorPricing::equipment($french, $equipment));
        $this->assertSame(['amount' => '20.00', 'currency' => 'EUR'], ExhibitorPricing::equipment($japanese, $equipment));
    }

    public function test_conference_grid_uses_independent_mad_and_eur_tariffs(): void
    {
        $space = new Space(['price_mad' => '15000.00', 'price_excl_tax' => '150.00']);

        $this->assertSame(
            ['amount' => '15000.00', 'currency' => 'MAD'],
            ExhibitorPricing::conference(new Exhibitor(['country_code' => 'MA']), $space)
        );
        $this->assertSame(
            ['amount' => '150.00', 'currency' => 'EUR'],
            ExhibitorPricing::conference(new Exhibitor(['country_code' => 'FR']), $space)
        );
    }

    public function test_missing_country_or_selected_tariff_is_rejected_without_currency_fallback(): void
    {
        $this->expectException(ValidationException::class);
        ExhibitorPricing::currency(new Exhibitor);
    }

    public function test_missing_eur_tariff_is_not_interpreted_as_a_zero_price_or_mad_price(): void
    {
        $exhibitor = new Exhibitor(['country_code' => 'FR']);
        $equipment = new Equipment(['price' => '900.00', 'price_eur' => null]);

        $this->assertNull(ExhibitorPricing::equipmentForDisplay($exhibitor, $equipment));
        $this->expectException(ValidationException::class);
        ExhibitorPricing::equipment($exhibitor, $equipment);
    }

    public function test_missing_conference_tariff_is_rejected_without_currency_conversion(): void
    {
        $this->expectException(ValidationException::class);
        ExhibitorPricing::conference(
            new Exhibitor(['country_code' => 'FR']),
            new Space(['price_mad' => '15000.00', 'price_excl_tax' => null])
        );
    }

    public function test_equipment_invoice_request_preserves_mad_reference_without_inventing_tax_basis(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $exhibitorUser = User::factory()->create(['role' => 'exposant']);
        $exhibitorId = DB::table('exhibitors')->insertGetId([
            'commercial_id' => $commercial->id,
            'user_id' => $exhibitorUser->id,
            'company_name' => 'Atlas Froid',
            'contact_name' => 'Contact Test',
            'email' => 'atlas@example.test',
            'phone' => '0600000000',
            'stand_number' => 'A1',
            'area_sqm' => 9,
            'country_code' => 'MA',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $exhibitor = Exhibitor::query()->findOrFail($exhibitorId);
        $equipment = Equipment::query()->create([
            'name' => 'Climatisation test',
            'category' => 'Climatisation',
            'price' => '300.00',
            'price_eur' => '45.00',
            'quantity_available' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($exhibitorUser)
            ->post(route('exhibitor.stand-options.store'), [
                'items' => [$equipment->id => 2],
                'notes' => 'Test tarif local',
            ])
            ->assertRedirect(route('exhibitor.requests.index'));

        $equipmentRequest = EquipmentRequest::query()->with('items')->firstOrFail();
        $this->assertSame('MAD', $equipmentRequest->currency);
        $this->assertSame('MA', $equipmentRequest->country_code);
        $this->assertSame('300.00', $equipmentRequest->items->first()->unit_price);
        $this->assertSame('600.00', $equipmentRequest->total_amount);

        $equipmentRequest->update(['status' => 'approved']);
        $order = app(OrderService::class)->requestForEquipment($exhibitorUser, $equipmentRequest, 'RC-123', 'invoice');

        $this->assertSame('invoice', $order->request_type);
        $this->assertSame('MAD', $order->currency);
        $this->assertSame('MA', $order->pricing_snapshot['country_code']);
        $this->assertSame('MAD', $order->items->first()->source_snapshot['currency']);
        $this->assertSame('MA', $order->items->first()->source_snapshot['country_code']);
        $this->assertSame('300.00', $order->items->first()->source_snapshot['source_unit_amount']);
        $this->assertNull($order->items->first()->source_snapshot['source_price_basis']);
        $this->assertSame('requested', $order->invoice->status->value);
        $this->assertNull($order->invoice->amount_ht);
        $this->assertNull($order->invoice->tax_rate);
        $this->assertNull($order->invoice->amount_ttc);
    }

    public function test_country_correction_is_audited_without_rewriting_existing_request_amounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $commercial = User::factory()->create(['role' => 'commercial']);
        $exhibitorUser = User::factory()->create(['role' => 'exposant']);
        $exhibitorId = DB::table('exhibitors')->insertGetId([
            'commercial_id' => $commercial->id,
            'user_id' => $exhibitorUser->id,
            'company_name' => 'Atlas Froid',
            'contact_name' => 'Contact Test',
            'email' => 'atlas@example.test',
            'country_code' => 'MA',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $exhibitor = Exhibitor::query()->findOrFail($exhibitorId);
        $request = EquipmentRequest::query()->create([
            'exhibitor_id' => $exhibitor->id,
            'status' => 'pending',
            'currency' => 'MAD',
            'country_code' => 'MA',
            'total_amount' => '300.00',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.exposants.country.update', $exhibitor), [
                'country_code' => 'FR',
                'reason' => 'Correction après vérification',
            ])
            ->assertRedirect();

        $this->assertSame('FR', $exhibitor->fresh()->country_code);
        $this->assertSame('300.00', $request->fresh()->total_amount);
        $this->assertSame('MAD', $request->fresh()->currency);
        $this->assertSame('MA', $request->fresh()->country_code);
        $this->assertDatabaseHas('exhibitor_country_changes', [
            'exhibitor_id' => $exhibitor->id,
            'old_country_code' => 'MA',
            'new_country_code' => 'FR',
            'changed_by' => $admin->id,
        ]);
    }
}
