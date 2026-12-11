<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\CommercialInvitationMail;
use App\Models\CommercialInvitation;
use App\Models\User;
use App\Services\AccountInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_invitable_role_can_activate_once_without_automatic_login(): void
    {
        foreach ([UserRole::Commercial, UserRole::ResponsableConferences, UserRole::Exposant] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'password' => null,
                'email_verified_at' => null,
                'is_active' => true,
            ]);
            $issued = app(AccountInvitationService::class)->issueFor($user);
            Mail::fake();
            $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));

            $this->get(route('account-activation.show', $issued['token']))
                ->assertOk()
                ->assertSee($user->email);

            $this->post(route('account-activation.accept', $issued['token']), [
                'password' => 'NewSecurePassword123!',
                'password_confirmation' => 'NewSecurePassword123!',
            ])->assertRedirect(route('login'));

            $user->refresh();
            $this->assertTrue(password_verify('NewSecurePassword123!', $user->password));
            $this->assertNotNull($user->email_verified_at);
            $this->assertNotNull($issued['invitation']->fresh()->accepted_at);
            $this->assertGuest();
            $this->get(route('account-activation.show', $issued['token']))->assertOk();
        }
    }

    public function test_technical_manager_can_activate_from_admin_invitation(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::ResponsableTechnique,
            'password' => null,
            'email_verified_at' => null,
            'is_active' => true,
        ]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));

        $this->get(route('account-activation.show', $issued['token']))->assertOk()->assertSee('Responsable Technique');
        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(password_verify('NewSecurePassword123!', $user->fresh()->password));
        $this->assertNotNull($issued['invitation']->fresh()->accepted_at);
    }

    public function test_exhibitor_invitation_remains_valid_after_48_hours(): void
    {
        $user = User::factory()->create(['role' => UserRole::Exposant, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertNull($issued['invitation']->expires_at);
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        $this->travel(49)->hours();

        $this->get(route('account-activation.show', $issued['token']))
            ->assertOk()
            ->assertSee('reste valide jusqu');

        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($user->fresh()->password);
        $this->assertNotNull($issued['invitation']->fresh()->accepted_at);
        $this->get(route('account-activation.show', $issued['token']))->assertOk();
    }

    public function test_used_invitation_cannot_be_submitted_a_second_time(): void
    {
        $user = User::factory()->create(['role' => UserRole::Exposant, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));

        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));
        $passwordHash = $user->fresh()->password;

        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'AnotherSecurePassword123!',
            'password_confirmation' => 'AnotherSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $issued['token']))
            ->assertSessionHas('activation_state', 'used');

        $this->assertSame($passwordHash, $user->fresh()->password);
    }

    public function test_exhibitor_invitation_remains_valid_after_multiple_days(): void
    {
        $user = User::factory()->create(['role' => UserRole::Exposant, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        $this->travel(8)->days();

        $this->get(route('account-activation.show', $issued['token']))->assertOk();
        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($user->fresh()->password);
    }

    public function test_finance_invitation_remains_valid_after_multiple_days_and_activates_once(): void
    {
        $user = User::factory()->create(['role' => UserRole::Finance, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();

        $this->assertNull($issued['invitation']->expires_at);
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        Mail::assertSent(CommercialInvitationMail::class, function (CommercialInvitationMail $mail): bool {
            $this->assertSame(UserRole::Finance->value, $mail->role);
            $this->assertStringNotContainsString('48 heures', $mail->render());
            $text = view('emails.account-invitation-text', [
                'user' => $mail->user,
                'role' => $mail->role,
                'activationUrl' => $mail->activationUrl,
            ])->render();
            $this->assertStringNotContainsString('48 heures', $text);

            return true;
        });
        $issued['invitation']->update(['expires_at' => now()->subDays(9)]);
        $this->assertFalse($issued['invitation']->fresh()->isExpired());
        $this->travel(8)->days();

        $this->get(route('account-activation.show', $issued['token']))
            ->assertOk()
            ->assertSee('Finance')
            ->assertSee('reste valide jusqu');
        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'FinanceSecurePassword123!',
            'password_confirmation' => 'FinanceSecurePassword123!',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($user->fresh()->password);
        $this->assertNotNull($issued['invitation']->fresh()->accepted_at);
    }

    public function test_finance_resend_revokes_previous_link(): void
    {
        $user = User::factory()->create(['role' => UserRole::Finance, 'password' => null]);
        $service = app(AccountInvitationService::class);
        $first = $service->issueFor($user);
        Mail::fake();
        $this->assertTrue($service->deliver($first['invitation'], $first['token']));

        $this->travel(2)->minutes();
        $next = $service->prepareResend($user);
        $this->assertArrayHasKey('invitation', $next);
        $this->assertSame(CommercialInvitation::STATUS_REVOKED, $first['invitation']->fresh()->delivery_status);
        $this->assertTrue($service->deliver($next['invitation'], $next['token']));

        $this->post(route('account-activation.accept', $first['token']), [
            'password' => 'FinanceSecurePassword123!',
            'password_confirmation' => 'FinanceSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $first['token']))
            ->assertSessionHas('activation_state', 'revoked');
    }

    public function test_legacy_expired_exhibitor_invitation_remains_valid_but_revocation_is_final(): void
    {
        $user = User::factory()->create(['role' => UserRole::Exposant, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        $issued['invitation']->update(['expires_at' => now()->subDays(10)]);

        $this->get(route('account-activation.show', $issued['token']))->assertOk();
        $this->assertFalse($issued['invitation']->fresh()->isExpired());

        $issued['invitation']->update(['delivery_status' => CommercialInvitation::STATUS_REVOKED]);
        $this->get(route('account-activation.show', $issued['token']))->assertOk();
        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $issued['token']))
            ->assertSessionHas('activation_state', 'revoked');
        $this->assertNull($user->fresh()->password);
    }

    public function test_legacy_expired_exhibitor_invitation_can_still_be_activated(): void
    {
        $user = User::factory()->create(['role' => UserRole::Exposant, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        $issued['invitation']->update(['expires_at' => now()->subDays(30)]);

        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($user->fresh()->password);
        $this->assertNotNull($issued['invitation']->fresh()->accepted_at);
    }

    public function test_non_exhibitor_invitation_still_expires_and_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create(['role' => UserRole::Commercial, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        Mail::fake();
        $this->assertTrue(app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']));
        $this->travel(49)->hours();

        $this->get(route('account-activation.show', $issued['token']))->assertOk();
        $this->post(route('account-activation.accept', $issued['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $issued['token']))
            ->assertSessionHas('activation_state', 'expired');
        $this->assertNull($user->fresh()->password);

        $badToken = str_repeat('x', 64);
        $this->get(route('account-activation.show', $badToken))->assertSee('Lien invalide');
        $this->post(route('account-activation.accept', $badToken), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $badToken))
            ->assertSessionHas('activation_state', 'invalid');
    }

    public function test_exhibitor_invitation_email_does_not_mention_a_fixed_expiry(): void
    {
        Mail::fake();
        $user = User::factory()->create(['role' => UserRole::Exposant, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']);

        Mail::assertSent(CommercialInvitationMail::class, function (CommercialInvitationMail $mail): bool {
            $content = $mail->render();
            $this->assertStringContainsString('reste valide jusqu', $content);
            $this->assertStringNotContainsString('48 heures', $content);

            return true;
        });
    }

    public function test_other_invitation_email_keeps_its_48_hour_expiry_notice(): void
    {
        Mail::fake();
        $user = User::factory()->create(['role' => UserRole::Commercial, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']);

        Mail::assertSent(CommercialInvitationMail::class, function (CommercialInvitationMail $mail): bool {
            $this->assertStringContainsString('48 heures', $mail->render());

            return true;
        });
    }

    public function test_activation_does_not_allow_admin_role_and_admin_is_unique(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $service = app(AccountInvitationService::class);
        try {
            $service->issueFor($admin);
            $this->fail('Admin role must not be invitable.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        $this->artisan('app:create-admin', ['--no-interaction' => true])->assertFailed();
        $this->assertSame(1, User::where('role', UserRole::Admin)->count());
    }

    public function test_mail_contains_activation_link_and_never_a_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['role' => UserRole::Commercial, 'password' => null]);
        $issued = app(AccountInvitationService::class)->issueFor($user);
        app(AccountInvitationService::class)->deliver($issued['invitation'], $issued['token']);

        Mail::assertSent(CommercialInvitationMail::class, function (CommercialInvitationMail $mail) use ($issued, $user): bool {
            $this->assertStringContainsString($issued['token'], $mail->activationUrl);
            $this->assertStringContainsString($user->email, $mail->render());
            $this->assertStringNotContainsString('NewSecurePassword123!', $mail->render());
            return $mail->user->is($user);
        });
        $this->assertDatabaseMissing('commercial_invitations', ['token_hash' => $issued['token']]);
    }

    public function test_admin_and_commercial_create_invited_accounts_without_initial_passwords(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->post(route('admin.commerciaux.store'), [
            'name' => 'Nadia Commercial', 'email' => 'nadia@example.test', 'phone' => '0600000000',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.responsables-conferences.store'), [
            'name' => 'Yassine Responsable', 'email' => 'yassine@example.test',
        ])->assertRedirect();

        $commercial = User::factory()->create(['role' => UserRole::Commercial, 'password' => Hash::make('ExistingSecurePassword!')]);
        $this->actingAs($commercial)->post(route('commercial.exhibitors.store'), [
            'company_name' => 'Atlas Froid', 'contact_name' => 'Samira Atlas',
            'email' => 'samira@example.test', 'phone' => '0600000001',
            'stand_number' => 'A12', 'stand_type' => 'equipe', 'area_sqm' => 24, 'authorized_badges' => 4,
            'country_code' => 'MA',
        ])->assertRedirect();

        foreach (['nadia@example.test', 'yassine@example.test', 'samira@example.test'] as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertNull($user->password);
            $this->assertTrue($user->is_active);
            $this->assertDatabaseHas('commercial_invitations', [
                'user_id' => $user->id,
                'delivery_status' => CommercialInvitation::STATUS_SENT,
            ]);
        }
        Mail::assertSent(CommercialInvitationMail::class, 3);
    }

    public function test_resent_invitation_revokes_previous_link(): void
    {
        Mail::fake();
        $user = User::factory()->create(['role' => UserRole::Commercial, 'password' => null]);
        $service = app(AccountInvitationService::class);
        $first = $service->issueFor($user);
        $service->deliver($first['invitation'], $first['token']);

        $this->travel(2)->minutes();
        $next = $service->prepareResend($user);
        $this->assertArrayHasKey('invitation', $next);
        $this->assertSame(CommercialInvitation::STATUS_REVOKED, $first['invitation']->fresh()->delivery_status);
        $service->deliver($next['invitation'], $next['token']);

        $this->post(route('account-activation.accept', $first['token']), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('account-activation.show', $first['token']))
            ->assertSessionHas('activation_state', 'revoked');

        $this->get(route('account-activation.show', $next['token']))->assertOk();
    }
}
