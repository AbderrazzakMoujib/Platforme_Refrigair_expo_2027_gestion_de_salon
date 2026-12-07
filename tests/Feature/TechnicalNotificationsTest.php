<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnicalNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_technical_user_receives_admin_notifications_and_live_dropdown_uses_personal_routes(): void
    {
        $technical = User::factory()->create([
            'role' => UserRole::ResponsableTechnique,
            'is_active' => true,
        ]);
        $inactiveTechnical = User::factory()->create([
            'role' => UserRole::ResponsableTechnique,
            'is_active' => false,
        ]);
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        $commercial = User::factory()->create([
            'role' => UserRole::Commercial,
            'is_active' => true,
        ]);

        $exhibitors = collect(range(1, 3))->map(fn (int $index) => $commercial->exhibitors()->create([
            'company_name' => "Company {$index}",
            'contact_name' => "Contact {$index}",
            'email' => "contact{$index}@example.test",
        ]));

        $this->assertSame(3, $technical->notifications()->count());
        $this->assertSame(0, $inactiveTechnical->notifications()->count());
        $this->assertSame(3, $admin->notifications()->count());

        $this->actingAs($technical)
            ->get(route('responsable-technique.equipment'))
            ->assertOk()
            ->assertSee('data-live-notifications', false)
            ->assertSee(route('notifications.live'), false)
            ->assertSee(route('responsable-technique.notifications.index'), false)
            ->assertSee(route('responsable-technique.notifications.open', ['notification' => '__NOTIFICATION_ID__']), false)
            ->assertSee('new URL(item.open_url', false);

        $latest = $technical->notifications()->latest()->firstOrFail();
        $this->get(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 3)
            ->assertJsonPath('index_url', route('responsable-technique.notifications.index'))
            ->assertJsonPath('notifications.0.open_url', route('responsable-technique.notifications.open', $latest->id));

        $this->get(route('responsable-technique.notifications.index'))
            ->assertOk()
            ->assertSee('3')
            ->assertSee(route('responsable-technique.notifications.read-all'), false);

        $openNotification = $technical->notifications()->where('data->exhibitor_id', $exhibitors[0]->id)->firstOrFail();
        $this->post(route('responsable-technique.notifications.open', $openNotification->id))
            ->assertRedirect(route('admin.exposants.show', $exhibitors[0]->id));
        $this->assertNotNull($openNotification->fresh()->read_at);

        $readNotification = $technical->notifications()->where('data->exhibitor_id', $exhibitors[1]->id)->firstOrFail();
        $this->from(route('responsable-technique.notifications.index'))
            ->patch(route('responsable-technique.notifications.read', $readNotification->id))
            ->assertRedirect(route('responsable-technique.notifications.index'));
        $this->assertNotNull($readNotification->fresh()->read_at);

        $this->from(route('responsable-technique.notifications.index'))
            ->post(route('responsable-technique.notifications.read-all'))
            ->assertRedirect(route('responsable-technique.notifications.index'));
        $this->assertSame(0, $technical->unreadNotifications()->count());
        $this->get(route('notifications.live'))->assertJsonPath('unread_count', 0);
    }

    public function test_notifications_remain_private_and_other_roles_cannot_use_technical_notification_routes(): void
    {
        $technical = User::factory()->create(['role' => UserRole::ResponsableTechnique]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $commercial = User::factory()->create(['role' => UserRole::Commercial]);
        $adminNotification = $admin->notifications()->create([
            'id' => (string) str()->uuid(),
            'type' => 'test',
            'data' => ['type' => 'general', 'title' => 'Admin privé'],
        ]);

        $this->actingAs($technical)
            ->get(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonMissing(['id' => $adminNotification->id]);
        $this->post(route('responsable-technique.notifications.open', $adminNotification->id))->assertNotFound();
        $this->assertNull($adminNotification->fresh()->read_at);

        $this->actingAs($commercial)
            ->get(route('responsable-technique.notifications.index'))
            ->assertForbidden();
        $this->post(route('responsable-technique.notifications.open', $adminNotification->id))->assertForbidden();
    }
}
