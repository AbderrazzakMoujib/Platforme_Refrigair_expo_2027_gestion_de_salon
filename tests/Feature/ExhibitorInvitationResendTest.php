<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\CommercialInvitationMail;
use App\Models\CommercialInvitation;
use App\Models\Exhibitor;
use App\Models\User;
use App\Services\AccountInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExhibitorInvitationResendTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_commercial_can_resend_expired_exhibitor_invitation_and_activate_with_new_link(): void
    {
        Mail::fake();
        [$commercial, $exhibitor, $user] = $this->exhibitorAccount();
        $old = app(AccountInvitationService::class)->issueFor($user);
        $this->assertTrue(app(AccountInvitationService::class)->deliver($old['invitation'], $old['token']));
        $this->travel(3)->days();

        $this->actingAs($commercial)
            ->post(route('commercial.exhibitors.invitation', $exhibitor))
            ->assertRedirect()
            ->assertSessionHas('status');

        $old['invitation']->refresh();
        $this->assertSame(CommercialInvitation::STATUS_REVOKED, $old['invitation']->delivery_status);
        $this->post(route('account-activation.accept', $old['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $old['token']))
            ->assertSessionHas('activation_state', 'revoked');
        Mail::assertSent(CommercialInvitationMail::class, 2);
        $newToken = null;
        Mail::assertSent(CommercialInvitationMail::class, function (CommercialInvitationMail $mail) use ($user): bool {
            return $mail->user->is($user);
        });
        Mail::assertSent(CommercialInvitationMail::class, function (CommercialInvitationMail $mail) use ($user, &$newToken): bool {
            if ($mail->user->is($user) && ! str_contains($mail->activationUrl, 'old-token')) {
                $token = basename((string) parse_url($mail->activationUrl, PHP_URL_PATH));
                if (hash('sha256', $token) !== CommercialInvitation::query()->where('user_id', $user->id)->where('delivery_status', CommercialInvitation::STATUS_SENT)->latest('id')->value('token_hash')) {
                    return false;
                }
                $newToken = $token;

                return true;
            }

            return false;
        });
        $this->assertNotNull($newToken);
        $this->get(route('account-activation.show', $newToken))->assertOk();
        $this->post(route('account-activation.accept', $newToken), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->password);
    }

    public function test_admin_and_technical_manager_can_resend_but_activated_accounts_are_rejected(): void
    {
        Mail::fake();
        [$commercial, $exhibitor, $user] = $this->exhibitorAccount();
        $this->assertSame('exposant', $user->getRawOriginal('role'));
        $this->assertTrue($exhibitor->fresh()->user->is($user));
        foreach ([UserRole::Admin, UserRole::ResponsableTechnique] as $role) {
            $admin = User::factory()->create(['role' => $role]);
            $this->actingAs($admin)
                ->post(route('admin.exposants.invitation', $exhibitor))
                ->assertRedirect()
                ->assertSessionHas('status');
            $this->travel(2)->minutes();
        }

        $this->assertSame(1, $user->invitations()->where('delivery_status', CommercialInvitation::STATUS_REVOKED)->count());
        $user->forceFill(['password' => bcrypt('already-active-password')])->save();
        $count = $user->invitations()->count();

        $this->actingAs(User::factory()->create(['role' => UserRole::ResponsableTechnique]))
            ->post(route('admin.exposants.invitation', $exhibitor))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSame($count, $user->invitations()->count());
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get(route('admin.exposants.show', $exhibitor))
            ->assertOk()
            ->assertDontSee('Renvoyer l’invitation');
    }

    public function test_only_the_assigned_commercial_can_resend_and_admin_pages_expose_action_for_unactivated_accounts(): void
    {
        Mail::fake();
        [$commercial, $exhibitor] = $this->exhibitorAccount();
        $other = User::factory()->create(['role' => UserRole::Commercial]);

        $issued = app(AccountInvitationService::class)->issueFor($exhibitor->user);
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        $sentAt = $issued['invitation']->fresh()->sent_at->format('d/m/Y H:i');

        $this->actingAs($other)
            ->post(route('commercial.exhibitors.invitation', $exhibitor))
            ->assertNotFound();

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.index'))
            ->assertOk()
            ->assertSee('Renvoyer l’invitation')
            ->assertSee($sentAt);

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.show', $exhibitor))
            ->assertOk()
            ->assertSee('Renvoyer l’invitation')
            ->assertSee($sentAt);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->get(route('admin.exposants.show', $exhibitor))
            ->assertOk()
            ->assertSee('Compte non activé')
            ->assertSee('Renvoyer l’invitation')
            ->assertSee($sentAt);
    }

    public function test_resend_delivery_failure_is_reported_and_leaves_a_failed_invitation_that_can_be_retried(): void
    {
        [$commercial, $exhibitor, $user] = $this->exhibitorAccount();
        Mail::shouldReceive('to')->once()->with($user->email)->andThrow(new \RuntimeException('transport failure'));

        $this->actingAs($commercial)
            ->post(route('commercial.exhibitors.invitation', $exhibitor))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSame(CommercialInvitation::STATUS_FAILED, $user->latestInvitation()->firstOrFail()->delivery_status);
        $this->travel(2)->minutes();
        $retry = app(AccountInvitationService::class)->prepareResend($user);
        $this->assertArrayHasKey('invitation', $retry);
        $this->assertSame(CommercialInvitation::STATUS_PENDING, $retry['invitation']->fresh()->delivery_status);
        $this->assertSame(1, $user->invitations()->where('delivery_status', CommercialInvitation::STATUS_REVOKED)->count());
    }

    private function exhibitorAccount(): array
    {
        $commercial = User::factory()->create(['role' => UserRole::Commercial]);
        $user = User::factory()->create([
            'role' => UserRole::Exposant,
            'password' => null,
            'email_verified_at' => null,
            'is_active' => true,
        ]);
        $exhibitor = new Exhibitor([
            'company_name' => 'Société Exemple',
            'contact_name' => 'Contact Exemple',
            'email' => $user->email,
            'authorized_badges' => 0,
        ]);
        $exhibitor->forceFill([
            'commercial_id' => $commercial->id,
            'user_id' => $user->id,
        ])->save();

        return [$commercial, $exhibitor, $user];
    }
}
