<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\BadgeApiClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BadgeCheckInApiTest extends TestCase
{
    use RefreshDatabase;

    private function createClient(): string
    {
        $token = Str::random(64);

        BadgeApiClient::create([
            'name' => 'Badge Check-in Test',
            'token_hash' => hash('sha256', $token),
            'is_active' => true,
            'expires_at' => now()->addDay(),
        ]);

        return $token;
    }

    private function createBadge(
        string $status = 'active'
    ): Badge {
        $commercial = User::factory()->create([
            'role' => 'commercial',
        ]);

        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Atlas Froid',
            'contact_name' => 'Contact Atlas',
            'email' => 'contact@atlas.example.test',
            'phone' => '+212600000000',
            'stand_number' => 'A12',
            'authorized_badges' => 3,
        ]);

        return $exhibitor->badges()->create([
            'first_name' => 'Sara',
            'last_name' => 'Amrani',
            'function' => 'Technicienne',
            'email' => 'sara@example.test',
            'status' => $status,
        ]);
    }

    public function test_active_badge_can_check_in(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', [
                'qr_token' => $badge->qr_token,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'exhibitor')
            ->assertJsonPath('data.status', 'checked_in')
            ->assertJsonPath('data.company.name', 'Atlas Froid')
            ->assertJsonPath('data.company.stand_number', 'A12')
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.phone');

        $this->assertDatabaseHas('badge_check_ins', [
            'badge_id' => $badge->id,
        ]);
    }

    public function test_duplicate_check_in_is_prevented(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        $payload = ['qr_token' => $badge->qr_token];

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', $payload)
            ->assertOk()
            ->assertJsonPath('data.status', 'checked_in');

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', $payload)
            ->assertOk()
            ->assertJsonPath(
                'data.status',
                'already_checked_in'
            );

        $this->assertDatabaseCount('badge_check_ins', 1);
    }

    public function test_inactive_badge_is_rejected(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge('inactive');

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', [
                'qr_token' => $badge->qr_token,
            ])
            ->assertForbidden()
            ->assertJsonPath(
                'error.code',
                'badge_inactive'
            );

        $this->assertDatabaseCount('badge_check_ins', 0);
    }

    public function test_unknown_badge_is_rejected(): void
    {
        $token = $this->createClient();

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', [
                'qr_token' => (string) Str::uuid(),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('badge_check_ins', 0);
    }

    public function test_unauthorized_client_is_rejected(): void
    {
        $badge = $this->createBadge();

        $this->postJson('/api/v1/badges/check-in', [
            'qr_token' => $badge->qr_token,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('badge_check_ins', 0);
    }

    public function test_invalid_qr_token_is_rejected(): void
    {
        $token = $this->createClient();

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', [
                'qr_token' => '123456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('qr_token');

        $this->assertDatabaseCount('badge_check_ins', 0);
    }

    public function test_deleted_badge_is_rejected(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        $badge->delete();

        $this->withToken($token)
            ->postJson('/api/v1/badges/check-in', [
                'qr_token' => $badge->qr_token,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('badge_check_ins', 0);
    }
}
