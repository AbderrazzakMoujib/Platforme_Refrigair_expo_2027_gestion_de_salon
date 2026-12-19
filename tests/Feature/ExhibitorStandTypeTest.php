<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentRequest;
use App\Models\Exhibitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExhibitorStandTypeTest extends TestCase
{
    use RefreshDatabase;

    private function exhibitorAccount(string $standType, string $company = 'Stand Test'): array
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $account = User::factory()->create(['role' => 'exposant']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => $company,
            'contact_name' => 'Contact Test',
            'email' => Str::slug($company).'-'.Str::random(6).'@example.test',
            'phone' => '+212600000000',
            'stand_number' => 'A12',
            'area_sqm' => 24,
            'authorized_badges' => 4,
            'country_code' => 'MA',
            'stand_type' => $standType,
        ]);
        $account->exhibitorProfile()->save($exhibitor);

        return [$commercial, $account, $exhibitor];
    }

    private function payload(string $email, string $standType): array
    {
        return [
            'company_name' => 'Création '.$standType,
            'contact_name' => 'Contact Commercial',
            'email' => $email,
            'phone' => '+212600000000',
            'stand_number' => 'B24',
            'area_sqm' => '24',
            'authorized_badges' => '4',
            'country_code' => 'MA',
            'stand_type' => $standType,
        ];
    }

    public function test_commercial_can_create_all_stand_and_sponsoring_combinations(): void
    {
        Mail::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.create'))
            ->assertOk()
            ->assertSee('Type de stand')
            ->assertSee('Statut Sponsoring')
            ->assertSee('Cet exposant est déjà sponsor du salon');

        foreach ([
            ['nu', true],
            ['nu', false],
            ['equipe', true],
            ['equipe', false],
        ] as [$type, $isSponsor]) {
            $email = $type.'-'.($isSponsor ? 'sponsor-' : 'non-sponsor-').Str::random(8).'@example.test';

            $this->post(
                route('commercial.exhibitors.store'),
                [
                    ...$this->payload($email, $type),
                    'is_sponsor' => $isSponsor ? '1' : '0',
                ],
            )->assertRedirect();

            $this->assertDatabaseHas('exhibitors', [
                'commercial_id' => $commercial->id,
                'email' => $email,
                'stand_type' => $type,
                'is_sponsor' => $isSponsor ? 1 : 0,
            ]);
        }
    }

    public function test_new_stand_nu_exhibitors_default_to_no_equipment_access_and_checkbox_is_inside_the_card(): void
    {
        Mail::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.create'))
            ->assertOk()
            ->assertSee('id="nu-equipment-access"', false)
            ->assertSee("Autoriser l'acc&egrave;s aux &eacute;quipements", false)
            ->assertSee('class="mt-4 border-t border-slate-200/80 pt-3 hidden"', false)
            ->assertDontSee('id="allow_equipment_access" type="checkbox" name="allow_equipment_access" value="1" checked', false);

        $email = 'nu-default-'.Str::random(8).'@example.test';
        $this->post(route('commercial.exhibitors.store'), $this->payload($email, 'nu'))
            ->assertRedirect();

        $exhibitor = Exhibitor::query()->where('email', $email)->firstOrFail();
        $this->assertFalse($exhibitor->allow_equipment_access);
        $this->assertFalse($exhibitor->canAccessStandEquipmentModules());
    }

    public function test_stand_nu_access_checkbox_is_persisted_and_controls_equipment_routes(): void
    {
        [$commercial, $account, $exhibitor] = $this->exhibitorAccount('nu', 'Nu autorisé');

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.edit', $exhibitor))
            ->assertOk()
            ->assertSee('id="nu-equipment-access"', false)
            ->assertDontSee('class="mt-4 border-t border-slate-200/80 pt-3 hidden"', false)
            ->assertDontSee('id="allow_equipment_access" type="checkbox" name="allow_equipment_access" value="1" checked', false);

        $this->actingAs($commercial)->put(route('commercial.exhibitors.update', $exhibitor), [
            ...$this->payload($exhibitor->email, 'nu'),
            'company_name' => $exhibitor->company_name,
            'allow_equipment_access' => '1',
        ])->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $exhibitor->refresh();
        $this->assertTrue($exhibitor->allow_equipment_access);
        $this->assertTrue($exhibitor->canAccessStandEquipmentModules());

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.edit', $exhibitor))
            ->assertOk()
            ->assertSee('id="allow_equipment_access" type="checkbox" name="allow_equipment_access" value="1" checked', false);

        $equipment = Equipment::query()->create([
            'name' => 'Chaise autorisée',
            'category' => 'Mobilier',
            'price' => '50.00',
            'quantity_available' => 4,
            'is_active' => true,
        ]);

        $this->actingAs($account)
            ->get(route('exhibitor.stand-options.index'))
            ->assertOk()
            ->assertSee('Options du stand');

        $this->post(route('exhibitor.stand-options.store'), [
            'items' => [$equipment->id => 1],
        ])->assertRedirect(route('exhibitor.requests.index'));
    }

    public function test_equipped_stand_always_has_access_and_ignores_nu_access_checkbox_value(): void
    {
        [$commercial, , $exhibitor] = $this->exhibitorAccount('equipe', 'Stand équipe automatique');

        $this->actingAs($commercial)->put(route('commercial.exhibitors.update', $exhibitor), [
            ...$this->payload($exhibitor->email, 'equipe'),
            'company_name' => $exhibitor->company_name,
            'allow_equipment_access' => '1',
        ])->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'stand_type' => 'equipe',
            'allow_equipment_access' => false,
        ]);
        $this->assertTrue($exhibitor->fresh()->canAccessStandEquipmentModules());

        $this->actingAs($commercial)
            ->get(route('commercial.exhibitors.edit', $exhibitor))
            ->assertOk()
            ->assertSee('class="mt-4 border-t border-slate-200/80 pt-3 hidden"', false);
    }

    public function test_commercial_can_update_all_stand_and_sponsoring_combinations_independently(): void
    {
        [$commercial, , $exhibitor] = $this->exhibitorAccount('nu', 'Stand + Sponsor indépendants');

        foreach ([
            ['nu', true],
            ['nu', false],
            ['equipe', true],
            ['equipe', false],
        ] as [$type, $isSponsor]) {
            $this->actingAs($commercial)->put(
                route('commercial.exhibitors.update', $exhibitor),
                [
                    ...$this->payload($exhibitor->email, $type),
                    'company_name' => $exhibitor->company_name,
                    'is_sponsor' => $isSponsor ? '1' : '0',
                ],
            )->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

            $this->assertDatabaseHas('exhibitors', [
                'id' => $exhibitor->id,
                'stand_type' => $type,
                'is_sponsor' => $isSponsor ? 1 : 0,
            ]);

            $this->get(route('commercial.exhibitors.edit', $exhibitor))
                ->assertOk()
                ->assertSee('Statut Sponsoring')
                ->assertSee('Type de stand')
                ->assertSee('id="is_sponsor" type="checkbox" name="is_sponsor" value="1"'.($isSponsor ? ' checked' : ''), false);
        }
    }

    public function test_existing_exhibitors_default_to_equipped_and_keep_access(): void
    {
        $commercial = User::factory()->create(['role' => 'commercial']);
        $exhibitor = $commercial->exhibitors()->create([
            'company_name' => 'Ancien Exposant',
            'contact_name' => 'Contact',
            'email' => 'existing-'.Str::random(6).'@example.test',
            'phone' => '0600000000',
            'stand_number' => 'A1',
            'area_sqm' => 12,
            'authorized_badges' => 2,
        ]);

        $this->assertSame('equipe', $exhibitor->fresh()->stand_type);
        $this->assertTrue($exhibitor->fresh()->canAccessStandEquipmentModules());
    }

    public function test_commercial_can_change_stand_type_and_sees_it_in_list_and_details(): void
    {
        [$commercial, , $exhibitor] = $this->exhibitorAccount('equipe', 'À modifier');
        $payload = [
            ...$this->payload($exhibitor->email, 'nu'),
            'company_name' => $exhibitor->company_name,
        ];

        $this->actingAs($commercial)
            ->put(route('commercial.exhibitors.update', $exhibitor), $payload)
            ->assertRedirect(route('commercial.exhibitors.show', $exhibitor));

        $this->assertDatabaseHas('exhibitors', [
            'id' => $exhibitor->id,
            'stand_type' => 'nu',
        ]);

        $this->get(route('commercial.exhibitors.index'))
            ->assertOk()
            ->assertSee('Type de stand')
            ->assertSee('Stand Nu');

        $this->get(route('commercial.exhibitors.show', $exhibitor))
            ->assertOk()
            ->assertSee('Type de stand')
            ->assertSee('Stand Nu — Espace uniquement');
    }

    public function test_stand_nu_is_hidden_from_equipment_dashboard_menu_and_catalogue(): void
    {
        [, $account] = $this->exhibitorAccount('nu', 'Stand Nu Dashboard');

        $this->actingAs($account)
            ->get(route('exposant.index'))
            ->assertOk()
            ->assertDontSee('Options du stand')
            ->assertDontSee('Demander des équipements')
            ->assertDontSee('Demandes d’équipements')
            ->assertDontSee('Mes dernières demandes d’équipements');

        $this->get(route('exhibitor.stand-options.index'))->assertForbidden();
        $this->post(route('exhibitor.stand-options.store'), [])->assertForbidden();
        $this->get(route('exhibitor.requests.index'))->assertForbidden();
    }

    public function test_stand_nu_may_view_existing_equipment_history_read_only_without_losing_it(): void
    {
        [, $account, $exhibitor] = $this->exhibitorAccount('equipe', 'Historique Conservé');
        $equipment = Equipment::query()->create([
            'name' => 'Table conservée',
            'category' => 'Mobilier',
            'price' => '100.00',
            'quantity_available' => 5,
            'is_active' => true,
        ]);
        $request = EquipmentRequest::query()->create([
            'exhibitor_id' => $exhibitor->id,
            'status' => 'approved',
            'total_amount' => '100.00',
        ]);
        $request->items()->create([
            'equipment_id' => $equipment->id,
            'equipment_name' => $equipment->name,
            'quantity' => 1,
            'unit_price' => '100.00',
            'subtotal' => '100.00',
        ]);

        $commercial = $exhibitor->commercial;
        $this->actingAs($commercial)->put(
            route('commercial.exhibitors.update', $exhibitor),
            [
                ...$this->payload($exhibitor->email, 'nu'),
                'company_name' => $exhibitor->company_name,
            ],
        )->assertRedirect();

        $this->assertDatabaseHas('equipment_requests', [
            'id' => $request->id,
            'exhibitor_id' => $exhibitor->id,
            'status' => 'approved',
        ]);

        $this->actingAs($account)
            ->get(route('exhibitor.requests.index'))
            ->assertOk()
            ->assertSee('lecture seule')
            ->assertSee('Table conservée')
            ->assertDontSee('Nouvelle demande')
            ->assertDontSee('Consulter les options du stand');

        $this->get(route('exhibitor.stand-options.index'))->assertForbidden();
        $this->get(route('exhibitor.quotes.index'))
            ->assertOk()
            ->assertSee('Conférences & Lounge')
            ->assertDontSee('Demandes d’équipement validées');
        $this->post(route('exhibitor.quotes.request.equipment', $request), [
            'rc_number' => 'RC-TEST-NU',
        ])->assertForbidden();

        $this->assertDatabaseHas('equipment_requests', [
            'id' => $request->id,
            'exhibitor_id' => $exhibitor->id,
            'status' => 'approved',
        ]);
    }

    public function test_equipped_stand_keeps_equipment_routes_and_request_submission(): void
    {
        [, $account] = $this->exhibitorAccount('equipe', 'Stand Équipé Fonctionnel');
        $equipment = Equipment::query()->create([
            'name' => 'Chaise Test',
            'category' => 'Mobilier',
            'price' => '50.00',
            'quantity_available' => 8,
            'is_active' => true,
        ]);

        $this->actingAs($account)
            ->get(route('exhibitor.stand-options.index'))
            ->assertOk()
            ->assertSee('Options du stand');

        $this->post(route('exhibitor.stand-options.store'), [
            'items' => [$equipment->id => 2],
        ])->assertRedirect(route('exhibitor.requests.index'));

        $this->assertDatabaseHas('equipment_requests', [
            'exhibitor_id' => $account->exhibitorProfile()->value('id'),
            'status' => 'pending',
        ]);

        $this->get(route('exhibitor.requests.index'))->assertOk();
    }

    public function test_admin_and_technical_equipment_access_is_not_affected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $technical = User::factory()->create(['role' => 'responsable_technique']);

        $this->actingAs($admin)->get(route('admin.equipements.index'))->assertOk();
        $this->actingAs($technical)->get(route('admin.equipements.index'))->assertOk();
        $this->get(route('responsable-technique.equipment'))->assertOk();
    }

    public function test_stand_nu_does_not_receive_equipment_actions_in_notification_views_or_counts(): void
    {
        [, $account] = $this->exhibitorAccount('nu', 'Notifications Stand Nu');
        $equipmentNotificationId = (string) Str::uuid();
        $generalNotificationId = (string) Str::uuid();
        $now = now();

        foreach ([
            [$equipmentNotificationId, ['type' => 'equipment_request', 'title' => 'Action équipement']],
            [$generalNotificationId, ['type' => 'general', 'title' => 'Information générale']],
        ] as [$id, $data]) {
            DB::table('notifications')->insert([
                'id' => $id,
                'type' => 'App\\Notifications\\TestNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $account->id,
                'data' => json_encode($data, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->actingAs($account)
            ->get(route('exhibitor.notifications.index'))
            ->assertOk()
            ->assertViewHas('unreadCount', 1)
            ->assertViewHas('notifications', fn ($notifications) => $notifications->total() === 1)
            ->assertDontSee('Action équipement')
            ->assertSee('Information générale');

        $this->get(route('notifications.live'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonMissing(['title' => 'Action équipement'])
            ->assertJsonFragment(['title' => 'Information générale']);

        $this->post(route('exhibitor.notifications.read-all'))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'id' => $equipmentNotificationId,
            'read_at' => null,
        ]);

        $this->post(route('exhibitor.notifications.open', $equipmentNotificationId))
            ->assertRedirect(route('exposant.index'));
    }
}
