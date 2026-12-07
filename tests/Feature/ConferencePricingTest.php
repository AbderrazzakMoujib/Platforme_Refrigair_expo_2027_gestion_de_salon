<?php

namespace Tests\Feature;

use App\Enums\SlotRequestStatus;
use App\Enums\SlotStatus;
use App\Enums\SpaceType;
use App\Models\Space;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SlotService;
use App\Support\SlotCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

/**
 * Tarifs par espace modifiables par le Responsable Conférences,
 * et modification des réservations après validation.
 */
class ConferencePricingTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    private function manager(): User
    {
        return User::factory()->create(['role' => 'responsable_conferences', 'is_active' => true]);
    }

    private function space(SpaceType $type): Space
    {
        return Space::query()->where('type', $type->value)->firstOrFail();
    }

    public function test_spaces_start_with_the_catalog_prices(): void
    {
        $this->seedSlots();

        $this->assertSame((float) SlotCatalog::CONFERENCE_PRICE, $this->space(SpaceType::Conference)->currentPrice());
        $this->assertSame((float) SlotCatalog::LOUNGE_PRICE, $this->space(SpaceType::Lounge)->currentPrice());
        $this->assertSame(['conference' => 1500.0, 'lounge' => 1000.0], Space::currentPrices());
    }

    public function test_manager_changes_the_tariff_only_for_available_slots(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $conference = $this->space(SpaceType::Conference);

        // 1 option, 1 réservé, 1 payé : 9 disponibles + 1 option suivent le nouveau tarif.
        $this->slot('C2-1')->update(['status' => SlotStatus::Option, 'exhibitor_name' => 'Prospect']);
        $this->slot('C2-2')->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Media']);
        $this->slot('C3-1')->update(['status' => SlotStatus::Paid, 'exhibitor_name' => 'Client payé']);

        $this->actingAs($manager)
            ->put(route('responsable-conferences.tariffs.update', $conference), ['price_mad' => '21000.50', 'price_excl_tax' => '1 800'])
            ->assertRedirect(route('responsable-conferences.planning'))
            ->assertSessionHas('status', fn (string $message) => str_contains($message, 'International 1 800')
                && str_contains($message, 'Maroc 21 000,50 DH')
                && str_contains($message, 'synchronis'));
        $conference->refresh();
        $this->assertSame(1800.0, $conference->currentPrice());
        $this->assertSame('21000.50', $conference->fresh()->price_mad);
        $this->assertSame($manager->id, $conference->price_updated_by);
        $this->assertNotNull($conference->price_updated_at);

        // Disponibles : nouveau tarif.
        $this->assertSame('1800.00', $this->slot('C3-2')->price_excl_tax);
        $this->assertSame('1800.00', $this->slot('C3-6')->price_excl_tax);
        // Option (pas encore vendue) : nouveau tarif.
        $this->assertSame('1800.00', $this->slot('C2-1')->price_excl_tax);
        // Réservé / payé : prix convenu conservé.
        $this->assertSame('1500.00', $this->slot('C2-2')->price_excl_tax);
        $this->assertSame('1500.00', $this->slot('C3-1')->price_excl_tax);
        // L'autre espace n'est pas touché.
        $this->assertSame('1000.00', $this->slot('L2-1')->price_excl_tax);
    }

    public function test_revenue_uses_each_slot_agreed_price(): void
    {
        $this->seedSlots();
        $service = app(SlotService::class);
        $before = $service->stats()['total']['revenue'];

        $service->updateSpacePrice($this->space(SpaceType::Lounge), 1200, $this->manager());

        // Aucune vente modifiée : le CA ne bouge pas…
        $this->assertSame($before, $service->stats()['total']['revenue']);

        // …et une nouvelle réservation sur le lounge se fait au nouveau tarif.
        $this->slot('L2-1')->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Nouveau client']);
        $this->assertSame($before + 1200.0, $service->stats()['total']['revenue']);
    }

    public function test_price_input_is_validated(): void
    {
        $this->seedSlots();
        $space = $this->space(SpaceType::Conference);
        $this->actingAs($this->manager());

        $this->put(route('responsable-conferences.tariffs.update', $space), [
            'price_mad' => '1500,50',
            'price_excl_tax' => '1800.25',
        ])->assertRedirect(route('responsable-conferences.planning'))
            ->assertSessionHasNoErrors();

        $this->assertSame('1500.50', $space->fresh()->price_mad);
        $this->assertSame('1800.25', $space->fresh()->price_excl_tax);

        foreach (['', 'abc', '-10', '1500,999', '100000000'] as $invalid) {
            $this->put(route('responsable-conferences.tariffs.update', $space), [
                'price_mad' => $invalid,
                'price_excl_tax' => '1800.25',
            ])->assertSessionHasErrors('price_mad', null, 'price');
        }

        foreach (['', 'abc', '-10', '1499.999', '100000000'] as $invalid) {
            $this->put(route('responsable-conferences.tariffs.update', $space), [
                'price_mad' => '1500.50',
                'price_excl_tax' => $invalid,
            ])->assertSessionHasErrors('price_excl_tax', null, 'price');
        }
    }

    public function test_manager_updates_both_tariff_grids_without_changing_reserved_paid_or_quote_snapshots(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $space = $this->space(SpaceType::Conference);

        $madOption = $this->slot('C2-1');
        $madOption->update([
            'status' => SlotStatus::Option,
            'exhibitor_name' => 'Morocco option',
            'price_excl_tax' => '12000.00',
            'price_currency' => 'MAD',
            'price_country_code' => 'MA',
        ]);
        $eurOption = $this->slot('C2-3');
        $eurOption->update([
            'status' => SlotStatus::Option,
            'exhibitor_name' => 'International option',
            'price_excl_tax' => '1600.00',
            'price_currency' => 'EUR',
            'price_country_code' => 'FR',
        ]);

        $reserved = $this->slot('C2-2');
        $reserved->update([
            'status' => SlotStatus::Reserved,
            'exhibitor_name' => 'Confirmed reservation',
            'price_excl_tax' => '14000.00',
            'price_currency' => 'MAD',
            'price_country_code' => 'MA',
        ]);
        $paid = $this->slot('C3-1');
        $paid->update([
            'status' => SlotStatus::Paid,
            'exhibitor_name' => 'Paid reservation',
            'price_excl_tax' => '1700.00',
            'price_currency' => 'EUR',
            'price_country_code' => 'FR',
        ]);

        $exhibitor = $this->exhibitor('Historical tariff');
        $historicSlot = $this->slot('C3-2');
        $historicSlot->update([
            'status' => SlotStatus::Reserved,
            'exhibitor_id' => $exhibitor->id,
            'price_excl_tax' => '1500.00',
            'price_currency' => 'EUR',
            'price_country_code' => 'FR',
        ]);
        $order = app(OrderService::class)->requestForSlot($exhibitor->user, $historicSlot, 'RC-HIST-001');

        $this->actingAs($manager)
            ->put(route('responsable-conferences.tariffs.update', $space), [
                'price_mad' => '1850,50',
                'price_excl_tax' => '1750.25',
            ])
            ->assertRedirect(route('responsable-conferences.planning'))
            ->assertSessionHasNoErrors();

        $space->refresh();
        $this->assertSame('1850.50', $space->price_mad);
        $this->assertSame('1750.25', $space->price_excl_tax);

        $this->assertSame('1850.50', $madOption->fresh()->price_excl_tax);
        $this->assertSame('MAD', $madOption->fresh()->price_currency);
        $this->assertSame('1750.25', $eurOption->fresh()->price_excl_tax);
        $this->assertSame('EUR', $eurOption->fresh()->price_currency);
        $this->assertSame('14000.00', $reserved->fresh()->price_excl_tax);
        $this->assertSame('MAD', $reserved->fresh()->price_currency);
        $this->assertSame('1700.00', $paid->fresh()->price_excl_tax);
        $this->assertSame('EUR', $paid->fresh()->price_currency);

        $this->assertSame('FR', $order->pricing_snapshot['country_code']);
        $this->assertSame('EUR', $order->currency);
        $this->assertSame('1500.00', $order->items->first()->source_snapshot['price_snapshot']);
        $this->assertSame('1500.00', $order->items->first()->source_snapshot['source_unit_amount']);
    }

    public function test_a_released_slot_takes_the_current_tariff_again(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $service = app(SlotService::class);

        // Réservé à 1 500 €, puis le tarif passe à 1 800 €.
        $slot = $this->slot('C3-1');
        $slot->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Ancien client']);
        $service->updateSpacePrice($this->space(SpaceType::Conference), 1800, $manager);
        $this->assertSame('1500.00', $slot->fresh()->price_excl_tax);

        // Libération depuis le planning : le créneau reprend le tarif en vigueur.
        $this->actingAs($manager)
            ->delete(route('responsable-conferences.reservations.destroy', $slot))
            ->assertRedirect(route('responsable-conferences.planning'));

        $slot->refresh();
        $this->assertSame(SlotStatus::Available, $slot->status);
        $this->assertSame('1800.00', $slot->price_excl_tax);
    }

    public function test_only_the_conference_manager_can_change_a_tariff(): void
    {
        $this->seedSlots();
        $space = $this->space(SpaceType::Conference);

        $this->put(route('responsable-conferences.tariffs.update', $space), ['price_excl_tax' => 1])
            ->assertRedirect(route('login'));

        foreach (['admin', 'commercial', 'responsable_technique'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]))
                ->put(route('responsable-conferences.tariffs.update', $space), ['price_excl_tax' => 1])
                ->assertForbidden();
        }

        $this->actingAs($this->exhibitor('ClimaTech')->user)
            ->put(route('responsable-conferences.tariffs.update', $space), ['price_excl_tax' => 1])
            ->assertForbidden();

        $this->assertSame(1500.0, $space->fresh()->currentPrice());
    }

    public function test_new_tariff_is_shown_everywhere_including_the_pdf_rules(): void
    {
        $this->seedSlots();
        app(SlotService::class)->updateSpacePrice($this->space(SpaceType::Conference), 1750, $this->manager());

        $this->actingAs($this->manager())
            ->get(route('responsable-conferences.planning'))
            ->assertOk()
            ->assertSee('Tarifs des espaces')
            ->assertSee('1 750 €');

        $this->actingAs($this->exhibitor('ClimaTech')->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->assertSee('1 750');

        $tariffs = Space::query()->get()->keyBy(fn (Space $space) => $space->type->value)
            ->map(fn (Space $space) => ['MAD' => $space->priceForCurrency('MAD'), 'EUR' => $space->priceForCurrency('EUR')])
            ->all();
        $this->assertStringContainsString('International 1 750,00 €', SlotCatalog::rules('fr', $tariffs)[0]);
        $this->assertStringContainsString('International €1,750.00', SlotCatalog::rules('en', $tariffs)[0]);
        $this->assertStringContainsString('International 1 000,00 €', SlotCatalog::rules('fr', $tariffs)[1]);
    }

    public function test_exhibitor_planning_has_one_tab_and_panel_per_day_and_valid_script_comments(): void
    {
        $this->seedSlots();

        $html = $this->actingAs($this->exhibitor('ClimaTech')->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->getContent();

        foreach (['2027-02-02', '2027-02-03', '2027-02-04'] as $day) {
            $this->assertStringContainsString('data-day="'.$day.'"', $html);
            $this->assertStringContainsString('data-day-panel="'.$day.'"', $html);
        }

        // Un commentaire « *// … * » cassait tout le script : les onglets de date ne répondaient plus.
        $this->assertDoesNotMatchRegularExpression('/^\s*\*\/\//m', $html);
    }

    public function test_a_validated_reservation_can_still_be_modified_by_the_manager(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $exhibitor = $this->exhibitor('ClimaTech');
        $slot = $this->slot('C3-1');

        $request = $exhibitor->slotRequests()->create([
            'type' => 'conference',
            'title' => 'Titre initial',
            'summary' => 'Résumé initial',
            'speakers' => 'Intervenant initial',
            'first_choice_slot_id' => $slot->id,
            'status' => SlotRequestStatus::Pending,
        ]);

        app(SlotService::class)->accept($request, $slot->id, $manager);
        $this->assertSame(SlotRequestStatus::Accepted, $request->fresh()->status);

        $this->actingAs($manager)
            ->get(route('responsable-conferences.planning'))
            ->assertOk()
            ->assertViewHas('editableReservationIds', fn (array $ids) => in_array($slot->id, $ids, true))
            // Une réservation validée ne se supprime pas depuis le planning (annulation via les demandes).
            ->assertViewHas('manualReservationIds', fn (array $ids) => ! in_array($slot->id, $ids, true))
            ->assertSee('Validée');

        $this->put(route('responsable-conferences.reservations.update', $slot), [
            'title' => 'Titre corrigé après validation',
            'summary' => 'Résumé corrigé',
            'speakers' => 'Nouvel intervenant',
            'notes' => 'Changement demandé par téléphone',
        ])->assertRedirect(route('responsable-conferences.planning'))
            ->assertSessionHasNoErrors();

        $slot->refresh();
        $this->assertSame('Titre corrigé après validation', $slot->title);
        $this->assertSame('Changement demandé par téléphone', $slot->notes);
        // Le créneau et son titulaire restent les mêmes.
        $this->assertSame($exhibitor->id, $slot->exhibitor_id);
        $this->assertSame(SlotStatus::Reserved, $slot->status);

        // La demande validée est synchronisée.
        $request->refresh();
        $this->assertSame('Titre corrigé après validation', $request->title);
        $this->assertSame('Nouvel intervenant', $request->speakers);
        $this->assertSame(SlotRequestStatus::Accepted, $request->status);

        // Toujours pas de suppression directe d'une réservation validée.
        $this->delete(route('responsable-conferences.reservations.destroy', $slot))->assertForbidden();
    }

    public function test_reservations_owned_by_a_commercial_stay_out_of_the_manager_edit(): void
    {
        $this->seedSlots();
        $commercial = $this->commercial();
        $slot = $this->slot('C3-2');
        $slot->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Client du commercial', 'commercial_id' => $commercial->id]);

        $this->actingAs($this->manager())
            ->put(route('responsable-conferences.reservations.update', $slot), ['title' => 'Tentative'])
            ->assertForbidden();

        $this->assertNull($slot->fresh()->title);
    }
}
