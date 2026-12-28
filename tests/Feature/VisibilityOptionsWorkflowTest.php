<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Exhibitor;
use App\Models\Order;
use App\Models\User;
use App\Models\VisibilityOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisibilityOptionsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function exhibitorAccount(?User $commercial = null): array
    {
        $commercial ??= User::factory()->create(['role' => 'commercial']);
        $user = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Froid Atlas',
            'contact_name' => 'Contact Atlas',
            'email' => 'atlas@example.test',
            'rc_number' => 'RC-ATLAS-001',
            'country_code' => 'MA',
        ]);
        $exhibitor->user()->associate($user)->save();

        return [$user, $exhibitor, $commercial];
    }

    public function test_exhibitor_can_view_the_three_active_visibility_options_and_reference_prices(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();

        $this->actingAs($user)
            ->get(route('exhibitor.visibility-options.index'))
            ->assertOk()
            ->assertSee('Options de visibilité')
            ->assertSee('Insertion catalogue')
            ->assertSee('5 000')
            ->assertSee('Affiche au niveau du balisage extérieur du Salon')
            ->assertSee('10 000')
            ->assertSee('Affichage du logo sur les TV géantes des 3 HALLS')
            ->assertSee('8 000')
            ->assertSee('Visuel illustratif')
            ->assertSee('value="'.$exhibitor->rc_number.'"', false);

        $this->assertDatabaseCount('visibility_options', 3);
    }

    public function test_visibility_request_creates_finance_invoice_with_server_price_snapshot_and_notifications(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        [$user, $exhibitor, $commercial] = $this->exhibitorAccount();
        $option = VisibilityOption::query()->where('slug', 'insertion-catalogue')->firstOrFail();

        $response = $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-UPDATED',
            'option_ids' => [$option->id],
            'price_ht' => '1.00',
            'total_ttc' => '1.00',
        ]);

        $order = Order::query()->with('items', 'invoice')->sole();
        $item = $order->items->sole();
        $response->assertRedirect(route('exhibitor.orders.show', $order));
        $this->assertSame('invoice', $order->request_type);
        $this->assertSame(InvoiceStatus::Requested, $order->invoice->status);
        $this->assertSame('RC-ATLAS-UPDATED', $order->exhibitor_rc_snapshot);
        $this->assertSame('RC-ATLAS-UPDATED', $exhibitor->fresh()->rc_number);
        $this->assertSame($option->id, $item->visibility_option_id);
        $this->assertSame('visibility_option', $item->source_snapshot['kind']);
        $this->assertSame('5000.00', $item->source_snapshot['source_unit_amount']);
        $this->assertSame('HT', $item->source_snapshot['source_price_basis']);
        $this->assertSame('MAD', $item->currency);
        $this->assertNull($item->unit_price_ht);
        $this->assertNull($order->subtotal_ht);
        $this->assertNull($order->total_ttc);
        $this->assertNull($order->invoice->amount_ttc);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(1, $finance->notifications()->where('data->type', 'invoice_requested')->count());
        $this->assertSame(1, $commercial->notifications()->where('data->type', 'invoice_requested')->count());
    }

    public function test_visibility_request_rejects_empty_inactive_duplicate_and_repeated_service_orders(): void
    {
        [$user] = $this->exhibitorAccount();
        $activeOption = VisibilityOption::query()->where('slug', 'insertion-catalogue')->firstOrFail();
        $inactiveOption = VisibilityOption::query()->where('slug', 'affiche-balisage-exterieur')->firstOrFail();
        $inactiveOption->update(['is_active' => false]);

        $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [],
        ])->assertSessionHasErrors('option_ids');
        $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$inactiveOption->id],
        ])->assertSessionHasErrors('option_ids.0');
        $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$activeOption->id, $activeOption->id],
        ])->assertSessionHasErrors('option_ids.1');

        $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$activeOption->id],
        ])->assertRedirect();
        $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$activeOption->id],
        ])->assertSessionHasErrors('option_ids');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_visibility_order_details_are_owner_scoped_and_visible_to_finance_and_assigned_commercial(): void
    {
        [$owner, $exhibitor, $commercial] = $this->exhibitorAccount();
        $finance = User::factory()->create(['role' => 'finance']);
        $option = VisibilityOption::query()->where('slug', 'logo-tv-geantes-halls')->firstOrFail();
        $this->actingAs($owner)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$option->id],
        ])->assertRedirect();
        $order = Order::query()->with('invoice')->sole();

        $this->actingAs($owner)->get(route('exhibitor.orders.show', $order))
            ->assertOk()
            ->assertSee('Affichage du logo sur les TV géantes des 3 HALLS')
            ->assertSee('8 000,00 MAD');

        $this->actingAs($commercial)->get(route('commercial.finance.index', ['search' => $order->order_number]))
            ->assertOk()
            ->assertSee('Affichage du logo sur les TV géantes des 3 HALLS')
            ->assertSee('Factures à examiner');
        $this->actingAs($commercial)->get(route('commercial.finance.show', $order))
            ->assertOk()
            ->assertSee('Affichage du logo sur les TV géantes des 3 HALLS')
            ->assertSee('lecture seule')
            ->assertDontSee('Télécharger le PDF officiel');

        $this->actingAs($finance)->get(route('finance.invoices.show', $order->invoice))
            ->assertOk()
            ->assertSee('Affichage du logo sur les TV géantes des 3 HALLS')
            ->assertSee('8 000,00 MAD')
            ->assertSee('HT');

        [$otherOwner] = $this->exhibitorAccount();
        $this->actingAs($otherOwner)->get(route('exhibitor.orders.show', $order))->assertForbidden();
    }

    public function test_visibility_source_obeys_exactly_one_order_item_source_invariant(): void
    {
        [$user, $exhibitor] = $this->exhibitorAccount();
        $option = VisibilityOption::query()->firstOrFail();
        $this->actingAs($user)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$option->id],
        ])->assertRedirect();
        $item = Order::query()->with('items')->sole()->items->sole();

        $this->assertSame(1, (int) ($item->slot_id !== null) + (int) ($item->equipment_request_item_id !== null) + (int) ($item->visibility_option_id !== null));
        $this->assertNotNull($item->visibilityOption);
        $this->assertNull($item->slot);
        $this->assertNull($item->equipmentRequestItem);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_visibility_page_and_submission_are_not_available_to_commercial_or_admin(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($commercial)->get(route('exhibitor.visibility-options.index'))->assertForbidden();
        $this->actingAs($commercial)->post(route('exhibitor.visibility-options.store'), [])->assertForbidden();
        $this->actingAs($admin)->get(route('exhibitor.visibility-options.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('exhibitor.visibility-options.store'), [])->assertForbidden();
    }

    public function test_admin_can_manage_independent_mad_and_eur_prices_and_upload_a_safe_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $option = VisibilityOption::query()->where('slug', 'insertion-catalogue')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.visibility-options.index'))
            ->assertOk()
            ->assertSee('Gestion des options de visibilité')
            ->assertSee('5 000,00 MAD')
            ->assertSee('À renseigner par Admin');
        $this->actingAs($admin)->get(route('admin.visibility-options.edit', $option))->assertOk()->assertSee('Prix HT en MAD')->assertSee('Prix HT en EUR');

        $this->actingAs($admin)->put(route('admin.visibility-options.update', $option), [
            'name' => 'Insertion catalogue premium',
            'description' => 'Prestation de visibilité éditoriale.',
            'price_mad' => '5250.75',
            'price_eur' => '135.50',
            'image' => UploadedFile::fake()->image('catalogue.png'),
        ])->assertRedirect(route('admin.visibility-options.index'));

        $option->refresh();
        $this->assertSame('5250.75', $option->price_mad);
        $this->assertSame('135.50', $option->price_eur);
        $this->assertSame('5250.75', $option->price_ht);
        $this->assertSame('MAD', $option->currency);
        $this->assertNotNull($option->image_path);
        Storage::disk('public')->assertExists($option->image_path);
        $firstImagePath = $option->image_path;

        $this->actingAs($admin)->put(route('admin.visibility-options.update', $option), [
            'name' => $option->name,
            'description' => $option->description,
            'price_mad' => '5250.75',
            'price_eur' => '135.50',
            'image' => UploadedFile::fake()->image('catalogue-replace.webp'),
        ])->assertRedirect(route('admin.visibility-options.index'));
        $this->assertNotSame($firstImagePath, $option->fresh()->image_path);
        Storage::disk('public')->assertExists($firstImagePath);
        Storage::disk('public')->assertExists($option->fresh()->image_path);

        $this->actingAs($admin)->put(route('admin.visibility-options.update', $option), [
            'name' => $option->name,
            'description' => $option->description,
            'price_mad' => '-1.00',
            'price_eur' => '-1.00',
        ])->assertSessionHasErrors(['price_mad', 'price_eur']);
    }

    public function test_visibility_options_use_country_currency_and_keep_order_price_snapshots(): void
    {
        [$moroccoOwner, $moroccoExhibitor] = $this->exhibitorAccount();
        $moroccoExhibitor->update(['country_code' => 'MA']);
        $option = VisibilityOption::query()->where('slug', 'insertion-catalogue')->firstOrFail();
        $option->forceFill(['price_mad' => '5000.00', 'price_eur' => '125.00'])->save();

        $this->actingAs($moroccoOwner)->get(route('exhibitor.visibility-options.index'))
            ->assertOk()->assertSee('5 000,00')->assertSee('MAD HT');
        $this->actingAs($moroccoOwner)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-MA-001', 'option_ids' => [$option->id],
        ])->assertRedirect();
        $moroccoOrder = Order::query()->with('items')->sole();
        $this->assertSame('MAD', $moroccoOrder->currency);
        $this->assertSame('5000.00', $moroccoOrder->items->sole()->source_snapshot['source_unit_amount']);

        $option->forceFill(['price_mad' => '9000.00', 'price_eur' => '150.00'])->save();
        $this->assertSame('5000.00', $moroccoOrder->items->sole()->fresh()->source_snapshot['source_unit_amount']);

        [$euroOwner, $euroExhibitor] = $this->exhibitorAccount();
        $euroExhibitor->update(['country_code' => 'FR']);
        $this->actingAs($euroOwner)->get(route('exhibitor.visibility-options.index'))
            ->assertOk()->assertSee('150,00')->assertSee('EUR HT')->assertDontSee('9 000,00 MAD');
        $this->actingAs($euroOwner)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-FR-001', 'option_ids' => [$option->id],
        ])->assertRedirect();
        $euroOrder = Order::query()->with('items')->where('exhibitor_id', $euroExhibitor->id)->sole();
        $this->assertSame('EUR', $euroOrder->currency);
        $this->assertSame('150.00', $euroOrder->items->sole()->source_snapshot['source_unit_amount']);
    }

    public function test_eur_option_without_eur_price_is_visible_but_cannot_be_ordered_and_non_admin_cannot_manage_catalogue(): void
    {
        [$owner, $exhibitor] = $this->exhibitorAccount();
        $exhibitor->update(['country_code' => 'FR']);
        $option = VisibilityOption::query()->where('slug', 'insertion-catalogue')->firstOrFail();
        $option->forceFill(['price_eur' => null])->save();
        $this->actingAs($owner)->get(route('exhibitor.visibility-options.index'))
            ->assertOk()->assertSee('Tarif indisponible pour votre devise')->assertSee('Veuillez contacter');
        $this->actingAs($owner)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-FR-001', 'option_ids' => [$option->id],
        ])->assertSessionHasErrors('option_ids');

        foreach (['finance', 'commercial', 'exposant'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('admin.visibility-options.index'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.visibility-options.update', $option), [])->assertForbidden();
            $this->actingAs($user)->patch(route('admin.visibility-options.toggle', $option))->assertForbidden();
        }
    }

    public function test_admin_can_deactivate_and_reactivate_without_removing_existing_order_history(): void
    {
        [$owner] = $this->exhibitorAccount();
        $admin = User::factory()->create(['role' => 'admin']);
        $option = VisibilityOption::query()->where('slug', 'insertion-catalogue')->firstOrFail();
        $this->actingAs($owner)->post(route('exhibitor.visibility-options.store'), [
            'rc_number' => 'RC-ATLAS-001', 'option_ids' => [$option->id],
        ])->assertRedirect();
        $order = Order::query()->with('items')->sole();
        $snapshot = $order->items->sole()->source_snapshot;

        $this->actingAs($admin)->patch(route('admin.visibility-options.toggle', $option))->assertRedirect();
        $this->assertFalse($option->fresh()->is_active);
        $this->actingAs($owner)->get(route('exhibitor.visibility-options.index'))->assertOk()->assertDontSee('Insertion catalogue');
        $this->assertSame($snapshot, $order->items->sole()->fresh()->source_snapshot);

        $this->actingAs($admin)->patch(route('admin.visibility-options.toggle', $option))->assertRedirect();
        $this->assertTrue($option->fresh()->is_active);
    }
}
