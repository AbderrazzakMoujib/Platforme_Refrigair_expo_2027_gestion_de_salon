<?php

namespace Tests\Feature;

use App\Models\Exhibitor;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommercialSupportParkingBadgesTest extends TestCase
{
    use RefreshDatabase;

    private function ticketFor(User $commercial, int $parkingCount = 3): SupportTicket
    {
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Parking Support SARL',
            'contact_name' => 'Contact Support',
            'email' => 'parking-support-'.Str::random(8).'@example.test',
            'phone' => '+212600000000',
            'country_code' => 'MA',
            'stand_number' => 'PS-01',
            'stand_type' => 'equipe',
            'area_sqm' => 12,
            'authorized_badges' => 5,
            'parking_badges_count' => $parkingCount,
        ]);

        return SupportTicket::query()->create([
            'exhibitor_id' => $exhibitor->id,
            'commercial_id' => $commercial->id,
            'subject' => 'Question exposant',
            'category' => 'account',
            'status' => 'pending',
        ]);
    }

    public function test_commercial_assistance_displays_and_updates_its_exhibitors_parking_count(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $ticket = $this->ticketFor($commercial);
        $exhibitor = Exhibitor::query()->findOrFail($ticket->exhibitor_id);

        $this->actingAs($commercial)
            ->get(route('commercial.support.show', $ticket))
            ->assertOk()
            ->assertSee('Macarons de parking')
            ->assertSee('Nombre actuellement attribué')
            ->assertSee('value="3"', false)
            ->assertSee('distincte des badges d’accès au salon');

        $this->patch(route('commercial.support.parking-badges', $ticket), [
            'parking_badges_count' => '8',
        ])->assertRedirect();

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'parking_badges_count' => 8,
            'authorized_badges' => 5,
        ]);
    }

    public function test_commercial_cannot_change_parking_count_for_another_commercials_exhibitor(): void
    {
        $owner = User::factory()->create(['role' => 'commercial']);
        $otherCommercial = User::factory()->create(['role' => 'commercial']);
        $ticket = $this->ticketFor($owner, 4);

        $this->actingAs($otherCommercial)
            ->patch(route('commercial.support.parking-badges', $ticket), [
                'parking_badges_count' => 99,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('exhibitors', [
            'id' => $ticket->exhibitor_id,
            'parking_badges_count' => 4,
        ]);
    }

    public function test_parking_count_requires_an_integer_of_zero_or_more(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $ticket = $this->ticketFor($commercial, 2);

        foreach ([-1, '1.5', 'not-a-number', 100001] as $invalidCount) {
            $this->actingAs($commercial)
                ->patch(route('commercial.support.parking-badges', $ticket), [
                    'parking_badges_count' => $invalidCount,
                ])
                ->assertSessionHasErrors('parking_badges_count');
        }

        $this->patch(route('commercial.support.parking-badges', $ticket), [
            'parking_badges_count' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('exhibitors', [
            'id' => $ticket->exhibitor_id,
            'parking_badges_count' => 0,
        ]);
    }

    public function test_admin_and_technical_manager_cannot_use_the_commercial_assistance_update_route(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $ticket = $this->ticketFor($commercial);

        foreach (['admin', 'responsable_technique'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->patch(route('commercial.support.parking-badges', $ticket), [
                    'parking_badges_count' => 12,
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseHas('exhibitors', [
            'id' => $ticket->exhibitor_id,
            'parking_badges_count' => 3,
        ]);
    }
}
