<?php

namespace Tests\Feature;

use App\Models\Exhibitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExhibitorParkingBadgesTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $email, array $overrides = []): array
    {
        return [
            'company_name' => 'Parking Expo SARL',
            'contact_name' => 'Contact Parking',
            'email' => $email,
            'phone' => '+212600000000',
            'country_code' => 'MA',
            'stand_number' => 'P-12',
            'stand_type' => 'equipe',
            'area_sqm' => '24',
            'authorized_badges' => '5',
            'parking_badges_count' => '0',
            ...$overrides,
        ];
    }

    public function test_create_defaults_parking_badges_to_zero_and_persists_a_supplied_count(): void
    {
        Mail::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.create'))
            ->assertOk()
            ->assertSee('Nombre de macarons de parking')
            ->assertSee('id="parking_badges_count"', false)
            ->assertSee('value="0"', false)
            ->assertSee("distincte des badges d'accès au salon", false);

        $defaultEmail = 'parking-default-'.Str::random(8).'@example.test';
        $this->post(route('commercial.exhibitors.store'), $this->payload($defaultEmail, [
            'parking_badges_count' => null,
        ]))->assertSessionHasErrors('parking_badges_count');

        $defaultEmail = 'parking-default-'.Str::random(8).'@example.test';
        $payload = $this->payload($defaultEmail);
        unset($payload['parking_badges_count']);
        $this->post(route('commercial.exhibitors.store'), $payload)->assertRedirect();
        $this->assertDatabaseHas('exhibitors', [
            'email' => $defaultEmail,
            'parking_badges_count' => 0,
        ]);

        $customEmail = 'parking-custom-'.Str::random(8).'@example.test';
        $this->post(route('commercial.exhibitors.store'), $this->payload($customEmail, [
            'parking_badges_count' => '7',
        ]))->assertRedirect();
        $this->assertDatabaseHas('exhibitors', [
            'email' => $customEmail,
            'parking_badges_count' => 7,
            'authorized_badges' => 5,
        ]);
    }

    public function test_commercial_can_update_parking_badge_count_without_changing_other_exhibitor_options(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Parking update SARL',
            'contact_name' => 'Contact',
            'email' => 'parking-update-'.Str::random(8).'@example.test',
            'phone' => '+212600000000',
            'country_code' => 'MA',
            'stand_number' => 'P-13',
            'stand_type' => 'nu',
            'allow_equipment_access' => true,
            'area_sqm' => 24,
            'authorized_badges' => 5,
            'parking_badges_count' => 2,
            'is_sponsor' => true,
        ]);

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.edit', $exhibitor))
            ->assertOk()
            ->assertSee('id="parking_badges_count"', false)
            ->assertSee('value="2"', false);

        $this->put(route('commercial.exhibitors.update', $exhibitor), $this->payload($exhibitor->email, [
            'company_name' => $exhibitor->company_name,
            'stand_type' => 'nu',
            'allow_equipment_access' => '1',
            'is_sponsor' => '1',
            'parking_badges_count' => '8',
        ]))->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'parking_badges_count' => 8,
            'authorized_badges' => 5,
            'stand_type' => 'nu',
            'allow_equipment_access' => true,
            'is_sponsor' => true,
        ]);
    }

    public function test_parking_badge_count_must_be_an_integer_between_zero_and_existing_count_ceiling(): void
    {
        Mail::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);

        foreach ([-1, '1.5', 'not-a-number', 100001] as $invalidCount) {
            $email = 'parking-invalid-'.Str::random(8).'@example.test';
            $this->actingAs($commercial)
                ->post(route('commercial.exhibitors.store'), $this->payload($email, [
                    'parking_badges_count' => $invalidCount,
                ]))
                ->assertSessionHasErrors('parking_badges_count');
        }
    }

    public function test_parking_count_is_readable_in_commercial_admin_and_exhibitor_company_details(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Parking detail SARL',
            'contact_name' => 'Contact',
            'email' => 'parking-detail-'.Str::random(8).'@example.test',
            'phone' => '+212600000000',
            'country_code' => 'MA',
            'stand_number' => 'P-14',
            'stand_type' => 'equipe',
            'area_sqm' => 24,
            'authorized_badges' => 5,
            'parking_badges_count' => 6,
        ]);
        $account->exhibitorProfile()->save($exhibitor);

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.show', $exhibitor))
            ->assertOk()
            ->assertSee('Macarons de parking')
            ->assertSee('6');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.exposants.show', $exhibitor))
            ->assertOk()
            ->assertSee('Macarons de parking attribués')
            ->assertSee('6');

        $this->actingAs($account)
            ->get(route('exhibitor.company.index'))
            ->assertOk()
            ->assertSee('Macarons de parking attribués')
            ->assertSee("Distincts des badges d'accès au salon.", false)
            ->assertSee('6');
    }
}
