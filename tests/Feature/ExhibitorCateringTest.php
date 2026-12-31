<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\CateringOrder;
use App\Models\CateringProduct;
use App\Models\CateringSetting;
use App\Models\Exhibitor;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CateringOrderRegisteredNotification;
use App\Services\CateringOrderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExhibitorCateringTest extends TestCase
{
    use RefreshDatabase;

    private function exhibitor(string $country = 'MA'): array
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $user = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Atlas Froid', 'contact_name' => 'Nora Atlas', 'email' => 'atlas@example.test',
            'phone' => '0611223344', 'stand_number' => 'A12', 'country_code' => $country,
            'rc_number' => 'RC-12345',
        ]);
        $exhibitor->user()->associate($user)->save();

        return [$user, $exhibitor];
    }

    private function product(array $attributes = []): CateringProduct
    {
        $product = CateringProduct::query()->where('code', 'PACK-BREAKFAST')->firstOrFail();
        $product->update(array_merge([
            'name' => 'Pack petit déjeuner', 'description' => 'Boisson chaude, jus frais et viennoiseries',
            'composition' => null, 'category' => 'Formules', 'kind' => 'individual',
            'price_mad' => '36.00', 'price_eur' => null, 'price_basis_mad' => 'reference', 'price_basis_eur' => 'reference',
            'is_active' => true, 'is_available' => true,
        ], $attributes));

        return $product;
    }

    public function test_lunch_composition_choices_are_closed_and_breakfast_has_no_custom_choice_fields(): void
    {
        [$user] = $this->exhibitor();
        $lunch = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->firstOrFail();
        $premium = CateringProduct::query()->where('code', 'BOX-LUNCH-PREMIUM')->firstOrFail();
        $breakfast = CateringProduct::query()->where('code', 'PACK-BREAKFAST')->firstOrFail();

        $this->assertSame(['sandwich', 'salade', 'boisson'], array_keys($lunch->compositionChoiceGroups()));
        $this->assertSame(['Océan Fraicheur', 'Parisien Savoureux', 'Poulet Méditerranéen'], $lunch->compositionChoiceOptions()['sandwich']);
        $this->assertSame(['Salade Fraicheur', 'Salade parmentière', 'Salade Ebly'], $lunch->compositionChoiceOptions()['salade']);
        $this->assertSame(['Eau', 'Soda'], $lunch->compositionChoiceOptions()['boisson']);
        $this->assertSame(['Eau', 'Soda'], $premium->compositionChoiceOptions()['boisson']);
        $this->assertSame(['Nespresso', 'Thé à la menthe'], $premium->compositionChoiceOptions()['boisson_chaude']);
        $this->assertSame(['Muffin chocolat', 'Muffin nature'], $premium->compositionChoiceOptions()['mini_gourmandise']);
        $this->assertArrayNotHasKey('dessert', $lunch->compositionChoiceGroups());
        $this->assertArrayNotHasKey('dessert', $premium->compositionChoiceGroups());
        $this->assertSame([], $breakfast->compositionChoiceGroups());
        $this->assertSame([
            '1 boisson chaude incluse',
            '1 jus frais inclus',
            'Assortiment de viennoiseries inclus',
        ], $breakfast->fixedCompositionLines());

        $service = app(CateringOrderService::class);
        $classicOrder = $service->createOrder($user, [
            'consumption_date' => '2027-02-02',
            'pickup_name' => 'Nora Atlas',
            'pickup_phone' => '0611223344',
            'items' => [[
                'product_id' => $lunch->id,
                'quantity' => 1,
                'options' => ['sandwich' => 'Océan Fraicheur', 'salade' => 'Salade parmentière', 'boisson' => 'Soda'],
            ]],
        ]);
        $this->assertSame('Océan Fraicheur', $classicOrder->items->sole()->options_snapshot['sandwich']);

        $premiumOrder = $service->createOrder($user, [
            'consumption_date' => '2027-02-02',
            'pickup_name' => 'Nora Atlas',
            'pickup_phone' => '0611223344',
            'items' => [[
                'product_id' => $premium->id,
                'quantity' => 1,
                'options' => [
                    'sandwich' => 'Poulet Méditerranéen', 'salade' => 'Salade Ebly', 'boisson' => 'Eau',
                    'boisson_chaude' => 'Nespresso', 'mini_gourmandise' => 'Muffin chocolat',
                ],
            ]],
        ]);
        $this->assertSame('Muffin chocolat', $premiumOrder->items->sole()->options_snapshot['mini_gourmandise']);

        try {
            $service->createOrder($user, [
                'consumption_date' => '2027-02-02',
                'pickup_name' => 'Nora Atlas',
                'pickup_phone' => '0611223344',
                'items' => [[
                    'product_id' => $lunch->id,
                    'quantity' => 1,
                    'options' => ['sandwich' => 'Choix inventé', 'salade' => 'Salade Fraicheur', 'boisson' => 'Eau'],
                ]],
            ]);
            $this->fail('An unlisted sandwich must be rejected by server validation.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        try {
            $service->createOrder($user, [
                'consumption_date' => '2027-02-02',
                'pickup_name' => 'Nora Atlas',
                'pickup_phone' => '0611223344',
                'items' => [[
                    'product_id' => $premium->id,
                    'quantity' => 1,
                    'options' => [
                        'salade' => 'Salade Fraicheur', 'boisson' => 'Eau',
                        'boisson_chaude' => 'Nespresso', 'mini_gourmandise' => 'Muffin nature',
                    ],
                ]],
            ]);
            $this->fail('A missing required sandwich must be rejected by server validation.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
    }

    public function test_registered_rc_is_read_only_and_cannot_be_overwritten_by_a_catering_submission(): void
    {
        Notification::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 10:00:00', 'Africa/Casablanca'));
        [$user, $exhibitor] = $this->exhibitor();
        $financeUser = User::factory()->create(['role' => 'finance']);
        $product = $this->product();
        $payload = [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'rc_number' => 'RC-SPOOFED',
            'consumption_date' => '2027-02-03', 'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ];

        $response = $this->actingAs($user)->post(route('exhibitor.catering.store'), $payload);
        $order = CateringOrder::query()->sole();
        $financeOrder = Order::query()->with(['items', 'invoice', 'payment'])->sole();

        $response->assertRedirect(route('exhibitor.catering.orders.show', $order));
        $this->assertSame('RC-12345', $exhibitor->fresh()->rc_number);
        $this->assertSame(2, $order->items()->count());
        $this->assertSame('180.00', $order->total_reference);
        $this->assertSame(2, $financeOrder->items->count());
        $this->assertSame('RC-12345', $financeOrder->exhibitor_rc_snapshot);
        $this->assertSame(InvoiceStatus::Requested, $financeOrder->invoice->status);
        $this->assertNull($financeOrder->invoice->amount_ttc);
        $this->assertNull($financeOrder->payment);
        $this->assertNull($financeOrder->items->first()->source_snapshot['options']);
        $this->assertStringContainsString('Assortiment de viennoiseries inclus', $financeOrder->items->first()->source_snapshot['composition']);
        Notification::assertSentTo($user, CateringOrderRegisteredNotification::class);
        Notification::assertSentTo($financeUser, \App\Notifications\InvoiceWorkflowNotification::class);
        $this->actingAs($financeUser)->get(route('finance.invoices.show', $financeOrder->invoice))
            ->assertOk()->assertSee('Commande Catering')->assertSee('Pack petit déjeuner');
        $this->get(route('finance.invoices.request-summary', $financeOrder->invoice))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        CarbonImmutable::setTestNow();
    }

    public function test_idempotent_submission_creates_only_one_preorder_and_one_finance_order(): void
    {
        Notification::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31', 'Africa/Casablanca'));
        [$user] = $this->exhibitor();
        $product = $this->product();
        $payload = [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'rc_number' => 'RC-12345',
            'consumption_date' => '2027-02-03', 'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];

        $first = $this->actingAs($user)->post(route('exhibitor.catering.store'), $payload);
        $order = CateringOrder::query()->sole();
        $this->post(route('exhibitor.catering.store'), $payload)->assertRedirect(route('exhibitor.catering.orders.show', $order));

        $first->assertRedirect(route('exhibitor.catering.orders.show', $order));
        $this->assertDatabaseCount('catering_orders', 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('catering_order_events', 1);
        CarbonImmutable::setTestNow();
    }

    public function test_missing_currency_price_blocks_submission_and_foreign_orders_are_not_visible(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31', 'Africa/Casablanca'));
        [$user] = $this->exhibitor('FR');
        [$otherUser] = $this->exhibitor('MA');
        $product = $this->product();
        $this->actingAs($user)->get(route('exhibitor.catering.create'))
            ->assertOk()->assertSee('Tarif indisponible')
            ->assertDontSee('day_mode', false)->assertDontSee('data-single-date', false)
            ->assertSee('data-day-date', false)->assertSee('data-same-contact', false)
            ->assertSee('<select data-choice="boisson"', false)
            ->assertSee('Copier la s&eacute;lection vers les autres journ&eacute;es', false)
            ->assertSee('Eau')->assertSee('Soda')
            ->assertSee('1 dessert inclus')->assertSee('Assortiment de viennoiseries inclus')
            ->assertDontSee('placeholder="Votre choix"', false)
            ->assertSee(asset('assets/catering/images/box-dejeuner-classique.webp'), false)
            ->assertSee(asset('assets/catering/images/pack-petit-dejeuner.webp'), false)
            ->assertSee(asset('assets/catering/images/box-dejeuner-premium.webp'), false)
            ->assertSee(asset('assets/catering/images/pack-petit-dejeuner.webp'), false)
            ->assertSee(asset('assets/catering/images/cocktail-networking.webp'), false);
        $this->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'rc_number' => 'RC-12345',
            'consumption_date' => '2027-02-03', 'pickup_name' => 'Nora', 'pickup_phone' => '0600',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('catering_orders', 0);

        $foreign = CateringOrder::query()->create([
            'reference' => 'CAT-FOREIGN', 'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'exhibitor_id' => $otherUser->exhibitorProfile->id, 'commercial_id' => $otherUser->exhibitorProfile->commercial_id,
            'exhibitor_company_snapshot' => 'Other company', 'consumption_date' => '2027-02-03', 'pickup_name' => 'Other',
            'pickup_phone' => '0611', 'status' => 'registered', 'total_reference' => '65.00', 'currency' => 'MAD',
        ]);
        $this->get(route('exhibitor.catering.orders.show', $foreign))->assertNotFound();
        CarbonImmutable::setTestNow();
    }

    public function test_exhibitor_form_uses_only_documented_dropdown_choices_and_no_free_text_inputs(): void
    {
        [$user] = $this->exhibitor();

        $response = $this->actingAs($user)->get(route('exhibitor.catering.create'));

        $response->assertOk()
            ->assertSee('Océan Fraicheur')->assertSee('Parisien Savoureux')->assertSee('Poulet Méditerranéen')
            ->assertSee('Salade Fraicheur')->assertSee('Salade parmentière')->assertSee('Salade Ebly')
            ->assertSee('Nespresso')->assertSee('Thé à la menthe')
            ->assertSee('Muffin chocolat')->assertSee('Muffin nature')
            ->assertSee('Eau')->assertSee('Soda')
            ->assertSee('1 dessert inclus')->assertSee('Assortiment de viennoiseries inclus')
            ->assertDontSee('placeholder="Votre choix"', false)
            ->assertDontSee('Choix à configurer');

        $response->assertSee('data-choice="sandwich"', false)
            ->assertSee('data-choice="salade"', false);
        $this->assertSame(3, substr_count($response->getContent(), '<section data-day-panel'));
        $this->assertSame(3, substr_count($response->getContent(), 'type="checkbox" data-day-date'));
        $response->assertDontSee('Une seule journ&eacute;e')->assertDontSee('Plusieurs journ&eacute;es du salon')
            ->assertDontSee('data-day-mode', false)->assertDontSee('data-single-date', false)
            ->assertSee('Pour quelles')
            ->assertSee('Mardi')->assertSee('Mercredi')->assertSee('Jeudi')
            ->assertSee('Utiliser le m')
            ->assertDontSee('name="rc_number"', false);
        $response->assertSee('data-add-composition', false)
            ->assertSee('data-composition-template', false)
            ->assertSee('data-multiple-compositions="1"', false)
            ->assertSee('Supprimer cette composition')
            ->assertSee('Composition ${index + 1}', false);
        $response->assertSee('Ajouter au panier')
            ->assertSee('data-choice-label="Sandwich"', false)
            ->assertSee('data-choice-label="Salade"', false)
            ->assertSee('data-choice-label="Boisson"', false)
            ->assertSee('data-choice-label="Boisson chaude"', false)
            ->assertSee('data-choice-label="Mini gourmandise"', false)
            ->assertSee('window.showToast', false)
            ->assertSee('duration: 4000', false)
            ->assertSee('replaceExisting: true', false)
            ->assertSee("scope: 'catering-cart'", false)
            ->assertSee('aria-invalid', false)
            ->assertSee('focus()', false)
            ->assertSee('Formule ajout', false);
        $this->assertSame(6, preg_match_all('/<select(?=[^>]*data-choice="sandwich")(?=[^>]*\srequired(?:\s|>))[^>]*>/s', $response->getContent()));
        $this->assertSame(6, preg_match_all('/<select(?=[^>]*data-choice="salade")(?=[^>]*\srequired(?:\s|>))[^>]*>/s', $response->getContent()));
        $this->assertSame(0, preg_match('/<button(?=[^>]*data-add)[^>]*\sdisabled(?:\s|=|>)/s', $response->getContent()));
    }

    public function test_registered_rc_is_displayed_read_only_and_missing_rc_can_be_entered_once(): void
    {
        [$owner, $exhibitor] = $this->exhibitor();
        $product = $this->product();

        $this->actingAs($owner)->get(route('exhibitor.catering.create'))
            ->assertOk()->assertSee('RC-12345')
            ->assertDontSee('name="rc_number"', false);

        $exhibitor->update(['rc_number' => null]);
        $this->actingAs($owner)->get(route('exhibitor.catering.create'))
            ->assertOk()->assertSee('name="rc_number"', false)
            ->assertSee('Saisissez votre');

        $this->actingAs($owner)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'rc_number' => 'RC-NEW-900',
            'pickup_mode' => 'shared',
            'shared_pickup_name' => 'Nora Atlas',
            'shared_pickup_phone' => '0611223344',
            'days' => [[
                'consumption_date' => '2027-02-03',
                'pickup_name' => 'Nora Atlas',
                'pickup_phone' => '0611223344',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ]],
        ])->assertRedirect(route('exhibitor.catering.orders.index'));

        $this->assertSame('RC-NEW-900', $exhibitor->fresh()->rc_number);
        $this->assertSame('RC-NEW-900', Order::query()->sole()->exhibitor_rc_snapshot);
    }

    public function test_no_selected_day_is_rejected_server_side_without_creating_orders(): void
    {
        [$owner] = $this->exhibitor();

        $this->actingAs($owner)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'pickup_mode' => 'shared',
            'shared_pickup_name' => 'Nora Atlas',
            'shared_pickup_phone' => '0611223344',
        ])->assertSessionHasErrors('days');

        $this->assertDatabaseCount('catering_orders', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_multiple_premium_compositions_keep_individual_quantities_in_finance_views_and_exports(): void
    {
        Notification::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 10:00:00', 'Africa/Casablanca'));
        [$owner, $exhibitor] = $this->exhibitor();
        $financeUser = User::factory()->create(['role' => 'finance']);
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-PREMIUM')->firstOrFail();
        $product->update(['price_mad' => '75.00', 'price_eur' => null, 'price_basis_mad' => 'reference']);
        $choices = $product->compositionChoiceOptions();
        $compositions = [
            ['quantity' => 4, 'options' => ['sandwich' => $choices['sandwich'][2], 'salade' => $choices['salade'][0], 'boisson' => 'Eau', 'boisson_chaude' => 'Nespresso', 'mini_gourmandise' => 'Muffin chocolat']],
            ['quantity' => 3, 'options' => ['sandwich' => $choices['sandwich'][0], 'salade' => $choices['salade'][2], 'boisson' => 'Soda', 'boisson_chaude' => $choices['boisson_chaude'][1], 'mini_gourmandise' => 'Muffin nature']],
            ['quantity' => 3, 'options' => ['sandwich' => $choices['sandwich'][1], 'salade' => $choices['salade'][1], 'boisson' => 'Eau', 'boisson_chaude' => 'Nespresso', 'mini_gourmandise' => 'Muffin nature']],
        ];

        $response = $this->actingAs($owner)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'rc_number' => 'RC-MULTI-123',
            'consumption_date' => '2027-02-03', 'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344',
            'items' => array_map(fn (array $composition): array => ['product_id' => $product->id] + $composition, $compositions),
        ]);
        $order = CateringOrder::query()->with('items')->sole();
        $financeOrder = Order::query()->with(['items', 'invoice'])->sole();

        $response->assertRedirect(route('exhibitor.catering.orders.show', $order));
        $this->assertCount(3, $order->items);
        $this->assertSame([4, 3, 3], $order->items->pluck('quantity')->all());
        $this->assertSame('750.00', $order->total_reference);
        $this->assertSame('MAD', $order->currency);
        foreach ($compositions as $index => $composition) {
            $this->assertSame($composition['options'], $order->items[$index]->options_snapshot);
            $this->assertSame($composition['options'], $financeOrder->items[$index]->source_snapshot['options']);
        }
        $this->assertCount(3, $financeOrder->items);
        $this->assertSame(InvoiceStatus::Requested, $financeOrder->invoice->status);

        $this->actingAs($owner)->get(route('exhibitor.catering.orders.show', $order))
            ->assertOk()->assertSee($choices['sandwich'][2])->assertSee($choices['sandwich'][0])->assertSee($choices['sandwich'][1]);
        $this->get(route('exhibitor.catering.orders.index'))
            ->assertOk()->assertSee($choices['sandwich'][0])->assertSee($choices['salade'][2])->assertSee('Muffin chocolat');
        $this->actingAs($exhibitor->commercial)->get(route('commercial.catering.orders.show', $order))
            ->assertOk()->assertSee($choices['salade'][0])->assertSee($choices['salade'][2])->assertSee($choices['salade'][1]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.catering.orders.show', $order))
            ->assertOk()->assertSee('Muffin chocolat')->assertSee('Muffin nature');
        $this->actingAs($admin)->get(route('admin.catering.orders.index'))
            ->assertOk()->assertSee($choices['sandwich'][0])->assertSee($choices['salade'][2]);
        $this->actingAs($exhibitor->commercial)->get(route('commercial.catering.orders.index'))
            ->assertOk()->assertSee($choices['sandwich'][1])->assertSee($choices['salade'][1]);

        $excel = $this->actingAs($admin)->get(route('admin.catering.export'))->streamedContent();
        foreach ($choices['sandwich'] as $sandwich) $this->assertStringContainsString($sandwich, $excel);
        foreach ($choices['salade'] as $salad) $this->assertStringContainsString($salad, $excel);
        $this->assertStringContainsString('Muffin chocolat', $excel);
        $this->assertStringContainsString('Muffin nature', $excel);
        $this->assertStringContainsString('>750</Data>', $excel);

        CarbonImmutable::setTestNow();
    }

    public function test_identical_compositions_remain_separate_and_per_product_quantity_limit_is_enforced(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31', 'Africa/Casablanca'));
        [$user] = $this->exhibitor();
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->firstOrFail();
        $choices = $product->compositionChoiceOptions();
        $sameOptions = ['sandwich' => $choices['sandwich'][0], 'salade' => $choices['salade'][0], 'boisson' => 'Eau'];
        $order = app(CateringOrderService::class)->createOrder($user, [
            'consumption_date' => '2027-02-02', 'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'options' => $sameOptions],
                ['product_id' => $product->id, 'quantity' => 3, 'options' => $sameOptions],
            ],
        ]);
        $this->assertCount(2, $order->items);
        $this->assertSame([2, 3], $order->items->pluck('quantity')->all());
        $this->assertSame($sameOptions, $order->items[0]->options_snapshot);
        $this->assertSame($sameOptions, $order->items[1]->options_snapshot);
        $this->assertSame('325.00', $order->total_reference);

        $product->update(['price_eur' => '12.50', 'price_basis_eur' => 'reference']);
        [$eurUser] = $this->exhibitor('FR');
        $eurOrder = app(CateringOrderService::class)->createOrder($eurUser, [
            'consumption_date' => '2027-02-02', 'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'options' => $sameOptions],
                ['product_id' => $product->id, 'quantity' => 3, 'options' => $sameOptions],
            ],
        ]);
        $this->assertSame('EUR', $eurOrder->currency);
        $this->assertSame('62.50', $eurOrder->total_reference);
        $this->assertSame(['EUR'], $eurOrder->items->pluck('currency')->unique()->values()->all());

        try {
            app(CateringOrderService::class)->createOrder($user, [
                'consumption_date' => '2027-02-02', 'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 600, 'options' => $sameOptions],
                    ['product_id' => $product->id, 'quantity' => 401, 'options' => $sameOptions],
                ],
            ]);
            $this->fail('Combined units for the same product must be limited server-side.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        CarbonImmutable::setTestNow();
    }

    public function test_catering_preorders_support_one_two_and_three_independent_days_and_replay_safely(): void
    {
        Notification::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 10:00:00', 'Africa/Casablanca'));
        [$owner, $exhibitor] = $this->exhibitor();
        $finance = User::factory()->create(['role' => 'finance']);
        $classic = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->firstOrFail();
        $premium = CateringProduct::query()->where('code', 'BOX-LUNCH-PREMIUM')->firstOrFail();
        $breakfast = CateringProduct::query()->where('code', 'PACK-BREAKFAST')->firstOrFail();
        $choices = $classic->compositionChoiceOptions();
        $premiumChoices = $premium->compositionChoiceOptions();
        $days = [
            [
                'consumption_date' => '2027-02-02', 'pickup_name' => 'Contact lundi', 'pickup_phone' => '0600000001',
                'items' => [['product_id' => $classic->id, 'quantity' => 4, 'options' => ['sandwich' => $choices['sandwich'][2], 'salade' => $choices['salade'][0], 'boisson' => 'Eau']]],
            ],
            [
                'consumption_date' => '2027-02-03', 'pickup_name' => 'Contact mardi', 'pickup_phone' => '0600000002',
                'items' => [['product_id' => $premium->id, 'quantity' => 3, 'options' => ['sandwich' => $premiumChoices['sandwich'][0], 'salade' => $premiumChoices['salade'][2], 'boisson' => 'Soda', 'boisson_chaude' => 'Nespresso', 'mini_gourmandise' => 'Muffin nature']]],
            ],
            [
                'consumption_date' => '2027-02-04', 'pickup_name' => 'Contact mercredi', 'pickup_phone' => '0600000003',
                'items' => [['product_id' => $breakfast->id, 'quantity' => 5]],
            ],
        ];
        $stored = collect();

        foreach ([1, 2, 3] as $dayCount) {
            $key = (string) \Illuminate\Support\Str::uuid();
            $payload = [
                'idempotency_key' => $key, 'rc_number' => 'RC-MULTIDAY', 'pickup_mode' => 'per_day',
                'days' => array_slice($days, 0, $dayCount),
            ];
            $this->actingAs($owner)->post(route('exhibitor.catering.store'), $payload)
                ->assertRedirect(route('exhibitor.catering.orders.index'));

            $orders = CateringOrder::query()->latest('id')->take($dayCount)->get()->sortBy('consumption_date')->values();
            $this->assertCount($dayCount, $orders);
            foreach (array_slice($days, 0, $dayCount) as $index => $day) {
                $order = $orders->first(fn (CateringOrder $candidate): bool => $candidate->consumption_date->format('Y-m-d') === $day['consumption_date']);
                $this->assertNotNull($order);
                $this->assertSame($day['pickup_name'], $order->pickup_name);
                $this->assertSame($day['pickup_phone'], $order->pickup_phone);
                $this->assertSame($day['items'][0]['quantity'], $order->items()->sole()->quantity);
                $this->assertSame($day['items'][0]['options'] ?? null, $order->items()->sole()->options_snapshot);
                $stored->push($order);
            }

            if ($dayCount === 3) {
                $this->post(route('exhibitor.catering.store'), $payload)->assertRedirect(route('exhibitor.catering.orders.index'));
                $this->assertSame(6, CateringOrder::query()->count());
                $this->assertSame(6, Order::query()->count());
            }
        }

        $februarySecond = $stored->first(fn (CateringOrder $order): bool => $order->consumption_date->format('Y-m-d') === '2027-02-02');
        $februaryThird = $stored->first(fn (CateringOrder $order): bool => $order->consumption_date->format('Y-m-d') === '2027-02-03');
        $februaryFourth = $stored->first(fn (CateringOrder $order): bool => $order->consumption_date->format('Y-m-d') === '2027-02-04');
        $this->assertSame('MAD', $februarySecond->currency);
        $this->assertSame('260.00', $februarySecond->total_reference);
        $this->assertSame('225.00', $februaryThird->total_reference);
        $this->assertSame('180.00', $februaryFourth->total_reference);

        $threeDayOrders = CateringOrder::query()->with('items')->whereIn('id', $stored->pluck('id')->unique())->get();
        $this->actingAs($owner)->get(route('exhibitor.catering.orders.index'))
            ->assertOk()->assertSee('Contact mercredi')->assertSee($premiumChoices['sandwich'][0]);
        $this->actingAs($exhibitor->commercial)->get(route('commercial.catering.orders.index'))
            ->assertOk()->assertSee('Contact mardi')->assertSee($premiumChoices['salade'][2]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.catering.orders.index'))
            ->assertOk()->assertSee('Contact lundi')->assertSee('Muffin nature');

        foreach (['admin.catering.export', 'commercial.catering.export'] as $routeName) {
            $actor = str_starts_with($routeName, 'admin.') ? $admin : $exhibitor->commercial;
            $excel = $this->actingAs($actor)->get(route($routeName))->streamedContent();
            $this->assertStringContainsString('2027-02-02', $excel);
            $this->assertStringContainsString('2027-02-03', $excel);
            $this->assertStringContainsString('2027-02-04', $excel);
            $this->assertStringContainsString('Contact mardi', $excel);
        }

        $this->assertSame(6, $threeDayOrders->count());
        Notification::assertSentTo($owner, CateringOrderRegisteredNotification::class);
        Notification::assertSentTo($finance, \App\Notifications\InvoiceWorkflowNotification::class);
        CarbonImmutable::setTestNow();
    }

    public function test_global_deadline_rejects_the_whole_multi_day_submission_without_partial_orders(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-31 12:00:00', 'Africa/Casablanca'));
        [$owner] = $this->exhibitor();
        $product = CateringProduct::query()->where('code', 'PACK-BREAKFAST')->firstOrFail();
        $this->actingAs($owner)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'rc_number' => 'RC-EXPIRY', 'pickup_mode' => 'shared',
            'shared_pickup_name' => 'Contact commun', 'shared_pickup_phone' => '0600112233',
            'days' => [
                ['consumption_date' => '2027-02-03', 'pickup_name' => 'Contact commun', 'pickup_phone' => '0600112233', 'items' => [['product_id' => $product->id, 'quantity' => 1]]],
                ['consumption_date' => '2027-02-02', 'pickup_name' => 'Contact commun', 'pickup_phone' => '0600112233', 'items' => [['product_id' => $product->id, 'quantity' => 1]]],
            ],
        ])->assertSessionHasErrors('consumption_date');

        $this->assertDatabaseCount('catering_orders', 0);
        $this->assertDatabaseCount('orders', 0);
        CarbonImmutable::setTestNow();
    }

    public function test_one_shared_pickup_contact_is_applied_to_each_selected_day(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 10:00:00', 'Africa/Casablanca'));
        [$owner] = $this->exhibitor();
        $product = $this->product();

        $this->actingAs($owner)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'rc_number' => 'RC-12345',
            'pickup_mode' => 'shared',
            'shared_pickup_name' => 'Contact commun',
            'shared_pickup_phone' => '0600112233',
            'days' => [
                ['consumption_date' => '2027-02-02', 'pickup_name' => 'Contact commun', 'pickup_phone' => '0600112233', 'items' => [['product_id' => $product->id, 'quantity' => 1]]],
                ['consumption_date' => '2027-02-04', 'pickup_name' => 'Contact commun', 'pickup_phone' => '0600112233', 'items' => [['product_id' => $product->id, 'quantity' => 2]]],
            ],
        ])->assertRedirect(route('exhibitor.catering.orders.index'));

        $orders = CateringOrder::query()->orderBy('consumption_date')->get();
        $this->assertCount(2, $orders);
        $this->assertSame(['Contact commun', 'Contact commun'], $orders->pluck('pickup_name')->all());
        $this->assertSame(['0600112233', '0600112233'], $orders->pluck('pickup_phone')->all());
        $this->assertSame([1, 2], $orders->map(fn (CateringOrder $order): int => $order->items()->sole()->quantity)->all());
        CarbonImmutable::setTestNow();
    }

    public function test_catering_header_hides_sponsoring_only_here_and_shows_the_global_deadline(): void
    {
        [$owner] = $this->exhibitor();
        CateringSetting::current()->update([
            'salon_starts_on' => '2027-02-02',
            'salon_ends_on' => '2027-02-04',
        ]);

        $this->actingAs($owner)->get(route('exhibitor.catering.create'))
            ->assertOk()
            ->assertSee('Catering — Précommande de repas')
            ->assertSee('ATTENTION — DATE LIMITE DE PRÉCOMMANDE')
            ->assertSee('Effectuez vos précommandes de repas au plus tard le 1er janvier 2027, pour les journées des 2, 3 et 4 février 2027.')
            ->assertDontSee('jour(s)')
            ->assertDontSee('Africa/Casablanca')
            ->assertSee('grid grid-cols-1 items-start gap-4 lg:grid-cols-[0.45fr_0.55fr]', false)
            ->assertSee('data-selected-days-count', false)
            ->assertSee('sur ${selectedDaysCount.dataset.totalDays}', false)
            ->assertSee('assets/catering/images/catering_banner_sans_espaces.webp', false)
            ->assertDontSee('assets/images/Banner Refrigaire Sponsoring.png', false);

        $cateringResponse = $this->get(route('exhibitor.catering.create'));
        $cateringHtml = $cateringResponse->getContent();
        $this->assertFileExists(public_path('assets/catering/images/catering_banner_sans_espaces.webp'));
        $this->assertSame(1, substr_count($cateringHtml, '<h1'));
        $this->assertLessThan(
            strpos($cateringHtml, 'catering-deadline-title'),
            strpos($cateringHtml, 'catering_banner_sans_espaces.webp'),
        );

        $this->get(route('exhibitor.company.index'))
            ->assertOk()
            ->assertSee('assets/images/Banner Refrigaire Sponsoring.png', false);
    }

    public function test_choice_snapshots_are_visible_in_exhibitor_admin_commercial_details_and_exports(): void
    {
        Notification::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 10:00:00', 'Africa/Casablanca'));
        [$owner, $exhibitor] = $this->exhibitor();
        $product = CateringProduct::query()->where('code', 'BOX-LUNCH-CLASSIC')->firstOrFail();
        $response = $this->actingAs($owner)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'rc_number' => 'RC-12345',
            'consumption_date' => '2027-02-03',
            'pickup_name' => 'Nora Atlas',
            'pickup_phone' => '0611223344',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'options' => [
                    'sandwich' => 'Océan Fraicheur',
                    'salade' => 'Salade parmentière',
                    'boisson' => 'Soda',
                ],
            ]],
        ]);
        $order = CateringOrder::query()->sole();
        $response->assertRedirect(route('exhibitor.catering.orders.show', $order));

        $this->actingAs($owner)->get(route('exhibitor.catering.orders.show', $order))
            ->assertOk()->assertSee('Océan Fraicheur')->assertSee('Salade parmentière')->assertSee('Soda');
        $this->actingAs($exhibitor->commercial)->get(route('commercial.catering.orders.show', $order))
            ->assertOk()->assertSee('Océan Fraicheur')->assertSee('Salade parmentière')->assertSee('Soda');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.catering.orders.show', $order))
            ->assertOk()->assertSee('Océan Fraicheur')->assertSee('Salade parmentière')->assertSee('Soda');

        $commercialExport = $this->actingAs($exhibitor->commercial)->get(route('commercial.catering.export'))->streamedContent();
        $adminExport = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.catering.export'))->streamedContent();
        foreach ([$commercialExport, $adminExport] as $export) {
            $this->assertStringContainsString('Océan Fraicheur', $export);
            $this->assertStringContainsString('Salade parmentière', $export);
            $this->assertStringContainsString('Soda', $export);
        }

        CarbonImmutable::setTestNow();
    }

    public function test_exhibitor_order_history_shows_finance_follow_up_without_exposing_private_documents(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31', 'Africa/Casablanca'));
        [$user] = $this->exhibitor();
        $product = $this->product();
        $response = $this->actingAs($user)->post(route('exhibitor.catering.store'), [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(), 'rc_number' => 'RC-12345',
            'consumption_date' => '2027-02-03', 'pickup_name' => 'Nora', 'pickup_phone' => '0611',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $order = CateringOrder::query()->sole();
        $response->assertRedirect(route('exhibitor.catering.orders.show', $order));
        $this->get(route('exhibitor.catering.orders.index'))->assertOk()->assertSee($order->reference)->assertSee('examiner')->assertSee(asset('assets/catering/images/pack-petit-dejeuner.webp'), false);
        $this->get(route('exhibitor.catering.orders.show', $order))->assertOk()->assertSee('Assortiment de viennoiseries inclus')->assertSee('Facturation et paiement')->assertDontSee('Visualiser PDF')->assertSee(asset('assets/catering/images/pack-petit-dejeuner.webp'), false);
        CarbonImmutable::setTestNow();
    }

    public function test_admin_operational_status_change_notifies_only_the_owning_exhibitor(): void
    {
        Notification::fake();
        [$owner, $exhibitor] = $this->exhibitor();
        $admin = User::factory()->create(['role' => 'admin']);
        $order = CateringOrder::query()->create([
            'reference' => 'CAT-STATUS-TEST', 'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'exhibitor_id' => $exhibitor->id, 'commercial_id' => $exhibitor->commercial_id,
            'exhibitor_company_snapshot' => $exhibitor->company_name, 'consumption_date' => '2027-02-03',
            'pickup_name' => 'Nora Atlas', 'pickup_phone' => '0611223344', 'status' => 'registered',
            'total_reference' => '65.00', 'currency' => 'MAD',
        ]);

        $this->actingAs($admin)->patch(route('admin.catering.orders.status', $order), ['status' => 'to_process'])->assertRedirect();

        Notification::assertSentTo($owner, \App\Notifications\CateringOrderStatusChangedNotification::class);
        $this->assertDatabaseHas('catering_order_events', ['catering_order_id' => $order->id, 'event' => 'status_changed', 'to_status' => 'to_process']);
    }
}
