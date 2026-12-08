<?php

namespace Tests\Feature;

use App\Enums\SponsorshipStatus;
use App\Models\Exhibitor;
use App\Models\SponsorshipRequest;
use App\Models\User;
use App\Notifications\SponsorshipPlatformNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

class SponsorshipModuleTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function pendingRequest(Exhibitor $exhibitor, array $attributes = []): SponsorshipRequest
    {
        return $exhibitor->sponsorshipRequests()->create([
            'commercial_id' => $exhibitor->commercial_id,
            'company_name' => $exhibitor->company_name,
            'company_logo' => $exhibitor->logo,
            'contact_name' => $exhibitor->contact_name,
            'contact_email' => $exhibitor->email,
            'contact_phone' => $exhibitor->phone,
            'sponsorship_type' => 'unspecified',
            'budget_amount' => null,
            'budget_currency' => null,
            'message' => 'Nous souhaitons échanger sur les opportunités de visibilité.',
            'status' => SponsorshipStatus::Pending,
            ...$attributes,
        ]);
    }

    public function test_exhibitor_creates_owned_request_and_commercial_and_active_admins_are_notified(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $this->admin()->update(['is_active' => false]);
        $commercial = $this->commercial();
        $exhibitor = $this->exhibitor('Clima Expo', commercial: $commercial);

        $this->actingAs($exhibitor->user)
            ->post(route('exhibitor.sponsorship.store'), [
                'contact_name' => 'Nadia Contact',
                'contact_email' => 'nadia@example.test',
                'contact_phone' => '+212600001122',
                'sponsorship_type' => 'other',
                'type_detail' => 'Espace de démonstration',
                'budget_amount' => '25000.50',
                'budget_currency' => 'MAD',
                'message' => 'Nous souhaitons présenter une solution de climatisation efficace.',
                'exhibitor_id' => 999999,
                'company_name' => 'Entreprise usurpée',
            ])
            ->assertRedirect();

        $sponsorshipRequest = SponsorshipRequest::query()->firstOrFail();
        $this->assertSame($exhibitor->id, $sponsorshipRequest->exhibitor_id);
        $this->assertSame($commercial->id, $sponsorshipRequest->commercial_id);
        $this->assertSame('Clima Expo', $sponsorshipRequest->company_name);
        $this->assertSame('Nadia Contact', $sponsorshipRequest->contact_name);
        $this->assertSame('25000.50', $sponsorshipRequest->budget_amount);
        $this->assertSame(SponsorshipStatus::Pending, $sponsorshipRequest->status);
        $this->assertDatabaseHas('sponsorship_request_activities', [
            'sponsorship_request_id' => $sponsorshipRequest->id,
            'activity_type' => 'submitted',
            'to_status' => 'pending',
            'user_id' => $exhibitor->user->id,
        ]);

        Notification::assertSentTo($commercial, SponsorshipPlatformNotification::class, fn ($notification, $channels) =>
            $notification->eventType === 'sponsorship_request'
            && $notification->sponsorshipRequestId === $sponsorshipRequest->id
            && $channels === ['database']
        );
        Notification::assertSentTo($admin, SponsorshipPlatformNotification::class, fn ($notification) =>
            $notification->eventType === 'sponsorship_request'
            && $notification->sponsorshipRequestId === $sponsorshipRequest->id
        );

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.sponsorship.show', $sponsorshipRequest))
            ->assertOk()
            ->assertSee('En attente')
            ->assertSee('Nadia Contact');
    }

    public function test_second_pending_submission_is_blocked_without_duplicate_request_or_notification(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $commercial = $this->commercial();
        $exhibitor = $this->exhibitor('Atlas HVAC', commercial: $commercial);
        $payload = [
            'contact_name' => 'Contact Atlas',
            'contact_email' => 'atlas@example.test',
            'sponsorship_type' => 'unspecified',
            'message' => 'Nous sommes intéressés par les possibilités de sponsoring.',
        ];

        $this->actingAs($exhibitor->user)
            ->post(route('exhibitor.sponsorship.store'), $payload)
            ->assertRedirect();
        $this->post(route('exhibitor.sponsorship.store'), $payload)
            ->assertSessionHasErrors('sponsorship');

        $this->assertDatabaseCount('sponsorship_requests', 1);
        Notification::assertSentToTimes($commercial, SponsorshipPlatformNotification::class, 1);
        Notification::assertSentToTimes($admin, SponsorshipPlatformNotification::class, 1);
    }

    public function test_only_current_commercial_can_follow_up_and_admin_can_supervise_read_only(): void
    {
        Notification::fake();
        $owner = $this->commercial();
        $otherCommercial = $this->commercial();
        $exhibitor = $this->exhibitor('Ventilation Maroc', commercial: $owner);
        $sponsorshipRequest = $this->pendingRequest($exhibitor);

        $this->actingAs($otherCommercial)
            ->get(route('commercial.sponsorship.index'))
            ->assertOk()
            ->assertDontSee('Ventilation Maroc');
        $this->get(route('commercial.sponsorship.show', $sponsorshipRequest))->assertForbidden();
        $this->patch(route('commercial.sponsorship.status', $sponsorshipRequest), [
            'status' => 'contacted',
        ])->assertForbidden();

        $this->actingAs($owner)
            ->get(route('commercial.sponsorship.show', $sponsorshipRequest))
            ->assertOk()
            ->assertSee('Ventilation Maroc')
            ->assertSee('mailto:'.$sponsorshipRequest->contact_email);

        $this->patch(route('commercial.sponsorship.status', $sponsorshipRequest), [
            'status' => 'in_progress',
        ])->assertRedirect();
        $this->patch(route('commercial.sponsorship.status', $sponsorshipRequest), [
            'status' => 'in_progress',
        ])->assertRedirect();
        $this->post(route('commercial.sponsorship.notes', $sponsorshipRequest), [
            'body' => 'Appel réalisé, présentation envoyée par e-mail.',
        ])->assertRedirect();

        $this->assertSame(SponsorshipStatus::InProgress, $sponsorshipRequest->fresh()->status);
        $this->assertSame($owner->id, $sponsorshipRequest->fresh()->status_updated_by);
        $this->assertDatabaseHas('sponsorship_request_activities', [
            'sponsorship_request_id' => $sponsorshipRequest->id,
            'activity_type' => 'status',
            'from_status' => 'pending',
            'to_status' => 'in_progress',
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('sponsorship_request_activities', [
            'sponsorship_request_id' => $sponsorshipRequest->id,
            'activity_type' => 'note',
            'body' => 'Appel réalisé, présentation envoyée par e-mail.',
            'user_id' => $owner->id,
        ]);
        Notification::assertSentTo($exhibitor->user, SponsorshipPlatformNotification::class, fn ($notification) =>
            $notification->eventType === 'sponsorship_status_updated'
            && $notification->sponsorshipRequestId === $sponsorshipRequest->id
        );
        Notification::assertSentToTimes($exhibitor->user, SponsorshipPlatformNotification::class, 1);

        $admin = $this->admin();
        $this->actingAs($admin)
            ->get(route('admin.sponsorship.index'))
            ->assertOk()
            ->assertSee('Ventilation Maroc')
            ->assertSee($owner->name);
        $this->get(route('admin.sponsorship.show', $sponsorshipRequest))
            ->assertOk()
            ->assertSee('Appel réalisé, présentation envoyée par e-mail.');
        $this->patch('/admin/demandes-sponsoring/'.$sponsorshipRequest->id, ['status' => 'accepted'])
            ->assertMethodNotAllowed();

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.sponsorship.show', $sponsorshipRequest))
            ->assertOk()
            ->assertDontSee('Appel réalisé, présentation envoyée par e-mail.')
            ->assertSee('En cours de traitement');
    }

    public function test_sponsorship_notification_opens_only_for_its_authorized_owner(): void
    {
        $commercial = $this->commercial();
        $otherCommercial = $this->commercial();
        $exhibitor = $this->exhibitor('Entreprise Sponsor', commercial: $commercial);
        $otherExhibitor = $this->exhibitor('Autre Sponsor', commercial: $otherCommercial);
        $sponsorshipRequest = $this->pendingRequest($exhibitor);
        $foreignRequest = $this->pendingRequest($otherExhibitor);

        $notice = $commercial->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SponsorshipPlatformNotification::class,
            'data' => ['type' => 'sponsorship_request', 'sponsorship_request_id' => $sponsorshipRequest->id],
        ]);
        $this->actingAs($commercial)
            ->post(route('commercial.notifications.open', $notice->id))
            ->assertRedirect(route('commercial.sponsorship.show', $sponsorshipRequest));

        $foreignNotice = $commercial->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SponsorshipPlatformNotification::class,
            'data' => ['type' => 'sponsorship_request', 'sponsorship_request_id' => $foreignRequest->id],
        ]);
        $this->post(route('commercial.notifications.open', $foreignNotice->id))
            ->assertRedirect(route('commercial.notifications.index'));

        $ownerNotice = $exhibitor->user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SponsorshipPlatformNotification::class,
            'data' => ['type' => 'sponsorship_status_updated', 'sponsorship_request_id' => $sponsorshipRequest->id],
        ]);
        $this->actingAs($exhibitor->user)
            ->post(route('exhibitor.notifications.open', $ownerNotice->id))
            ->assertRedirect(route('exhibitor.sponsorship.show', $sponsorshipRequest));

        $admin = $this->admin();
        $adminNotice = $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SponsorshipPlatformNotification::class,
            'data' => ['type' => 'sponsorship_request', 'sponsorship_request_id' => $foreignRequest->id],
        ]);
        $this->actingAs($admin)
            ->post(route('admin.notifications.open', $adminNotice->id))
            ->assertRedirect(route('admin.sponsorship.show', $foreignRequest));
    }

    public function test_only_current_commercial_can_change_sponsor_confirmation(): void
    {
        $owner = $this->commercial();
        $otherCommercial = $this->commercial();
        $exhibitor = $this->exhibitor('Sponsor Status HVAC', commercial: $owner);

        $this->actingAs($owner)
            ->patch(route('commercial.exhibitors.sponsorship.update', $exhibitor), [
                'is_sponsor' => '1',
            ])
            ->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'is_sponsor' => 1,
        ]);

        $this->actingAs($otherCommercial)
            ->patch(route('commercial.exhibitors.sponsorship.update', $exhibitor), [
                'is_sponsor' => '0',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'is_sponsor' => 1,
        ]);
    }

    public function test_commercial_edit_form_shows_current_sponsor_state_in_the_requested_position(): void
    {
        $commercial = $this->commercial();
        $exhibitor = $this->exhibitor('Form Sponsor Status', commercial: $commercial);

        $response = $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.edit', $exhibitor))
            ->assertOk()
            ->assertSee('Statut Sponsoring')
            ->assertSee('Cet exposant est déjà sponsor du salon')
            ->assertSee('L’exposant peut voir la bannière et envoyer une demande.');

        $html = $response->getContent();
        $sponsorshipPosition = strpos($html, 'Statut Sponsoring');
        $standPosition = strpos($html, 'Informations du stand');
        $this->assertNotFalse($sponsorshipPosition);
        $this->assertNotFalse($standPosition);
        $this->assertLessThan($standPosition, $sponsorshipPosition);

        $exhibitor->forceFill(['is_sponsor' => true])->save();

        $this->get(route('commercial.exhibitors.edit', $exhibitor))
            ->assertOk()
            ->assertSee('id="is_sponsor" type="checkbox" name="is_sponsor" value="1" checked', false)
            ->assertSee('La bannière et le formulaire Sponsoring seront masqués pour cet exposant.');
    }

    public function test_existing_commercial_save_button_saves_both_true_and_false_checkbox_values(): void
    {
        $commercial = $this->commercial();
        $exhibitor = $this->exhibitor('Update Sponsor Flag', commercial: $commercial);
        $payload = [
            'company_name' => $exhibitor->company_name,
            'contact_name' => $exhibitor->contact_name,
            'email' => $exhibitor->email,
            'phone' => $exhibitor->phone,
            'country_code' => 'FR',
            'stand_number' => $exhibitor->stand_number,
            'stand_type' => 'equipe',
            'area_sqm' => '12',
            'authorized_badges' => '2',
        ];

        $this->actingAs($commercial)
            ->put(route('commercial.exhibitors.update', $exhibitor), [
                ...$payload,
                'is_sponsor' => '1',
            ])
            ->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $this->assertDatabaseHas('exhibitors', ['id' => $exhibitor->id, 'is_sponsor' => 1]);

        $this->put(route('commercial.exhibitors.update', $exhibitor), [
            ...$payload,
            'is_sponsor' => '0',
        ])->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $this->assertDatabaseHas('exhibitors', ['id' => $exhibitor->id, 'is_sponsor' => 0]);
    }

    public function test_admin_can_only_read_sponsor_status_and_exhibitor_cannot_change_it(): void
    {
        $commercial = $this->commercial();
        $exhibitor = $this->exhibitor('Read Only Sponsor', commercial: $commercial);
        $exhibitor->forceFill(['is_sponsor' => true])->save();

        $this->actingAs($this->admin())
            ->get(route('admin.exposants.show', $exhibitor))
            ->assertOk()
            ->assertSee('Statut Sponsor du salon')
            ->assertSee('Sponsor confirmé')
            ->assertDontSee('name="is_sponsor"', false);

        $this->patch(route('commercial.exhibitors.sponsorship.update', $exhibitor), [
            'is_sponsor' => '0',
        ])->assertForbidden();

        $this->actingAs($exhibitor->user)
            ->patch(route('commercial.exhibitors.sponsorship.update', $exhibitor), [
                'is_sponsor' => '0',
            ])->assertForbidden();

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'is_sponsor' => 1,
        ]);
    }

    public function test_confirmed_sponsor_sees_history_but_cannot_submit_even_by_direct_post(): void
    {
        $commercial = $this->commercial();
        $exhibitor = $this->exhibitor('Already Sponsor', commercial: $commercial);
        $exhibitor->forceFill(['is_sponsor' => true])->save();
        $historicalRequest = $this->pendingRequest($exhibitor);
        $banner = asset('assets/images/Banner Refrigaire Sponsoring.jpeg');

        $this->actingAs($exhibitor->user)
            ->get(route('exposant.index'))
            ->assertOk()
            ->assertDontSee($banner, false);

        $this->get(route('exhibitor.sponsorship.index'))
            ->assertOk()
            ->assertSee('Votre entreprise est déjà sponsor de REFRIGAIR EXPO 2027.')
            ->assertDontSee('name="contact_name"', false)
            ->assertSee('SP-'.str_pad((string) $historicalRequest->id, 5, '0', STR_PAD_LEFT));

        $this->post(route('exhibitor.sponsorship.store'), [
            'contact_name' => 'Contact Already Sponsor',
            'contact_email' => 'already-sponsor@example.test',
            'sponsorship_type' => 'unspecified',
            'message' => 'Nous souhaitons déposer une demande de sponsoring.',
        ])->assertSessionHasErrors('sponsorship');

        $this->assertDatabaseCount('sponsorship_requests', 1);

        $exhibitor->forceFill(['is_sponsor' => false])->save();

        $this->get(route('exhibitor.sponsorship.index'))
            ->assertOk()
            ->assertSee('name="contact_name"', false);
        $this->get(route('exposant.index'))
            ->assertOk()
            ->assertSee($banner, false);
    }

    public function test_shared_sponsorship_banner_appears_in_dashboard_and_exhibitor_pages(): void
    {
        $exhibitor = $this->exhibitor('Salon HVAC');
        $banner = asset('assets/images/Banner Refrigaire Sponsoring.jpeg');

        $this->actingAs($exhibitor->user)
            ->get(route('exposant.index'))
            ->assertOk()
            ->assertSee($banner, false)
            ->assertSee('aria-label="Ouvrir le formulaire de sponsoring"', false)
            ->assertSee('href="'.route('exhibitor.sponsorship.index').'"', false);

        $this->get(route('exhibitor.profile'))
            ->assertOk()
            ->assertSee($banner, false)
            ->assertSee(route('exhibitor.sponsorship.index'), false);

        $this->get(route('exhibitor.sponsorship.index'))
            ->assertOk()
            ->assertSee($banner, false)
            ->assertSee('aria-label="Ouvrir le formulaire de sponsoring"', false)
            ->assertSee('href="'.route('exhibitor.sponsorship.index').'"', false);
    }
}
