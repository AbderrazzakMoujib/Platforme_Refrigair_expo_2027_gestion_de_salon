<?php

namespace Tests\Feature;

use App\Enums\CateringOrderStatus;
use App\Models\CateringOrder;
use App\Models\CateringOrderEvent;
use App\Models\CateringOrderItem;
use App\Models\CateringProduct;
use App\Models\CateringSetting;
use App\Models\Exhibitor;
use App\Models\User;
use App\Services\CateringOrderService;
use App\Support\ExhibitorPricing;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CateringAdminTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $attributes = []): CateringOrder
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Atlas Froid', 'contact_name' => 'Leila Atlas', 'email' => 'atlas@example.test',
            'phone' => '0611223344', 'stand_number' => 'A12', 'country_code' => 'MA',
        ]);

        return CateringOrder::query()->create(array_merge([
            'reference' => 'CAT-TEST-0001', 'exhibitor_id' => $exhibitor->id, 'commercial_id' => $commercial->id,
            'exhibitor_company_snapshot' => 'Atlas Froid snapshot', 'commercial_name_snapshot' => $commercial->name,
            'consumption_date' => '2027-02-03', 'pickup_name' => 'Leila Atlas', 'pickup_phone' => '0611223344',
            'stand_number' => 'A12', 'status' => 'registered', 'total_reference' => '130.00', 'currency' => 'MAD',
        ], $attributes));
    }

    public function test_admin_can_manage_catalog_and_non_admin_roles_are_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $commercial = User::factory()->create(['role' => 'commercial']);
        $technical = User::factory()->create(['role' => 'responsable_technique']);
        $this->actingAs($admin)->get(route('admin.catering.dashboard'))->assertOk()->assertSee('Catering');
        $this->actingAs($technical)->get(route('admin.catering.dashboard'))->assertOk()->assertSee('Catering');
        $this->actingAs($commercial)->get(route('admin.catering.dashboard'))->assertForbidden();

        Storage::fake('public');
        $response = $this->actingAs($admin)->post(route('admin.catering.products.store'), [
            'code' => 'TEST-MEAL', 'name' => 'Formule test', 'category' => 'Déjeuner', 'kind' => 'individual',
            'price_mad' => '42.50', 'price_eur' => '21.25', 'price_basis_mad' => 'reference', 'price_basis_eur' => 'TTC', 'is_active' => '1', 'is_available' => '1',
            'composition' => 'Composition confirmée', 'image' => UploadedFile::fake()->image('meal.png'),
        ]);

        $response->assertRedirect(route('admin.catering.products.index'));
        $product = CateringProduct::query()->where('code', 'TEST-MEAL')->sole();
        $this->assertSame('42.50', $product->price_mad);
        $this->assertSame('21.25', $product->price_eur);
        Storage::disk('public')->assertExists($product->image_path);

        $this->actingAs($admin)->from(route('admin.catering.products.create'))->post(route('admin.catering.products.store'), [
            'code' => 'INVALID-PRICE', 'name' => 'Prix invalide', 'category' => 'Test', 'kind' => 'individual',
            'price_mad' => '-1.00', 'price_basis_mad' => 'reference', 'price_basis_eur' => 'reference',
        ])->assertSessionHasErrors('price_mad');

        $this->actingAs($admin)->put(route('admin.catering.products.update', $product), [
            'code' => $product->code, 'name' => 'Formule modifiée', 'category' => 'Déjeuner', 'kind' => 'individual',
            'price_mad' => '50.00', 'price_eur' => '22.50', 'price_basis_mad' => 'reference', 'price_basis_eur' => 'TTC', 'is_active' => '1', 'is_available' => '1',
        ])->assertRedirect(route('admin.catering.products.index'));
        $this->assertSame('Formule modifiée', $product->fresh()->name);
    }

    public function test_four_packaged_product_images_are_associated_and_an_admin_upload_takes_priority(): void
    {
        $images = [
            'BOX-LUNCH-CLASSIC' => 'assets/catering/images/box-dejeuner-classique.webp',
            'BOX-LUNCH-PREMIUM' => 'assets/catering/images/box-dejeuner-premium.webp',
            'PACK-BREAKFAST' => 'assets/catering/images/pack-petit-dejeuner.webp',
            'COCKTAIL-NETWORKING' => 'assets/catering/images/cocktail-networking.webp',
        ];

        foreach ($images as $code => $path) {
            $this->assertFileExists(public_path($path));
            $product = CateringProduct::query()->where('code', $code)->firstOrFail();
            $this->assertSame($path, $product->image_path);
            $this->assertSame(asset($path), $product->display_image_url);
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.catering.products.index'))
            ->assertOk()->assertSee(asset($images['BOX-LUNCH-CLASSIC']), false)
            ->assertSee(asset($images['BOX-LUNCH-PREMIUM']), false)
            ->assertSee(asset($images['PACK-BREAKFAST']), false)
            ->assertSee(asset($images['COCKTAIL-NETWORKING']), false);

        Storage::fake('public');
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->firstOrFail();
        $customPath = 'catering/products/admin-personalise.webp';
        Storage::disk('public')->put($customPath, 'custom image');
        $product->update(['image_path' => $customPath]);
        $this->assertSame(Storage::disk('public')->url($customPath), $product->fresh()->display_image_url);
        $this->actingAs($admin)->get(route('admin.catering.products.edit', $product))
            ->assertOk()->assertSee(Storage::disk('public')->url($customPath), false)
            ->assertSee('L’image personnalisée actuelle est conservée');
    }

    public function test_admin_can_configure_salon_dates_used_by_preorder_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.catering.settings.update'), [
            'salon_starts_on' => '2027-03-10',
            'salon_ends_on' => '2027-03-12',
            'minimum_lead_days' => 0,
            'cutoff_time' => null,
        ])->assertRedirect();

        $settings = CateringSetting::current()->refresh();
        $this->assertSame('2027-03-10', $settings->salon_starts_on->format('Y-m-d'));
        $this->assertSame('2027-03-12', $settings->salon_ends_on->format('Y-m-d'));
        app(CateringOrderService::class)->assertConsumptionDateAllowed('2027-03-11', CarbonImmutable::parse('2027-03-01', 'Africa/Casablanca'));
        $this->expectException(ValidationException::class);
        app(CateringOrderService::class)->assertConsumptionDateAllowed('2027-02-03', CarbonImmutable::parse('2027-03-01', 'Africa/Casablanca'));
    }

    public function test_catalog_seed_contains_only_known_reference_prices_and_snapshot_is_not_rewritten(): void
    {
        $this->assertDatabaseHas('catering_products', ['code' => 'BOX-LUNCH-CLASSIC', 'price_mad' => '65.00', 'price_eur' => null, 'price_basis_mad' => 'reference']);
        $this->assertDatabaseHas('catering_products', ['code' => 'COCKTAIL-NETWORKING', 'price_mad' => '300.00', 'price_eur' => null, 'price_basis_mad' => 'HT', 'kind' => 'group']);
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->sole();
        $order = $this->order();
        $item = $order->items()->create([
            'catering_product_id' => $product->id, 'product_name_snapshot' => $product->name,
            'composition_snapshot' => 'Composition enregistrée', 'quantity' => 2,
            'unit_price' => $product->price_mad, 'line_total' => '130.00', 'currency' => 'MAD', 'price_basis' => 'reference',
        ]);
        $product->update(['name' => 'Nom catalogue ultérieur', 'price_mad' => '99.00', 'price_eur' => '44.00']);
        $this->assertSame('Box Déjeuner Classique', $item->fresh()->product_name_snapshot);
        $this->assertSame('65.00', $item->fresh()->unit_price);
    }

    public function test_exhibitor_country_selects_an_independent_currency_and_the_service_snapshots_server_price(): void
    {
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->sole();
        $product->update(['price_eur' => '18.75', 'price_basis_eur' => 'TTC']);
        $commercial = User::factory()->create(['role' => 'commercial']);
        $moroccanUser = User::factory()->create(['role' => 'exposant']);
        $moroccan = $commercial->exhibitors()->create(['company_name' => 'Entreprise Maroc', 'contact_name' => 'Contact', 'email' => 'ma@example.test', 'phone' => '0600000000', 'country_code' => 'MA']);
        $moroccan->user()->associate($moroccanUser)->save();
        $frenchUser = User::factory()->create(['role' => 'exposant']);
        $french = $commercial->exhibitors()->create(['company_name' => 'Entreprise France', 'contact_name' => 'Contact', 'email' => 'fr@example.test', 'phone' => '0600000001', 'country_code' => 'FR']);
        $french->user()->associate($frenchUser)->save();

        $this->assertSame(['amount' => '65.00', 'currency' => 'MAD', 'price_basis' => 'reference'], ExhibitorPricing::catering($moroccan, $product));
        $this->assertSame(['amount' => '18.75', 'currency' => 'EUR', 'price_basis' => 'TTC'], ExhibitorPricing::catering($french, $product));

        $breakfast = CateringProduct::query()->where('code', 'PACK-BREAKFAST')->sole();
        $order = app(CateringOrderService::class)->createOrder($moroccanUser, [
            'consumption_date' => '2027-02-02', 'pickup_name' => 'Contact', 'pickup_phone' => '0600000000',
            'exhibitor_id' => $french->id,
            'items' => [['product_id' => $breakfast->id, 'quantity' => 2, 'unit_price' => '0.01', 'currency' => 'EUR']],
        ]);
        $this->assertSame($moroccan->id, $order->exhibitor_id);
        $this->assertSame('MAD', $order->currency);
        $this->assertSame('72.00', $order->total_reference);
        $this->assertSame('36.00', $order->items->sole()->unit_price);
        $this->assertSame('MAD', $order->items->sole()->currency);
        $this->assertNull($order->items->sole()->options_snapshot);
        $this->assertDatabaseHas('catering_order_events', ['catering_order_id' => $order->id, 'actor_id' => $moroccanUser->id, 'event' => 'order_registered', 'to_status' => 'registered']);
        $product->update(['price_mad' => '70.00']);
        $this->assertSame('36.00', $order->items->sole()->fresh()->unit_price);
    }

    public function test_order_is_blocked_when_exhibitor_currency_price_is_missing(): void
    {
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->sole();
        $commercial = User::factory()->create(['role' => 'commercial']);
        $user = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create(['company_name' => 'Entreprise France', 'contact_name' => 'Contact', 'email' => 'fr@example.test', 'phone' => '0600000001', 'country_code' => 'FR']);
        $exhibitor->user()->associate($user)->save();

        try {
            app(CateringOrderService::class)->createOrder($user, ['consumption_date' => '2027-02-02', 'pickup_name' => 'Contact', 'pickup_phone' => '0600000001', 'items' => [['product_id' => $product->id, 'quantity' => 1]]]);
            $this->fail('Expected a missing EUR tariff to block preorder creation.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertStringContainsString('tarif EUR', $exception->getMessage());
        }
        $this->assertDatabaseCount('catering_orders', 0);
    }

    public function test_status_transition_is_locked_and_audited_and_invalid_transition_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order();
        $this->actingAs($admin)->patch(route('admin.catering.orders.status', $order), ['status' => 'to_process'])->assertRedirect();
        $this->assertSame(CateringOrderStatus::ToProcess, $order->fresh()->status);
        $this->assertDatabaseHas('catering_order_events', ['catering_order_id' => $order->id, 'actor_id' => $admin->id, 'from_status' => 'registered', 'to_status' => 'to_process']);
        $this->actingAs($admin)->patch(route('admin.catering.orders.status', $order), ['status' => 'delivered'])->assertUnprocessable();
        $this->assertSame(1, CateringOrderEvent::query()->where('catering_order_id', $order->id)->count());
    }

    public function test_filters_dashboard_and_excel_export_use_order_and_item_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order();
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->sole();
        $order->items()->create(['catering_product_id' => $product->id, 'product_name_snapshot' => 'Snapshot déjeuner', 'composition_snapshot' => 'Composition réelle', 'quantity' => 2, 'unit_price' => '65.00', 'line_total' => '130.00', 'currency' => 'MAD', 'price_basis' => 'reference']);
        $eurOrder = $this->order(['reference' => 'CAT-TEST-0002', 'exhibitor_company_snapshot' => 'Atlas EUR', 'currency' => 'EUR', 'total_reference' => '18.75']);
        $eurOrder->items()->create(['catering_product_id' => $product->id, 'product_name_snapshot' => 'Snapshot déjeuner EUR', 'composition_snapshot' => null, 'quantity' => 1, 'unit_price' => '18.75', 'line_total' => '18.75', 'currency' => 'EUR', 'price_basis' => 'TTC']);
        $this->actingAs($admin)->get(route('admin.catering.orders.index', ['q' => 'Atlas', 'status' => 'registered', 'date' => '2027-02-03']))->assertOk()->assertSee('CAT-TEST-0001');
        $this->actingAs($admin)->get(route('admin.catering.dashboard'))->assertOk()->assertSee('130,00')->assertSee('18,75');
        $response = $this->actingAs($admin)->get(route('admin.catering.export', ['status' => 'registered']));
        $response->assertOk()->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('CAT-TEST-0001', $content);
        $this->assertStringContainsString('Snapshot déjeuner', $content);
        $this->assertStringContainsString('Snapshot déjeuner EUR', $content);
        $this->assertStringContainsString('MAD', $content);
        $this->assertStringContainsString('EUR', $content);
        $this->assertStringContainsString('18.75', $content);
    }

    public function test_deadline_uses_casablanca_and_setting_and_does_not_affect_historical_order_reads(): void
    {
        CateringSetting::current()->update(['minimum_lead_days' => 3, 'cutoff_time' => null]);
        $service = app(CateringOrderService::class);
        $service->assertConsumptionDateAllowed('2027-02-04', CarbonImmutable::parse('2027-02-01 23:59:00', 'Africa/Casablanca'));
        try {
            $service->assertConsumptionDateAllowed('2027-02-04', CarbonImmutable::parse('2027-02-02 00:00:00', 'Africa/Casablanca'));
            $this->fail('Expected the minimum lead deadline to reject a late order.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        CateringSetting::current()->update(['cutoff_time' => '12:00:00']);
        $service->assertConsumptionDateAllowed('2027-02-04', CarbonImmutable::parse('2027-02-01 11:59:59', 'Africa/Casablanca'));
        try {
            $service->assertConsumptionDateAllowed('2027-02-04', CarbonImmutable::parse('2027-02-01 12:01:00', 'Africa/Casablanca'));
            $this->fail('Expected configured cutoff to reject a late order.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        $oldOrder = $this->order(['consumption_date' => '2027-02-02']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.catering.orders.show', $oldOrder))->assertOk();
    }
}
