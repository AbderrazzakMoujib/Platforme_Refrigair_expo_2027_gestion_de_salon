<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Exhibitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExhibitorFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_exhibitor_access_filter_matches_the_four_account_states_and_combines_filters(): void
    {
        $commercial = User::factory()->create(['role' => UserRole::Commercial]);
        $otherCommercial = User::factory()->create(['role' => UserRole::Commercial]);
        $this->createExhibitor($commercial, 'StatusCase Activated', true, Hash::make('A-valid-password-123'));
        $this->createExhibitor($commercial, 'StatusCase Unactivated', true, null);
        $this->createExhibitor($commercial, 'StatusCase Disabled', false, Hash::make('A-valid-password-123'));
        $this->createExhibitor($commercial, 'StatusCase NoAccount', null, null);
        $this->createExhibitor($otherCommercial, 'StatusCase OtherCommercial', true, null);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        foreach ([
            'active' => 'StatusCase Activated',
            'unactivated' => 'StatusCase Unactivated',
            'inactive' => 'StatusCase Disabled',
            'no_account' => 'StatusCase NoAccount',
        ] as $access => $expected) {
            $response = $this->get(route('admin.exposants.index', [
                'search' => 'StatusCase',
                'access' => $access,
                'commercial_id' => $commercial->id,
            ]))->assertOk();
            $this->assertSame([$expected], $response->viewData('exhibitors')->getCollection()->pluck('company_name')->all());
        }

        $this->get(route('admin.exposants.index', [
            'search' => 'no-such-company',
            'access' => 'unactivated',
            'commercial_id' => $commercial->id,
        ]))->assertOk()->assertViewHas('exhibitors', fn ($exhibitors) => $exhibitors->isEmpty());

        $this->get(route('admin.exposants.index', [
            'search' => 'StatusCase',
            'access' => 'unactivated',
            'commercial_id' => $commercial->id,
        ]))->assertOk()->assertSee('value="unactivated"', false)->assertSee('Comptes non activés');
    }

    public function test_admin_exhibitor_filter_pagination_keeps_filters_and_responsable_technique_keeps_admin_access(): void
    {
        $commercial = User::factory()->create(['role' => UserRole::Commercial]);
        foreach (range(1, 11) as $number) {
            $this->createExhibitor($commercial, 'BulkNeedle '.$number, true, null);
        }

        $technicalManager = User::factory()->create(['role' => UserRole::ResponsableTechnique]);
        $response = $this->actingAs($technicalManager)->get(route('admin.exposants.index', [
            'search' => 'BulkNeedle',
            'access' => 'unactivated',
            'commercial_id' => $commercial->id,
            'page' => 2,
        ]))->assertOk();

        $this->assertSame(11, $response->viewData('exhibitors')->total());
        $this->assertCount(1, $response->viewData('exhibitors')->getCollection());

        $response->assertSee('access=unactivated', false)
            ->assertSee('search=BulkNeedle', false)
            ->assertSee('commercial_id='.$commercial->id, false);
    }

    public function test_commercial_filters_match_account_state_and_never_show_another_portfolios_exhibitors(): void
    {
        $commercial = User::factory()->create(['role' => UserRole::Commercial]);
        $otherCommercial = User::factory()->create(['role' => UserRole::Commercial]);
        $this->createExhibitor($commercial, 'PortfolioCase Activated', true, Hash::make('A-valid-password-123'));
        $this->createExhibitor($commercial, 'PortfolioCase Unactivated', true, null);
        $this->createExhibitor($commercial, 'PortfolioCase Disabled', false, Hash::make('A-valid-password-123'));
        $this->createExhibitor($commercial, 'PortfolioCase NoAccount', null, null);
        $this->createExhibitor($otherCommercial, 'PortfolioCase Hidden', true, null);

        $response = $this->actingAs($commercial)->get(route('commercial.exhibitors.index', [
            'search' => 'PortfolioCase',
            'status' => 'unactivated',
        ]))->assertOk();
        $this->assertSame(['PortfolioCase Unactivated'], $response->viewData('exhibitors')->getCollection()->pluck('company_name')->all());
        $response->assertSee('value="unactivated" selected', false);

        $activeResponse = $this->get(route('commercial.exhibitors.index', ['status' => 'active', 'search' => 'PortfolioCase']))->assertOk();
        $this->assertSame(['PortfolioCase Activated'], $activeResponse->viewData('exhibitors')->getCollection()->pluck('company_name')->all());

        $inactiveResponse = $this->get(route('commercial.exhibitors.index', ['status' => 'inactive', 'search' => 'PortfolioCase']))->assertOk();
        $this->assertSame(['PortfolioCase Disabled'], $inactiveResponse->viewData('exhibitors')->getCollection()->pluck('company_name')->all());

        $noAccessResponse = $this->get(route('commercial.exhibitors.index', ['status' => 'no_access', 'search' => 'PortfolioCase']))->assertOk();
        $this->assertSame(['PortfolioCase NoAccount'], $noAccessResponse->viewData('exhibitors')->getCollection()->pluck('company_name')->all());

        $emptyResponse = $this->get(route('commercial.exhibitors.index', ['status' => 'unactivated', 'search' => 'no-such-company']))->assertOk();
        $this->assertTrue($emptyResponse->viewData('exhibitors')->isEmpty());

        $this->get(route('commercial.exhibitors.index', ['search' => 'PortfolioCase']))
            ->assertOk()
            ->assertSee('Réinitialiser')
            ->assertSee(route('commercial.exhibitors.index'), false);

        foreach (range(1, 11) as $number) {
            $this->createExhibitor($commercial, 'PageNeedle '.$number, true, null);
        }
        $pageResponse = $this->get(route('commercial.exhibitors.index', [
            'search' => 'PageNeedle',
            'status' => 'unactivated',
            'page' => 2,
        ]))->assertOk();
        $pageResponse->assertSee('status=unactivated', false)
            ->assertSee('search=PageNeedle', false);
    }

    private function createExhibitor(User $commercial, string $company, ?bool $active, ?string $password): Exhibitor
    {
        $user = $active === null
            ? null
            : User::factory()->create([
                'role' => UserRole::Exposant,
                'is_active' => $active,
                'password' => $password,
            ]);

        $exhibitor = new Exhibitor([
            'company_name' => $company,
            'contact_name' => 'Contact '.$company,
            'email' => $user?->email ?? str_replace(' ', '.', strtolower($company)).'@example.test',
            'authorized_badges' => 0,
        ]);
        $exhibitor->forceFill([
            'commercial_id' => $commercial->id,
            'user_id' => $user?->id,
        ])->save();

        return $exhibitor;
    }
}
