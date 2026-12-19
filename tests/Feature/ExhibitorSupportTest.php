<?php

namespace Tests\Feature;

use App\Models\Exhibitor;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExhibitorSupportTest extends TestCase
{
    use RefreshDatabase;

    private function exhibitorFor(User $commercial, User $account, string $company): Exhibitor
    {
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => $company,
            'contact_name' => 'Contact Test',
            'email' => strtolower(str_replace(' ', '-', $company)).'@example.test',
            'phone' => '0600000000',
            'stand_number' => 'A01',
            'area_sqm' => 12,
            'authorized_badges' => 2,
        ]);

        $account->exhibitorProfile()->save($exhibitor);

        return $exhibitor;
    }

    private function ticket(Exhibitor $exhibitor, User $commercial, string $subject): SupportTicket
    {
        return SupportTicket::query()->create([
            'exhibitor_id' => $exhibitor->id,
            'commercial_id' => $commercial->id,
            'subject' => $subject,
            'category' => 'account',
            'status' => 'pending',
        ]);
    }

    public function test_exhibitor_assistance_lists_only_its_tickets_and_shows_its_commercial(): void
    {
        $commercial = User::factory()->create([
            'role' => 'commercial',
            'name' => 'Commercial Référent',
            'phone' => '+212600000000',
        ]);
        $otherCommercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $otherAccount = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $this->exhibitorFor($commercial, $account, 'Expo du Client');
        $otherExhibitor = $this->exhibitorFor($otherCommercial, $otherAccount, 'Expo Confidentielle');

        $ownTicket = $this->ticket($exhibitor, $commercial, 'Mon badge est bloqué');
        $ownTicket->messages()->create([
            'user_id' => $account->id,
            'message' => 'Merci de vérifier mon badge.',
        ]);
        $this->ticket($otherExhibitor, $otherCommercial, 'Demande privée concurrente');

        $this->actingAs($account)
            ->get(route('exhibitor.support.index'))
            ->assertOk()
            ->assertSee('Envoyer ma demande')
            ->assertSee('Mon commercial référent')
            ->assertSee('Commercial Référent')
            ->assertSee('Mon badge est bloqué')
            ->assertSee('1 message(s)')
            ->assertDontSee('Demande privée concurrente')
            ->assertDontSee('Expo Confidentielle');
    }

    public function test_guest_is_redirected_and_other_roles_cannot_open_exhibitor_assistance(): void
    {
        $this->get(route('exhibitor.support.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'commercial']))
            ->get(route('exhibitor.support.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'responsable_conferences']))
            ->get(route('exhibitor.support.index'))
            ->assertForbidden();
    }

    public function test_exhibitor_can_create_a_ticket_and_open_its_conversation(): void
    {
        Notification::fake();

        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $this->exhibitorFor($commercial, $account, 'Expo Création');

        $response = $this->actingAs($account)
            ->post(route('exhibitor.support.store'), [
                'subject' => 'Question sur mon stand',
                'category' => 'stand',
                'message' => 'Pouvez-vous confirmer la configuration de mon stand ?',
            ]);

        $ticket = SupportTicket::query()->firstOrFail();
        $response->assertRedirect(route('exhibitor.support.show', $ticket));

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'exhibitor_id' => $exhibitor->id,
            'commercial_id' => $commercial->id,
            'subject' => 'Question sur mon stand',
        ]);
        $this->assertDatabaseHas('support_messages', [
            'support_ticket_id' => $ticket->id,
            'user_id' => $account->id,
            'message' => 'Pouvez-vous confirmer la configuration de mon stand ?',
        ]);

        $this->get(route('exhibitor.support.show', $ticket))
            ->assertOk()
            ->assertSee('Question sur mon stand')
            ->assertSee('Pouvez-vous confirmer la configuration de mon stand ?');
    }

    public function test_exhibitor_can_submit_a_parking_badges_ticket_and_commercial_and_admin_see_its_category(): void
    {
        Notification::fake();

        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $this->exhibitorFor($commercial, $account, 'Expo Parking Support');

        $this->actingAs($account)
            ->get(route('exhibitor.support.index'))
            ->assertOk()
            ->assertSee('Macarons de parking');

        $this->post(route('exhibitor.support.store'), [
            'subject' => 'Demande de macarons de parking',
            'category' => 'parking_badges',
            'message' => 'Merci de vérifier le nombre de macarons attribués.',
        ])->assertRedirect();

        $ticket = SupportTicket::query()->firstOrFail();

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'exhibitor_id' => $exhibitor->id,
            'commercial_id' => $commercial->id,
            'category' => 'parking_badges',
        ]);

        Notification::assertSentTo(
            $commercial,
            SupportTicketNotification::class,
            fn (SupportTicketNotification $notification): bool =>
                $notification->event === 'created'
                && $notification->ticket->id === $ticket->id
                && $notification->ticket->category === 'parking_badges'
        );

        $this->get(route('exhibitor.support.show', $ticket))
            ->assertOk()
            ->assertSee('Macarons de parking');

        $this->actingAs($commercial)
            ->get(route('commercial.support.index'))
            ->assertOk()
            ->assertSee('Macarons de parking');

        $this->get(route('commercial.support.show', $ticket))
            ->assertOk()
            ->assertSee('Macarons de parking')
            ->assertSee('support-parking-badges-count', false);

        $this->patch(route('commercial.support.parking-badges', $ticket), [
            'parking_badges_count' => 4,
        ])->assertRedirect();

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'parking_badges_count' => 4,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.support.index'))
            ->assertOk()
            ->assertSee('Macarons de parking');

        $this->get(route('admin.support.show', $ticket))
            ->assertOk()
            ->assertSee('Catégorie :')
            ->assertSee('Macarons de parking');
    }

    public function test_existing_assistance_categories_are_still_accepted(): void
    {
        Notification::fake();

        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $this->exhibitorFor($commercial, $account, 'Expo Existing Categories');

        foreach (['badges', 'stand', 'equipment', 'account', 'other'] as $category) {
            $this->actingAs($account)
                ->post(route('exhibitor.support.store'), [
                    'subject' => 'Question '.$category,
                    'category' => $category,
                    'other_subject' => $category === 'other' ? 'Autre précision' : null,
                    'message' => 'Demande de support pour '.$category,
                ])
                ->assertRedirect();
        }

        $this->assertDatabaseCount('support_tickets', 5);
    }

    public function test_other_category_displays_its_conditional_field_and_requires_a_value(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $this->exhibitorFor($commercial, $account, 'Expo Other Field');

        $this->actingAs($account)
            ->get(route('exhibitor.support.index'))
            ->assertOk()
            ->assertSee('id="other-subject-field"', false)
            ->assertSee('class="hidden"', false)
            ->assertSee('Précisez votre demande')
            ->assertSee('Indiquez le sujet de votre demande…');

        $this->from(route('exhibitor.support.index'))
            ->post(route('exhibitor.support.store'), [
                'subject' => 'Autre demande',
                'category' => 'other',
                'message' => 'Description détaillée indépendante de la précision.',
            ])
            ->assertSessionHasErrors('other_subject');

        $this->assertDatabaseCount('support_tickets', 0);

        $tooLong = str_repeat('x', 151);
        $this->from(route('exhibitor.support.index'))
            ->post(route('exhibitor.support.store'), [
                'subject' => 'Autre demande',
                'category' => 'other',
                'other_subject' => $tooLong,
                'message' => 'Description de la demande.',
            ])
            ->assertSessionHasErrors('other_subject');

        $this->get(route('exhibitor.support.index'))
            ->assertOk()
            ->assertSee('value="'.$tooLong.'"', false);
    }

    public function test_other_subject_is_saved_and_displayed_but_ignored_for_other_categories(): void
    {
        Notification::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $this->exhibitorFor($commercial, $account, 'Expo Other Saved');

        $this->actingAs($account)
            ->post(route('exhibitor.support.store'), [
                'subject' => 'Demande particulière',
                'category' => 'other',
                'other_subject' => 'Besoin de précisions sur mon dossier',
                'message' => 'Voici la description complète de ma demande.',
            ])
            ->assertRedirect();

        $otherTicket = SupportTicket::query()->firstOrFail();
        $this->assertDatabaseHas('support_tickets', [
            'id' => $otherTicket->id,
            'category' => 'other',
            'other_subject' => 'Besoin de précisions sur mon dossier',
            'subject' => 'Demande particulière',
        ]);

        $this->get(route('exhibitor.support.index'))
            ->assertOk()
            ->assertSee('Précision : Besoin de précisions sur mon dossier');
        $this->get(route('exhibitor.support.show', $otherTicket))
            ->assertOk()
            ->assertSee('Besoin de précisions sur mon dossier')
            ->assertSee('Voici la description complète de ma demande.');

        $this->actingAs($commercial)
            ->get(route('commercial.support.index'))
            ->assertOk()
            ->assertSee('Précision : Besoin de précisions sur mon dossier');
        $this->get(route('commercial.support.show', $otherTicket))
            ->assertOk()
            ->assertSee('Besoin de précisions sur mon dossier');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.support.index'))
            ->assertOk()
            ->assertSee('Précision : Besoin de précisions sur mon dossier');
        $this->get(route('admin.support.show', $otherTicket))
            ->assertOk()
            ->assertSee('Besoin de précisions sur mon dossier');

        $this->actingAs($account)
            ->post(route('exhibitor.support.store'), [
                'subject' => 'Question sur mon stand',
                'category' => 'stand',
                'other_subject' => str_repeat('stale-', 30),
                'message' => 'Demande liée à mon stand.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('support_tickets', [
            'exhibitor_id' => $exhibitor->id,
            'category' => 'stand',
            'other_subject' => null,
        ]);
    }

    public function test_another_exhibitor_cannot_view_a_ticket_or_its_other_subject(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $owner = User::factory()->create(['role' => 'exposant']);
        $otherAccount = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $this->exhibitorFor($commercial, $owner, 'Expo Private Other');
        $ticket = $this->ticket($exhibitor, $commercial, 'Private request');
        $ticket->update([
            'category' => 'other',
            'other_subject' => 'Information privée',
        ]);

        $this->actingAs($otherAccount)
            ->get(route('exhibitor.support.show', $ticket))
            ->assertNotFound();
    }
}
