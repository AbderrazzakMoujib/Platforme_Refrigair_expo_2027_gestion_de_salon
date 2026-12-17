<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\BadgeApiClient;
use App\Models\BadgeCheckIn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BadgeManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private function createClient(): string
    {
        $token = Str::random(64);

        BadgeApiClient::create([
            'name' => 'Badge Management Test',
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
            'email' => Str::uuid().'@example.test',
            'phone' => '+212600000000',
            'stand_number' => 'A12',
            'authorized_badges' => 5,
        ]);

        return $exhibitor->badges()->create([
            'first_name' => 'Sara',
            'last_name' => 'Amrani',
            'function' => 'Technicienne',
            'email' => Str::uuid().'@example.test',
            'status' => $status,
        ]);
    }

    public function test_badges_can_be_listed(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        $this->withToken($token)
            ->getJson('/api/v1/badges')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'exhibitor')
            ->assertJsonPath('data.0.reference', $badge->reference)
            ->assertJsonPath('data.0.full_name', 'Sara Amrani')
            ->assertJsonPath('data.0.company.name', 'Atlas Froid')
            ->assertJsonPath('data.0.company.stand_number', 'A12')
            ->assertJsonPath('data.0.checked_in', false)
            ->assertJsonMissingPath('data.0.email')
            ->assertJsonMissingPath('data.0.phone');
    }

    public function test_search_by_name_company_stand_and_reference(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        foreach ([
            'Sara',
            'Amrani',
            'Sara Amrani',
            'Atlas Froid',
            'A12',
            $badge->reference,
            $badge->qr_token,
        ] as $search) {

            $this->withToken($token)
                ->getJson('/api/v1/badges?'.http_build_query([
                    'search' => $search,
                ]))
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath(
                    'data.0.reference',
                    $badge->reference
                );
        }

        $this->withToken($token)
            ->getJson('/api/v1/badges?search=unknown')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_badges_can_be_paginated(): void
    {
        $token = $this->createClient();

        $this->createBadge();
        $this->createBadge();
        $this->createBadge();

        $this->withToken($token)
            ->getJson('/api/v1/badges?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $this->withToken($token)
            ->getJson('/api/v1/badges?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_badges_can_be_filtered_by_status(): void
    {
        $token = $this->createClient();

        $this->createBadge('active');
        $this->createBadge('inactive');

        $this->withToken($token)
            ->getJson('/api/v1/badges?status=active')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.active', true);

        $this->withToken($token)
            ->getJson('/api/v1/badges?status=inactive')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.active', false);
    }

    public function test_badges_can_be_filtered_by_presence(): void
    {
        $token = $this->createClient();

        $present = $this->createBadge();
        $absent = $this->createBadge();

        BadgeCheckIn::create([
            'badge_id' => $present->id,
            'checked_in_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/badges?presence=present')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath(
                'data.0.reference',
                $present->reference
            )
            ->assertJsonPath('data.0.checked_in', true);

        $this->withToken($token)
            ->getJson('/api/v1/badges?presence=absent')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath(
                'data.0.reference',
                $absent->reference
            );
    }

    public function test_statistics_are_correct(): void
    {
        $token = $this->createClient();

        $present = $this->createBadge();
        $this->createBadge();
        $this->createBadge('inactive');

        BadgeCheckIn::create([
            'badge_id' => $present->id,
            'checked_in_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/badges/statistics')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.active', 2)
            ->assertJsonPath('data.inactive', 1)
            ->assertJsonPath('data.present', 1)
            ->assertJsonPath('data.absent', 2)
            ->assertJsonPath('data.attendance_rate', 33.33);
    }

    public function test_empty_statistics_are_valid(): void
    {
        $token = $this->createClient();

        $this->withToken($token)
            ->getJson('/api/v1/badges/statistics')
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.present', 0)
            ->assertJsonPath('data.attendance_rate', 0);
    }

    public function test_active_badge_can_be_printed(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        $this->withToken($token)
            ->get('/api/v1/badges/'.$badge->reference.'/print')
            ->assertOk()
            ->assertSee('Sara Amrani')
            ->assertSee('Atlas Froid')
            ->assertSee($badge->reference)
            ->assertDontSee($token);

        // Printing must not automatically register attendance.
        $this->assertDatabaseCount('badge_check_ins', 0);
    }

    public function test_inactive_badge_cannot_be_printed(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge('inactive');

        $this->withToken($token)
            ->getJson('/api/v1/badges/'.$badge->reference.'/print')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'badge_inactive');
    }

    public function test_deleted_badges_are_excluded(): void
    {
        $token = $this->createClient();
        $badge = $this->createBadge();

        $badge->delete();

        $this->withToken($token)
            ->getJson('/api/v1/badges')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->withToken($token)
            ->getJson('/api/v1/badges/statistics')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        $this->withToken($token)
            ->getJson('/api/v1/badges/'.$badge->reference.'/print')
            ->assertNotFound();
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $token = $this->createClient();

        $this->withToken($token)
            ->getJson('/api/v1/badges?per_page=999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');

        $this->withToken($token)
            ->getJson('/api/v1/badges?status=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/badges')
            ->assertUnauthorized();

        $this->getJson('/api/v1/badges/statistics')
            ->assertUnauthorized();

        $this->getJson('/api/v1/badges/REF-000001/print')
            ->assertUnauthorized();
    }

    public function test_revoked_client_is_rejected(): void
    {
        $token = $this->createClient();

        BadgeApiClient::where(
            'token_hash',
            hash('sha256', $token)
        )->update([
            'is_active' => false,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/badges')
            ->assertUnauthorized();
    }
}
