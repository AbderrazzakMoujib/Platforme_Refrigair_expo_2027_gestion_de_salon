<?php

namespace Tests\Feature;

use App\Models\CateringOrder;
use App\Models\CateringOrderItem;
use App\Models\CateringProduct;
use App\Models\Exhibitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialCateringTest extends TestCase
{
    use RefreshDatabase;

    private function order(User $commercial, string $company, array $attributes = []): CateringOrder
    {
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => $company,
            'contact_name' => 'Contact '.$company,
            'email' => strtolower(str_replace(' ', '.', $company)).'@example.test',
            'phone' => '0612345678',
            'stand_number' => $company === 'Atlas Froid' ? 'A12' : 'B04',
            'country_code' => 'MA',
        ]);
        $order = CateringOrder::query()->create(array_merge([
            'reference' => 'CAT-'.strtoupper(substr(md5($company), 0, 8)),
            'exhibitor_id' => $exhibitor->id,
            'commercial_id' => $commercial->id,
            'exhibitor_company_snapshot' => $company.' snapshot',
            'commercial_name_snapshot' => $commercial->name,
            'consumption_date' => '2027-02-03',
            'pickup_name' => 'Contact '.$company,
            'pickup_phone' => '0612345678',
            'stand_number' => $exhibitor->stand_number,
            'status' => 'registered',
            'total_reference' => '130.00',
            'currency' => 'MAD',
        ], $attributes));
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->firstOrFail();
        CateringOrderItem::query()->create([
            'catering_order_id' => $order->id,
            'catering_product_id' => $product->id,
            'product_name_snapshot' => 'Box déjeuner snapshot',
            'composition_snapshot' => 'Contenu enregistré',
            'quantity' => 2,
            'unit_price' => number_format((float) $order->total_reference / 2, 2, '.', ''),
            'line_total' => $order->total_reference,
            'currency' => $order->currency,
            'price_basis' => 'reference',
        ]);

        return $order;
    }

    public function test_commercial_lists_only_current_portfolio_and_can_filter_it(): void
    {
        $owner = User::factory()->create(['role' => 'commercial']);
        $other = User::factory()->create(['role' => 'commercial']);
        $first = $this->order($owner, 'Atlas Froid');
        $this->order($owner, 'Nord Ventilation', ['reference' => 'CAT-SECOND', 'status' => 'confirmed', 'consumption_date' => '2027-02-04']);
        $this->order($other, 'Confidentiel Autre Portefeuille', ['reference' => 'CAT-SECRET']);

        $this->actingAs($owner)->get(route('commercial.catering.orders.index'))
            ->assertOk()->assertSee('Commandes Catering')->assertSee('Atlas Froid snapshot')
            ->assertSee('Nord Ventilation snapshot')->assertDontSee('Confidentiel Autre Portefeuille')
            ->assertSee('En attente de facturation')->assertSee('Demande suivie par Finance')->assertSee(asset('assets/catering/images/box-dejeuner-classique.webp'), false);

        $this->actingAs($owner)->get(route('commercial.catering.orders.index', ['q' => $first->reference, 'status' => 'registered', 'date' => '2027-02-03']))
            ->assertOk()->assertSee($first->reference)->assertDontSee('CAT-SECOND');
        $this->actingAs($owner)->get(route('commercial.catering.orders.index', ['exhibitor_id' => $first->exhibitor_id]))
            ->assertOk()->assertSee($first->reference)->assertDontSee('CAT-SECOND');
        $otherOrder = CateringOrder::query()->where('reference', 'CAT-SECRET')->firstOrFail();
        $this->actingAs($owner)->get(route('commercial.catering.orders.index', ['exhibitor_id' => $otherOrder->exhibitor_id]))
            ->assertSessionHasErrors('exhibitor_id');
    }

    public function test_commercial_detail_is_read_only_and_hidden_for_another_portfolio(): void
    {
        $owner = User::factory()->create(['role' => 'commercial']);
        $other = User::factory()->create(['role' => 'commercial']);
        $owned = $this->order($owner, 'Atlas Froid');
        $foreign = $this->order($other, 'Secret Company');

        $this->actingAs($owner)->get(route('commercial.catering.orders.show', $owned))
            ->assertOk()->assertSee('Contact Atlas Froid')->assertSee('0612345678')->assertSee('Stand A12')
            ->assertSee('65,00 MAD')->assertSee('Contenu enregistré')->assertSee('Facturation et paiement')->assertSee(asset('assets/catering/images/box-dejeuner-classique.webp'), false)
            ->assertDontSee('Confirmer le paiement')->assertDontSee('Télécharger le justificatif');
        $this->actingAs($owner)->get(route('commercial.catering.orders.show', $foreign))->assertNotFound();
        $this->actingAs($owner)->patch(route('commercial.catering.orders.show', $owned), ['status' => 'confirmed'])->assertStatus(405);
    }

    public function test_export_is_filtered_to_current_portfolio_and_keeps_currencies_separate(): void
    {
        $owner = User::factory()->create(['role' => 'commercial']);
        $other = User::factory()->create(['role' => 'commercial']);
        $this->order($owner, 'Atlas Froid', ['reference' => 'CAT-MAD', 'total_reference' => '130.00', 'currency' => 'MAD']);
        $this->order($owner, 'Nord Ventilation', ['reference' => 'CAT-EUR', 'total_reference' => '40.00', 'currency' => 'EUR']);
        $this->order($other, 'Secret Company', ['reference' => 'CAT-SECRET', 'total_reference' => '9999.00', 'currency' => 'MAD']);

        $response = $this->actingAs($owner)->get(route('commercial.catering.export'));
        $response->assertOk();
        $xml = $response->streamedContent();
        $this->assertStringContainsString('CAT-MAD', $xml);
        $this->assertStringContainsString('CAT-EUR', $xml);
        $this->assertStringNotContainsString('CAT-SECRET', $xml);
        $this->assertStringNotContainsString('9999.00', $xml);
        $this->assertStringContainsString('130.00', $xml);
        $this->assertStringContainsString('>40<', $xml);
        $this->assertStringContainsString('Totaux par devise', $xml);

        $filtered = $this->actingAs($owner)->get(route('commercial.catering.export', ['q' => 'CAT-EUR']))->streamedContent();
        $this->assertStringContainsString('CAT-EUR', $filtered);
        $this->assertStringNotContainsString('CAT-MAD', $filtered);
    }

    public function test_non_commercial_cannot_open_commercial_catering_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('commercial.catering.orders.index'))->assertForbidden();
    }
}
