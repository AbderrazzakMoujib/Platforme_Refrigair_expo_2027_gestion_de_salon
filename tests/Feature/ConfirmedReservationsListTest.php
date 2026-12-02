<?php

namespace Tests\Feature;

use App\Enums\SlotRequestStatus;
use App\Enums\SlotStatus;
use App\Models\SlotRequest;
use App\Models\User;
use App\Services\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

/**
 * « Réservations confirmées » du Responsable Conférences :
 * demandes acceptées (#RC) + réservations directes du planning (#RD).
 */
class ConfirmedReservationsListTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    private function manager(): User
    {
        return User::factory()->create(['role' => 'responsable_conferences', 'is_active' => true]);
    }

    /** 1 demande acceptée (C3-1) + 2 réservations directes (C2-2 réservé, L1-3 payé) + 1 option (C2-3). */
    private function scenario(User $manager): void
    {
        $this->seedSlots();

        $exhibitor = $this->exhibitor('ClimaTech');
        $request = $exhibitor->slotRequests()->create([
            'type' => 'conference',
            'title' => 'Demande ClimaTech',
            'summary' => 'Résumé',
            'speakers' => 'Intervenant',
            'first_choice_slot_id' => $this->slot('C3-1')->id,
            'status' => SlotRequestStatus::Pending,
        ]);
        app(SlotService::class)->accept($request, $this->slot('C3-1')->id, $manager);

        $this->slot('C2-2')->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Media', 'title' => 'Présentation Media', 'created_by' => $manager->id]);
        $this->slot('L1-3')->update(['status' => SlotStatus::Paid, 'exhibitor_name' => 'FIRST THERM']);
        $this->slot('C2-3')->update(['status' => SlotStatus::Option, 'exhibitor_name' => 'Prospect en option']);
    }

    public function test_direct_planning_reservations_are_listed_with_accepted_requests(): void
    {
        $manager = $this->manager();
        $this->scenario($manager);

        $this->actingAs($manager)
            ->get(route('responsable-conferences.confirmed'))
            ->assertOk()
            ->assertViewHas('totalConfirmed', 3)
            ->assertViewHas('conferenceCount', 2)
            ->assertViewHas('loungeCount', 1)
            ->assertViewHas('companiesCount', 3)
            ->assertViewHas('confirmations', function ($page) {
                $sources = collect($page->items())
                    ->mapWithKeys(fn ($row) => [$row->assignedSlot->code => $row->source])
                    ->sortKeys()
                    ->all();

                // La demande acceptée n'apparaît qu'une fois (pas en doublon comme réservation directe).
                return $page->total() === 3
                    && $sources === ['C2-2' => 'direct', 'C3-1' => 'request', 'L1-3' => 'direct'];
            })
            ->assertSee('Demande ClimaTech')
            ->assertSee('Présentation Media')
            ->assertSee('FIRST THERM')
            ->assertSee('#RD-')
            ->assertSee('#RC-')
            ->assertSee('Réservation directe')
            ->assertSee('Demande acceptée')
            // Une option n'est pas une réservation confirmée.
            ->assertDontSee('Prospect en option');
    }

    public function test_filters_apply_to_direct_reservations(): void
    {
        $manager = $this->manager();
        $this->scenario($manager);
        $this->actingAs($manager);

        $this->get(route('responsable-conferences.confirmed', ['type' => 'lounge']))
            ->assertViewHas('confirmations', fn ($page) => $page->total() === 1
                && $page->items()[0]->assignedSlot->code === 'L1-3');

        $this->get(route('responsable-conferences.confirmed', ['search' => 'media']))
            ->assertViewHas('confirmations', fn ($page) => $page->total() === 1
                && $page->items()[0]->assignedSlot->code === 'C2-2');

        $this->get(route('responsable-conferences.confirmed', ['search' => 'C2-2']))
            ->assertViewHas('confirmations', fn ($page) => $page->total() === 1);

        // Les statistiques du haut restent globales.
        $this->get(route('responsable-conferences.confirmed', ['type' => 'lounge']))
            ->assertViewHas('totalConfirmed', 3);
    }

    public function test_pagination_covers_both_sources(): void
    {
        $manager = $this->manager();
        $this->seedSlots();

        foreach (['C2-1', 'C2-2', 'C2-3', 'C2-4', 'C2-5', 'C2-6', 'C3-1', 'C3-2', 'C3-3', 'C3-4', 'C3-5', 'C3-6'] as $code) {
            $this->slot($code)->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Client '.$code]);
        }

        $this->actingAs($manager)
            ->get(route('responsable-conferences.confirmed', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('confirmations', fn ($page) => $page->total() === 12
                && $page->currentPage() === 2
                && count($page->items()) === 2);
    }

    public function test_a_cancelled_accepted_request_is_no_longer_listed_as_confirmed(): void
    {
        $manager = $this->manager();
        $this->scenario($manager);

        $request = SlotRequest::query()->where('title', 'Demande ClimaTech')->firstOrFail();
        app(SlotService::class)->cancelRequest($request, $manager, 'Annulé par l’exposant');

        $this->actingAs($manager)
            ->get(route('responsable-conferences.confirmed'))
            ->assertOk()
            ->assertViewHas('totalConfirmed', 2)
            ->assertDontSee('Demande ClimaTech');

        // Elle reste visible dans l'historique.
        $this->get(route('responsable-conferences.history'))
            ->assertOk()
            ->assertSee('Demande ClimaTech');
    }

    public function test_export_contains_both_sources(): void
    {
        $manager = $this->manager();
        $this->scenario($manager);

        $content = $this->actingAs($manager)
            ->get(route('responsable-conferences.confirmed.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Source', $content);
        $this->assertStringContainsString('Demande ClimaTech', $content);
        $this->assertStringContainsString('Demande acceptée', $content);
        $this->assertStringContainsString('Media', $content);
        $this->assertStringContainsString('Réservation directe', $content);
        $this->assertStringNotContainsString('Prospect en option', $content);
    }
}
