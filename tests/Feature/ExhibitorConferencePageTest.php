<?php

namespace Tests\Feature;

use App\Enums\SlotRequestStatus;
use App\Enums\SlotStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

/** Page exposant « Conférences & Lounge » : réservations directes, compteurs, jour par défaut, PDF. */
class ExhibitorConferencePageTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    public function test_a_slot_reserved_directly_by_the_organisation_is_listed_and_accepts_a_support(): void
    {
        Storage::fake('local');
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');
        $slot = $this->slot('C2-1');
        $slot->update(['status' => SlotStatus::Reserved, 'exhibitor_id' => $exhibitor->id, 'title' => 'Atelier froid']);

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->assertViewHas('directSlots', fn ($slots) => $slots->pluck('code')->all() === ['C2-1'])
            ->assertSee('RES-C2-1')
            ->assertSee("Réservé par l'organisation", false)
            ->assertSee('Atelier froid')
            ->assertSee(route('exhibitor.slots.support.store', $slot), false);

        $this->post(route('exhibitor.slots.support.store', $slot), [
            'support' => UploadedFile::fake()->create('presentation.pdf', 200, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertNotNull($slot->fresh()->support_path);

        $this->get(route('exhibitor.slots.index'))
            ->assertSee('Support envoyé')
            ->assertSee(route('exhibitor.slots.support.download', $slot), false);
    }

    public function test_a_slot_obtained_through_an_accepted_request_is_not_listed_twice(): void
    {
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');
        $slot = $this->slot('C3-1');
        $exhibitor->slotRequests()->create([
            'type' => 'conference',
            'title' => 'Ma demande',
            'summary' => 'Résumé',
            'speakers' => 'Intervenant',
            'first_choice_slot_id' => $slot->id,
            'assigned_slot_id' => $slot->id,
            'status' => SlotRequestStatus::Accepted,
        ]);
        $slot->update(['status' => SlotStatus::Reserved, 'exhibitor_id' => $exhibitor->id]);

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->assertViewHas('directSlots', fn ($slots) => $slots->isEmpty())
            ->assertDontSee('RES-C3-1');
    }

    public function test_counters_add_up_and_options_count_as_unavailable(): void
    {
        $this->seedSlots();
        $this->slot('C2-1')->update(['status' => SlotStatus::Option, 'exhibitor_name' => 'Prospect']);
        $this->slot('C2-2')->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Media']);

        $this->actingAs($this->exhibitor('ClimaTech')->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->assertSeeInOrder(['Total des créneaux', '23', 'Disponibles', '21', 'Réservés / en option', '2'])
            // Les autres titulaires ne sont jamais envoyés dans la page.
            ->assertDontSee('Prospect')
            ->assertDontSee('Media');
    }

    public function test_the_planning_opens_on_the_first_day_with_a_free_slot(): void
    {
        $this->seedSlots();
        foreach (['L1-1', 'L1-2', 'L1-3'] as $code) {
            $this->slot($code)->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Client '.$code]);
        }

        $html = $this->actingAs($this->exhibitor('ClimaTech')->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/data-day="2027-02-03"\s+aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/data-day="2027-02-02"\s+aria-pressed="false"/', $html);
    }

    public function test_send_button_is_disabled_when_every_free_slot_is_already_requested(): void
    {
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');

        $free = \App\Models\Slot::query()->where('status', SlotStatus::Available->value)->orderBy('id')->get();
        $keep = $free->shift();
        $free->each(fn ($slot) => $slot->update(['status' => SlotStatus::Reserved, 'exhibitor_name' => 'Client']));

        $exhibitor->slotRequests()->create([
            'type' => $keep->space->type->value,
            'title' => 'Demande',
            'summary' => 'Résumé',
            'speakers' => 'Intervenant',
            'first_choice_slot_id' => $keep->id,
            'status' => SlotRequestStatus::Pending,
        ]);

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.slots.index'))
            ->assertOk()
            ->assertSee('Vous avez déjà une demande en attente sur tous les créneaux encore libres.');
    }

    public function test_own_pdf_shows_the_real_status_of_each_slot(): void
    {
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');
        $this->slot('C2-1')->update(['status' => SlotStatus::Option, 'exhibitor_id' => $exhibitor->id]);
        $this->slot('L1-1')->update(['status' => SlotStatus::Paid, 'exhibitor_id' => $exhibitor->id]);

        $captured = null;
        View::composer('exports.slots-program', function ($view) use (&$captured): void {
            $captured = $view->getData();
        });

        $this->actingAs($exhibitor->user)->get(route('exhibitor.slots.export.pdf', 'fr'))->assertOk();

        $html = view('exports.slots-program', $captured)->render();
        $this->assertStringContainsString('Option', $html);
        $this->assertStringContainsString('Payé', $html);
        $this->assertStringContainsString('Mes créneaux', $html);
    }
}
