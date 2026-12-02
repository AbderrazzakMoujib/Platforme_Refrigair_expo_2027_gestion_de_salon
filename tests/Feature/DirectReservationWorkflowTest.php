<?php

namespace Tests\Feature;

use App\Enums\SlotRequestStatus;
use App\Enums\SlotStatus;
use App\Models\SlotRequest;
use App\Models\SlotRequestDecision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

/**
 * Réservation directe par le Responsable pour un exposant inscrit :
 * même circuit qu'une demande acceptée. Annulation d'une demande par l'exposant.
 */
class DirectReservationWorkflowTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    private function manager(): User
    {
        return User::factory()->create(['role' => 'responsable_conferences', 'is_active' => true]);
    }

    private function book(string $code, array $data)
    {
        $slot = $this->slot($code);

        return $this->post(route('responsable-conferences.reservations.store'), $data + [
            'slot_id' => $slot->id,
            'space_id' => $slot->space_id,
            'date' => $slot->date->toDateString(),
        ]);
    }

    public function test_a_direct_reservation_for_an_exhibitor_creates_an_accepted_request(): void
    {
        Storage::fake('local');
        $this->seedSlots();
        $manager = $this->manager();
        $exhibitor = $this->exhibitor('ClimaTech');

        $this->actingAs($manager);
        $this->book('C3-1', [
            'status' => 'reserved',
            'holder_type' => 'exhibitor',
            'exhibitor_id' => $exhibitor->id,
            'title' => 'Froid industriel',
        ])->assertSessionHasNoErrors();

        $slot = $this->slot('C3-1');
        $request = SlotRequest::query()->where('assigned_slot_id', $slot->id)->firstOrFail();

        $this->assertSame(SlotRequestStatus::Accepted, $request->status);
        $this->assertSame($exhibitor->id, $request->exhibitor_id);
        $this->assertSame('Froid industriel', $request->title);
        $this->assertSame($manager->id, $request->processed_by);
        $this->assertTrue(SlotRequestDecision::query()->where('slot_request_id', $request->id)->where('decision', 'accepted')->exists());

        // Listée une seule fois dans « Réservations confirmées », comme demande acceptée.
        $this->get(route('responsable-conferences.confirmed'))
            ->assertViewHas('confirmations', fn ($page) => $page->total() === 1 && $page->items()[0]->source === 'request');

        // Côté exposant : « Ma conférence » avec support + messagerie, pas de bloc RES.
        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->assertViewHas('directSlots', fn ($slots) => $slots->isEmpty())
            ->assertViewHas('selectedConference', fn ($selected) => $selected?->id === $request->id)
            ->assertSee(route('exhibitor.conferences.collaboration.support', $request), false);

        // Le support passe par la vérification du Responsable.
        $this->post(route('exhibitor.conferences.collaboration.support', $request), [
            'support' => UploadedFile::fake()->create('deck.pdf', 300, 'application/pdf'),
            'support_details' => 'Présentation des nouvelles gammes.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('pending', $request->fresh()->support_review_status);
        $this->assertTrue($manager->notifications()->where('data->type', 'conference_support')->exists());
    }

    public function test_external_holders_and_options_do_not_create_a_request(): void
    {
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');
        $this->actingAs($this->manager());

        $this->book('C3-1', ['status' => 'reserved', 'holder_type' => 'external', 'exhibitor_name' => 'Media'])
            ->assertSessionHasNoErrors();
        $this->book('C3-2', ['status' => 'option', 'holder_type' => 'exhibitor', 'exhibitor_id' => $exhibitor->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, SlotRequest::query()->count());
        $this->assertSame(SlotStatus::Option, $this->slot('C3-2')->status);
    }

    /** Réservation directe acceptée pour ClimaTech sur C3-1. */
    private function directReservation(User $manager): SlotRequest
    {
        $exhibitor = $this->exhibitor('ClimaTech');
        $this->actingAs($manager);
        $this->book('C3-1', ['status' => 'reserved', 'holder_type' => 'exhibitor', 'exhibitor_id' => $exhibitor->id, 'title' => 'Froid industriel'])
            ->assertSessionHasNoErrors();

        return SlotRequest::query()->where('assigned_slot_id', $this->slot('C3-1')->id)->firstOrFail();
    }

    public function test_manager_can_cancel_a_direct_reservation_later_from_the_planning(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $request = $this->directReservation($manager);

        $this->get(route('responsable-conferences.planning'))
            ->assertOk()
            ->assertSee(route('responsable-conferences.requests.destroy', $request->id), false);

        $this->from(route('responsable-conferences.planning'))
            ->delete(route('responsable-conferences.requests.destroy', $request), ['reason' => 'Changement de programme'])
            ->assertRedirect(route('responsable-conferences.planning'));

        $this->assertSame(SlotRequestStatus::Cancelled, $request->fresh()->status);
        $this->assertSame(SlotStatus::Available, $this->slot('C3-1')->status);
        $this->assertTrue($request->exhibitor->user->notifications()->where('data->type', 'conference_reservation_cancelled')->exists());
    }

    public function test_exhibitor_asks_for_cancellation_and_the_manager_confirms_it(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $request = $this->directReservation($manager);
        $exhibitorUser = $request->exhibitor->user;

        // L'exposant ne peut pas annuler directement une réservation acceptée…
        $this->actingAs($exhibitorUser)
            ->patch(route('exhibitor.slots.request.cancel', $request))
            ->assertForbidden();

        // …il envoie une demande d'annulation (motif obligatoire).
        $this->get(route('exhibitor.slots.index'))
            ->assertSee('Demander l’annulation de cette réservation');

        $this->post(route('exhibitor.slots.request.cancellation', $request), ['cancellation_reason' => ''])
            ->assertSessionHasErrors('cancellation_reason', null, 'cancellation');

        $this->post(route('exhibitor.slots.request.cancellation', $request), ['cancellation_reason' => 'Notre intervenant est indisponible.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $request->refresh();
        $this->assertTrue($request->hasPendingCancellation());
        // La réservation reste active tant que le Responsable n'a pas décidé.
        $this->assertSame(SlotRequestStatus::Accepted, $request->status);
        $this->assertSame(SlotStatus::Reserved, $this->slot('C3-1')->status);
        $this->assertTrue($manager->notifications()->where('data->type', 'conference_cancellation_request')->exists());
        $this->assertTrue($request->conferenceMessages()->where('body', 'like', '%Notre intervenant est indisponible.%')->exists());

        // Pas de 2e demande tant que la première est en attente.
        $this->post(route('exhibitor.slots.request.cancellation', $request), ['cancellation_reason' => 'Encore une fois'])
            ->assertForbidden();

        $this->get(route('exhibitor.slots.index'))->assertSee('Demande d’annulation envoyée');

        // Le Responsable la retrouve dans l'onglet dédié et confirme.
        $this->actingAs($manager)
            ->get(route('responsable-conferences.requests.index', ['status' => 'cancellation']))
            ->assertOk()
            ->assertViewHas('requests', fn ($page) => $page->total() === 1)
            ->assertSee('Notre intervenant est indisponible.')
            ->assertSee('Confirmer l’annulation');

        $this->delete(route('responsable-conferences.requests.destroy', $request))->assertRedirect();

        $request->refresh();
        $this->assertSame(SlotRequestStatus::Cancelled, $request->status);
        $this->assertStringContainsString('Notre intervenant est indisponible.', $request->rejection_reason);
        $this->assertSame(SlotStatus::Available, $this->slot('C3-1')->status);
        $this->assertTrue($exhibitorUser->notifications()->where('data->type', 'conference_reservation_cancelled')->exists());
    }

    public function test_manager_can_decline_a_cancellation_request(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $request = $this->directReservation($manager);
        $exhibitorUser = $request->exhibitor->user;

        $this->actingAs($exhibitorUser)
            ->post(route('exhibitor.slots.request.cancellation', $request), ['cancellation_reason' => 'Petit doute sur la date.']);

        // Seul le Responsable peut refuser.
        $this->patch(route('responsable-conferences.requests.cancellation.decline', $request))->assertForbidden();

        $this->actingAs($manager)
            ->patch(route('responsable-conferences.requests.cancellation.decline', $request), ['note' => 'Merci de nous appeler.'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $request->refresh();
        $this->assertFalse($request->hasPendingCancellation());
        $this->assertSame(SlotRequestStatus::Accepted, $request->status);
        $this->assertSame(SlotStatus::Reserved, $this->slot('C3-1')->status);
        $this->assertTrue($exhibitorUser->notifications()->where('data->type', 'conference_cancellation_declined')->exists());

        // Il peut de nouveau demander l'annulation plus tard.
        $this->actingAs($exhibitorUser)
            ->post(route('exhibitor.slots.request.cancellation', $request), ['cancellation_reason' => 'Finalement indisponible.'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($request->fresh()->hasPendingCancellation());
    }

    public function test_commercial_cannot_release_or_downgrade_a_validated_reservation_but_can_edit_its_details(): void
    {
        $this->seedSlots();
        $commercial = $this->commercial();
        $manager = $this->manager();
        $exhibitor = $this->exhibitor('ClimaTech', true, $commercial);
        $request = $exhibitor->slotRequests()->create([
            'type' => 'conference', 'title' => 'Titre initial', 'summary' => 'Résumé', 'speakers' => 'Intervenant',
            'first_choice_slot_id' => $this->slot('C3-1')->id, 'status' => SlotRequestStatus::Pending,
        ]);
        app(\App\Services\SlotService::class)->accept($request, $this->slot('C3-1')->id, $manager);
        $slot = $this->slot('C3-1');

        $this->actingAs($commercial);

        foreach (['available', 'option'] as $status) {
            $this->put(route('commercial.slots.update', $slot), [
                'status' => $status, 'holder_type' => 'exhibitor', 'exhibitor_id' => $exhibitor->id,
            ])->assertSessionHasErrors('status', null, 'slot');
        }

        $this->assertSame(SlotStatus::Reserved, $slot->fresh()->status);
        $this->assertSame(SlotRequestStatus::Accepted, $request->fresh()->status);

        // Le suivi du paiement reste possible : Réservé → Payé → Réservé.
        foreach (['paid' => SlotStatus::Paid, 'reserved' => SlotStatus::Reserved] as $status => $expected) {
            $this->put(route('commercial.slots.update', $slot), [
                'status' => $status, 'holder_type' => 'exhibitor', 'exhibitor_id' => $exhibitor->id, 'title' => 'Titre initial',
            ])->assertSessionHasNoErrors();
            $this->assertSame($expected, $slot->fresh()->status);
        }
        $this->assertSame(SlotRequestStatus::Accepted, $request->fresh()->status);

        // Les informations restent modifiables, et la demande suit.
        $this->put(route('commercial.slots.update', $slot), [
            'status' => 'reserved', 'holder_type' => 'exhibitor', 'exhibitor_id' => $exhibitor->id,
            'title' => 'Titre corrigé par le commercial', 'summary' => 'Nouveau résumé', 'speakers' => 'Nouvel intervenant',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Titre corrigé par le commercial', $slot->fresh()->title);
        $this->assertSame('Titre corrigé par le commercial', $request->fresh()->title);
        $this->assertSame('Nouvel intervenant', $request->fresh()->speakers);

        // Le Responsable, lui, peut toujours annuler.
        $this->actingAs($manager)
            ->delete(route('responsable-conferences.requests.destroy', $request))
            ->assertRedirect();
        $this->assertSame(SlotStatus::Available, $slot->fresh()->status);
    }

    public function test_manager_confirms_an_option_and_the_exhibitor_gets_the_full_workflow(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $exhibitor = $this->exhibitor('ClimaTech');

        $this->actingAs($manager);
        $this->book('C3-2', ['status' => 'option', 'holder_type' => 'exhibitor', 'exhibitor_id' => $exhibitor->id])
            ->assertSessionHasNoErrors();
        $slot = $this->slot('C3-2');
        $this->assertSame(0, SlotRequest::query()->count());

        $this->get(route('responsable-conferences.planning'))
            ->assertSee(route('responsable-conferences.reservations.confirm', $slot), false)
            ->assertSee('Confirmer l’option');

        $this->patch(route('responsable-conferences.reservations.confirm', $slot), ['status' => 'available'])
            ->assertSessionHasErrors('status');

        $this->patch(route('responsable-conferences.reservations.confirm', $slot), ['status' => 'paid'])
            ->assertRedirect(route('responsable-conferences.planning'));

        $this->assertSame(SlotStatus::Paid, $slot->fresh()->status);
        $request = SlotRequest::query()->where('assigned_slot_id', $slot->id)->firstOrFail();
        $this->assertSame(SlotRequestStatus::Accepted, $request->status);

        // Un créneau déjà confirmé ne se « reconfirme » pas.
        $this->patch(route('responsable-conferences.reservations.confirm', $slot), ['status' => 'reserved'])
            ->assertSessionHasErrors('status');
        $this->assertSame(1, SlotRequest::query()->count());
    }

    public function test_exhibitor_completes_the_details_of_a_direct_reservation(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $request = $this->directReservation($manager);
        $exhibitorUser = $request->exhibitor->user;

        $this->actingAs($exhibitorUser)
            ->get(route('exhibitor.slots.index'))
            ->assertSee('Merci de compléter le résumé et les intervenants')
            ->assertSee(route('exhibitor.slots.request.details', $request), false);

        $this->put(route('exhibitor.slots.request.details', $request), ['title' => 'X', 'summary' => '', 'speakers' => ''])
            ->assertSessionHasErrors(['summary', 'speakers'], null, 'details');

        $this->put(route('exhibitor.slots.request.details', $request), [
            'title' => 'Froid industriel et efficacité',
            'summary' => "Ligne 1\nLigne 2",
            'speakers' => 'Sara Alami, directrice technique',
        ])->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('Froid industriel et efficacité', $request->title);
        $this->assertSame('Sara Alami, directrice technique', $request->speakers);
        $this->assertSame('Sara Alami, directrice technique', $this->slot('C3-1')->speakers);
        $this->assertTrue($manager->notifications()->where('data->title', 'Informations de conférence complétées')->exists());

        $this->get(route('exhibitor.slots.index'))->assertDontSee('Merci de compléter le résumé et les intervenants');

        // Un autre exposant ne peut pas modifier ces informations.
        $this->actingAs($this->exhibitor('Autre')->user)
            ->put(route('exhibitor.slots.request.details', $request), ['title' => 'Pirate', 'summary' => 'x', 'speakers' => 'y'])
            ->assertForbidden();
    }

    public function test_link_command_attaches_existing_exhibitor_reservations(): void
    {
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');
        $this->slot('L2-3')->update(['status' => SlotStatus::Reserved, 'exhibitor_id' => $exhibitor->id]);
        $this->slot('L3-3')->update(['status' => SlotStatus::Paid, 'exhibitor_id' => $exhibitor->id]);
        $this->slot('C2-1')->update(['status' => SlotStatus::Option, 'exhibitor_id' => $exhibitor->id]);
        $this->slot('C2-2')->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Media']);

        $this->artisan('slots:link-reservations', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, SlotRequest::query()->count());

        $this->artisan('slots:link-reservations')->assertSuccessful();

        $this->assertSame(
            ['L2-3', 'L3-3'],
            SlotRequest::query()->with('assignedSlot')->get()->map(fn ($request) => $request->assignedSlot->code)->sort()->values()->all()
        );

        // Relancer la commande ne crée pas de doublon.
        $this->artisan('slots:link-reservations')->assertSuccessful();
        $this->assertSame(2, SlotRequest::query()->count());
    }

    public function test_pending_requests_are_auto_rejected_when_no_choice_is_left(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $winner = $this->exhibitor('Gagnant');
        $blocked = $this->exhibitor('Bloqué');
        $flexible = $this->exhibitor('Flexible');

        // « Bloqué » ne visait que C3-1 ; « Flexible » avait C3-2 en 2e choix.
        $blockedRequest = $blocked->slotRequests()->create([
            'type' => 'conference', 'title' => 'Seul choix', 'summary' => 'R', 'speakers' => 'I',
            'first_choice_slot_id' => $this->slot('C3-1')->id, 'status' => SlotRequestStatus::Pending,
        ]);
        $flexibleRequest = $flexible->slotRequests()->create([
            'type' => 'conference', 'title' => 'Deux choix', 'summary' => 'R', 'speakers' => 'I',
            'first_choice_slot_id' => $this->slot('C3-1')->id,
            'second_choice_slot_id' => $this->slot('C3-2')->id,
            'status' => SlotRequestStatus::Pending,
        ]);

        // Le Responsable réserve directement C3-1 pour un autre exposant.
        $this->actingAs($manager);
        $this->book('C3-1', ['status' => 'reserved', 'holder_type' => 'exhibitor', 'exhibitor_id' => $winner->id])
            ->assertSessionHasNoErrors();

        $blockedRequest->refresh();
        $this->assertSame(SlotRequestStatus::Rejected, $blockedRequest->status);
        $this->assertStringContainsString('C3-1', $blockedRequest->rejection_reason);
        $this->assertTrue(SlotRequestDecision::query()->where('slot_request_id', $blockedRequest->id)->where('decision', 'rejected')->exists());
        $this->assertTrue($blocked->user->notifications()->where('data->slot_request_id', $blockedRequest->id)->exists());

        // Il reste C3-2 libre : la demande « Flexible » reste en attente.
        $this->assertSame(SlotRequestStatus::Pending, $flexibleRequest->fresh()->status);

        // Une option sur C3-2 bloque son dernier choix : refus automatique.
        $this->book('C3-2', ['status' => 'option', 'holder_type' => 'external', 'exhibitor_name' => 'Prospect'])
            ->assertSessionHasNoErrors();
        $this->assertSame(SlotRequestStatus::Rejected, $flexibleRequest->fresh()->status);
    }

    public function test_exhibitor_can_cancel_their_own_pending_request(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $exhibitor = $this->exhibitor('ClimaTech');
        $request = $exhibitor->slotRequests()->create([
            'type' => 'conference',
            'title' => 'Demande à annuler',
            'summary' => 'Résumé',
            'speakers' => 'Intervenant',
            'first_choice_slot_id' => $this->slot('C3-1')->id,
            'status' => SlotRequestStatus::Pending,
        ]);

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.slots.index'))
            ->assertSee(route('exhibitor.slots.request.cancel', $request), false)
            ->assertSee('Annuler la demande');

        $this->patch(route('exhibitor.slots.request.cancel', $request))
            ->assertRedirect(route('exhibitor.slots.index'))
            ->assertSessionHas('status');

        $request->refresh();
        $this->assertSame(SlotRequestStatus::Cancelled, $request->status);
        $this->assertSame('Annulée par l’exposant.', $request->rejection_reason);
        $this->assertTrue(SlotRequestDecision::query()->where('slot_request_id', $request->id)->where('decision', 'cancelled')->exists());
        $this->assertTrue($manager->notifications()->where('data->type', 'conference_cancelled')->exists());

        // Le créneau reste libre et la demande ne peut plus être annulée une 2e fois.
        $this->assertSame(SlotStatus::Available, $this->slot('C3-1')->status);
        $this->patch(route('exhibitor.slots.request.cancel', $request))->assertForbidden();
    }

    public function test_exhibitor_cannot_cancel_another_exhibitor_or_an_accepted_request(): void
    {
        $this->seedSlots();
        $manager = $this->manager();
        $owner = $this->exhibitor('ClimaTech');
        $other = $this->exhibitor('Autre');

        $pending = $owner->slotRequests()->create([
            'type' => 'conference', 'title' => 'A', 'summary' => 'R', 'speakers' => 'I',
            'first_choice_slot_id' => $this->slot('C3-1')->id, 'status' => SlotRequestStatus::Pending,
        ]);
        $accepted = $owner->slotRequests()->create([
            'type' => 'conference', 'title' => 'B', 'summary' => 'R', 'speakers' => 'I',
            'first_choice_slot_id' => $this->slot('C3-2')->id, 'status' => SlotRequestStatus::Pending,
        ]);
        app(\App\Services\SlotService::class)->accept($accepted, $this->slot('C3-2')->id, $manager);

        $this->actingAs($other->user)
            ->patch(route('exhibitor.slots.request.cancel', $pending))
            ->assertForbidden();

        $this->actingAs($owner->user)
            ->patch(route('exhibitor.slots.request.cancel', $accepted))
            ->assertForbidden();

        $this->assertSame(SlotRequestStatus::Pending, $pending->fresh()->status);
        $this->assertSame(SlotRequestStatus::Accepted, $accepted->fresh()->status);
    }
}
