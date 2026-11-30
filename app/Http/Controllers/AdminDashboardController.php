<?php

namespace App\Http\Controllers;

use App\Models\EquipmentRequest;
use App\Models\Exhibitor;
use App\Models\ExhibitorCatalogProfile;
use App\Models\Salon;
use App\Models\Slot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $admin = $request->user();

        $adminInitials = collect(
            preg_split('/\s+/', trim($admin->name))
        )
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'AD';

        // Statistiques générales
        $exposantsCount = Exhibitor::count();

        $commercials = User::query()
            ->where('role', 'commercial')
            ->orderBy('name')
            ->get(['id', 'name']);

        $commercialsCount = $commercials->count();
        $salonsCount = Salon::count();

        // Statistiques catalogue
        $catalogCompleted = ExhibitorCatalogProfile::query()
            ->complete()
            ->count();

        $catalogDraft = ExhibitorCatalogProfile::query()
            ->incomplete()
            ->count();

        $catalogEmpty = max(
            0,
            $exposantsCount - $catalogCompleted - $catalogDraft
        );

        $catalogProgress = $exposantsCount > 0
            ? round($catalogCompleted * 100 / $exposantsCount)
            : 0;

        $catalogDraftPct = $exposantsCount > 0
            ? round($catalogDraft * 100 / $exposantsCount)
            : 0;

        $catalogEmptyPct = $exposantsCount > 0
            ? round($catalogEmpty * 100 / $exposantsCount)
            : 0;

        // Badges
        $totalAuthorizedBadges = (int) Exhibitor::query()
            ->sum('authorized_badges');

        $totalRegisteredBadges = (int) DB::table('badges')
            ->count();

        $badgeProgress = $totalAuthorizedBadges > 0
            ? min(
                100,
                round(
                    $totalRegisteredBadges * 100
                    / $totalAuthorizedBadges
                )
            )
            : 0;

        $remainingBadges = max(
            0,
            $totalAuthorizedBadges - $totalRegisteredBadges
        );

        $completedExhibitors = Exhibitor::query()
            ->where('authorized_badges', '>', 0)
            ->withCount('badges')
            ->get()
            ->filter(fn ($exhibitor) => $exhibitor->badges_count >= $exhibitor->authorized_badges
            )
            ->count();

        $partialExhibitors = Exhibitor::query()
            ->where('authorized_badges', '>', 0)
            ->withCount('badges')
            ->get()
            ->filter(fn ($exhibitor) => $exhibitor->badges_count > 0
                && $exhibitor->badges_count < $exhibitor->authorized_badges
            )
            ->count();

        $pendingExhibitors = Exhibitor::query()
            ->where('authorized_badges', '>', 0)
            ->withCount('badges')
            ->get()
            ->filter(fn ($exhibitor) => $exhibitor->badges_count === 0
            )
            ->count();

        // Demandes d'équipements
        $requestCounts = EquipmentRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingRequests = (int) ($requestCounts['pending'] ?? 0);
        $approvedRequests = (int) ($requestCounts['approved'] ?? 0);
        $rejectedRequests = (int) ($requestCounts['rejected'] ?? 0);

        $totalRequests = $pendingRequests
            + $approvedRequests
            + $rejectedRequests;

        // Conférences et Lounge
        $reservedSlots = Slot::query()
            ->whereIn('status', ['reserved', 'paid'])
            ->count();

        $totalSlots = Slot::query()->count();

        $slotProgress = $totalSlots > 0
            ? round($reservedSlots * 100 / $totalSlots)
            : 0;

        // Suivi par commercial
        $commercialStats = $commercials->map(
            function ($commercial) {
                $base = Exhibitor::query()
                    ->where('commercial_id', $commercial->id);

                $total = (clone $base)->count();

                $completed = (clone $base)
                    ->whereHas(
                        'catalogProfile',
                        fn ($query) => $query->complete()
                    )
                    ->count();

                $progress = $total > 0
                    ? round($completed * 100 / $total)
                    : 0;

                return [
                    'commercial' => $commercial,
                    'exhibitors' => $total,
                    'completed' => $completed,
                    'progress' => $progress,
                ];
            }
        )->sortByDesc('exhibitors')->values();

        // Évolution des inscriptions :
        // 6 derniers mois, incluant le mois actuel.
        $registrationChart = collect(range(5, 0))
            ->map(function ($offset) {
                $month = now()
                    ->startOfMonth()
                    ->subMonths($offset);

                return [
                    'label' => ucfirst(
                        Carbon::parse($month)
                            ->locale('fr')
                            ->translatedFormat('M')
                    ),
                    'total' => Exhibitor::query()
                        ->where(
                            'created_at',
                            '<',
                            $month->copy()->endOfMonth()
                                ->addMicrosecond()
                        )
                        ->count(),
                ];
            })
            ->values();

        $chartMax = max(
            1,
            (int) $registrationChart->max('total')
        );

        // Salon à venir ou en cours
        $nextSalon = Salon::query()
            ->whereIn('status', ['active', 'planned'])
            ->orderBy('start_date')
            ->first();

        // Activités récentes :
        // informations réelles, sans données fictives.
        $recentCatalog = ExhibitorCatalogProfile::query()
            ->with('exhibitor:id,company_name')
            ->complete()
            ->latest('updated_at')
            ->limit(4)
            ->get();

        $recentRequests = EquipmentRequest::query()
            ->with('exhibitor:id,company_name')
            ->latest()
            ->limit(4)
            ->get();

        $activities = collect();

        foreach ($recentCatalog as $profile) {
            $activities->push([
                'type' => 'catalog',
                'title' => 'Fiche catalogue complétée',
                'description' => $profile->exhibitor?->company_name
                    ?? 'Exposant',
                'date' => $profile->updated_at,
                'url' => route(
                    'admin.catalog.show',
                    $profile->exhibitor_id
                ),
            ]);
        }

        foreach ($recentRequests as $order) {
            $activities->push([
                'type' => 'request',
                'title' => 'Demande d’équipement',
                'description' => $order->exhibitor?->company_name
                    ?? 'Exposant',
                'date' => $order->created_at,
                'url' => route(
                    'admin.demandes.show',
                    $order->id
                ),
            ]);
        }

        $activities = $activities
            ->sortByDesc('date')
            ->take(5)
            ->values();

        $recentExhibitors = Exhibitor::query()
            ->with('commercial:id,name')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'admin',
            'adminInitials',
            'exposantsCount',
            'commercialsCount',
            'salonsCount',
            'catalogCompleted',
            'catalogDraft',
            'catalogEmpty',
            'catalogProgress',
            'catalogDraftPct',
            'catalogEmptyPct',
            'totalAuthorizedBadges',
            'totalRegisteredBadges',
            'badgeProgress',
            'pendingRequests',
            'approvedRequests',
            'rejectedRequests',
            'totalRequests',
            'reservedSlots',
            'totalSlots',
            'slotProgress',
            'commercialStats',
            'registrationChart',
            'chartMax',
            'nextSalon',
            'remainingBadges',
            'recentExhibitors',
            'completedExhibitors',
            'partialExhibitors',
            'pendingExhibitors',
            'activities'
        ));
    }
}
