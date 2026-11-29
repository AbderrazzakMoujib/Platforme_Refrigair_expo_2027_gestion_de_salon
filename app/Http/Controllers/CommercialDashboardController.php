<?php

namespace App\Http\Controllers;

use App\Models\EquipmentRequest;
use App\Models\Exhibitor;
use App\Models\SupportTicket;
use App\Services\SlotService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CommercialDashboardController extends Controller
{
    public const STATUS_COMPLETE = 'complete';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PENDING = 'pending';
    public const STATUS_NO_QUOTA = 'no_quota';

    public const TREND_PERIODS = [7, 30, 90];

    private const DEFAULT_TREND_DAYS = 30;
    private const RECENT_LIMIT = 5;
    private const FOLLOW_UP_LIMIT = 5;

    public function __invoke(Request $request): View
    {
        $commercial = $request->user();

        $trendDays = (int) $request->query(
            'period',
            self::DEFAULT_TREND_DAYS
        );

        if (! in_array($trendDays, self::TREND_PERIODS, true)) {
            $trendDays = self::DEFAULT_TREND_DAYS;
        }

        /*
        |--------------------------------------------------------------------------
        | EXPOSANTS DU COMMERCIAL CONNECTÉ
        |--------------------------------------------------------------------------
        */

        $exhibitors = $commercial->exhibitors()
            ->with([
                'user:id,is_active',
                'catalogProfile',
            ])
            ->withCount('badges')
            ->get()
            ->each(function (Exhibitor $exhibitor): void {
                $exhibitor->setAttribute(
                    'badge_status',
                    $this->badgeStatus($exhibitor)
                );

                $exhibitor->setAttribute(
                    'badge_progress',
                    $this->percentage(
                        (int) $exhibitor->badges_count,
                        (int) $exhibitor->authorized_badges
                    )
                );

                $exhibitor->setAttribute(
                    'access_status',
                    $this->accessStatus($exhibitor)
                );
            });

        $exhibitorsCount = $exhibitors->count();

        $recentExhibitors = $this->latestFirst($exhibitors)
            ->take(self::RECENT_LIMIT)
            ->values();

        $newExhibitorsThisMonth = $exhibitors
            ->filter(
                fn (Exhibitor $exhibitor): bool =>
                    (bool) $exhibitor->created_at?->gte(
                        now()->startOfMonth()
                    )
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | FICHES CATALOGUE
        |--------------------------------------------------------------------------
        */

        $catalogCompleted = $exhibitors
            ->filter(
                fn (Exhibitor $exhibitor) =>
                    $exhibitor->catalogProfile?->status === 'completed'
            )
            ->count();

        $catalogDraft = $exhibitors
            ->filter(
                fn (Exhibitor $exhibitor) =>
                    $exhibitor->catalogProfile?->status === 'draft'
            )
            ->count();

        $catalogEmpty = max(
            0,
            $exhibitorsCount - $catalogCompleted - $catalogDraft
        );

        $catalogProgress = $this->percentage(
            $catalogCompleted,
            $exhibitorsCount
        );

        $catalogDraftProgress = $this->percentage(
            $catalogDraft,
            $exhibitorsCount
        );

        $catalogEmptyProgress = $this->percentage(
            $catalogEmpty,
            $exhibitorsCount
        );

        /*
        |--------------------------------------------------------------------------
        | BADGES
        |--------------------------------------------------------------------------
        */

        $totalAuthorizedBadges = (int) $exhibitors
            ->sum('authorized_badges');

        $totalRegisteredBadges = (int) $exhibitors
            ->sum('badges_count');

        $remainingBadges = max(
            0,
            $totalAuthorizedBadges - $totalRegisteredBadges
        );

        $badgeProgress = $this->percentage(
            $totalRegisteredBadges,
            $totalAuthorizedBadges
        );

        $statusCounts = $exhibitors->countBy('badge_status');

        $completedExhibitors = $statusCounts->get(
            self::STATUS_COMPLETE,
            0
        );

        $partialExhibitors = $statusCounts->get(
            self::STATUS_PARTIAL,
            0
        );

        $pendingExhibitors = $statusCounts->get(
            self::STATUS_PENDING,
            0
        );

        $noQuotaExhibitors = $statusCounts->get(
            self::STATUS_NO_QUOTA,
            0
        );

        /*
        |--------------------------------------------------------------------------
        | DEMANDES D'ÉQUIPEMENTS
        |--------------------------------------------------------------------------
        */

        $equipmentQuery = fn () => EquipmentRequest::query()
            ->whereHas(
                'exhibitor',
                fn (Builder $query) =>
                    $query->where('commercial_id', $commercial->id)
            );

        $equipmentCounts = $equipmentQuery()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $equipmentPending = (int) (
            $equipmentCounts['pending'] ?? 0
        );

        $equipmentApproved = (int) (
            $equipmentCounts['approved'] ?? 0
        );

        $equipmentRejected = (int) (
            $equipmentCounts['rejected'] ?? 0
        );

        $equipmentRequestsCount = (int) $equipmentQuery()->count();

        $recentEquipmentRequests = $equipmentQuery()
            ->with('exhibitor:id,company_name')
            ->latest()
            ->limit(4)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | ASSISTANCE EXPOSANTS
        |--------------------------------------------------------------------------
        */

        $tickets = fn () => SupportTicket::query()
            ->where('commercial_id', $commercial->id)
            ->whereHas(
                'exhibitor',
                fn ($query) =>
                    $query->where('commercial_id', $commercial->id)
            );

        $ticketStatusCounts = $tickets()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count);

        $pendingTickets = $ticketStatusCounts->get('pending', 0);
        $inProgressTickets = $ticketStatusCounts->get('in_progress', 0);
        $resolvedTickets = $ticketStatusCounts->get('resolved', 0);

        $totalTickets = $pendingTickets
            + $inProgressTickets
            + $resolvedTickets;

        $activeTickets = $pendingTickets + $inProgressTickets;

        $newTicketsToday = $tickets()
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        $resolvedTicketsThisMonth = $tickets()
            ->where('status', 'resolved')
            ->where('resolved_at', '>=', now()->startOfMonth())
            ->count();

        $recentTickets = $tickets()
            ->with('exhibitor:id,company_name,logo')
            ->latest()
            ->latest('id')
            ->limit(self::RECENT_LIMIT)
            ->get();

        $ticketTrend = $this->dailyTicketTrend(
            $tickets(),
            $trendDays
        );

        /*
        |--------------------------------------------------------------------------
        | ACCÈS EXPOSANTS
        |--------------------------------------------------------------------------
        */

        $activeAccessCount = $exhibitors
            ->where('access_status', 'active')
            ->count();

        $withoutAccessCount = $exhibitors
            ->where('access_status', 'none')
            ->count();

        $disabledAccessCount = $exhibitors
            ->where('access_status', 'disabled')
            ->count();

        $followUpExhibitors = $this->latestFirst(
            $exhibitors->filter(
                fn (Exhibitor $exhibitor): bool =>
                    $exhibitor->badge_status === self::STATUS_PENDING
                    || $exhibitor->access_status !== 'active'
            )
        )->take(self::FOLLOW_UP_LIMIT)->values();

        /*
        |--------------------------------------------------------------------------
        | ACTIVITÉS RÉCENTES
        |--------------------------------------------------------------------------
        */

        $activities = collect();

        foreach ($exhibitors as $exhibitor) {
            $profile = $exhibitor->catalogProfile;

            if ($profile?->status !== 'completed') {
                continue;
            }

            $activities->push([
                'type' => 'catalog',
                'title' => 'Fiche catalogue complétée',
                'company' => $exhibitor->company_name,
                'date' => $profile->updated_at,
                'url' => route(
                    'commercial.catalog.show',
                    $exhibitor->id
                ),
            ]);
        }

        foreach ($recentEquipmentRequests as $order) {
            $activities->push([
                'type' => 'equipment',
                'title' => 'Demande d’équipement créée',
                'company' => $order->exhibitor?->company_name
                    ?? 'Exposant',
                'date' => $order->created_at,
                'url' => route(
                    'commercial.equipment-requests.index'
                ),
            ]);
        }

        $activities = $activities
            ->sortByDesc('date')
            ->take(5)
            ->values();

        /*
        |--------------------------------------------------------------------------
        | DONNÉES DE LA VUE
        |--------------------------------------------------------------------------
        */

        return view('commercial.dashboard', [
            'commercial' => $commercial,
            'commercialInitials' => $this->initials(
                $commercial->name
            ),

            // Données existantes à préserver.
            'slotStats' => app(SlotService::class)->stats(),
            'exhibitorsCount' => $exhibitorsCount,
            'newExhibitorsThisMonth' => $newExhibitorsThisMonth,
            'totalAuthorizedBadges' => $totalAuthorizedBadges,
            'totalRegisteredBadges' => $totalRegisteredBadges,
            'remainingBadges' => $remainingBadges,
            'badgeProgress' => $badgeProgress,
            'completedExhibitors' => $completedExhibitors,
            'partialExhibitors' => $partialExhibitors,
            'pendingExhibitors' => $pendingExhibitors,
            'noQuotaExhibitors' => $noQuotaExhibitors,
            'activeAccessCount' => $activeAccessCount,
            'withoutAccessCount' => $withoutAccessCount,
            'disabledAccessCount' => $disabledAccessCount,
            'followUpExhibitors' => $followUpExhibitors,
            'recentExhibitors' => $recentExhibitors,

            // Assistance.
            'pendingTickets' => $pendingTickets,
            'inProgressTickets' => $inProgressTickets,
            'resolvedTickets' => $resolvedTickets,
            'totalTickets' => $totalTickets,
            'activeTickets' => $activeTickets,
            'newTicketsToday' => $newTicketsToday,
            'resolvedTicketsThisMonth' => $resolvedTicketsThisMonth,
            'recentTickets' => $recentTickets,
            'ticketTrend' => $ticketTrend,
            'trendDays' => $trendDays,
            'trendPeriods' => self::TREND_PERIODS,
            'unreadNotificationsCount' =>
                $commercial->unreadNotifications()->count(),

            // Nouveau suivi Catalogue.
            'catalogCompleted' => $catalogCompleted,
            'catalogDraft' => $catalogDraft,
            'catalogEmpty' => $catalogEmpty,
            'catalogProgress' => $catalogProgress,
            'catalogDraftProgress' => $catalogDraftProgress,
            'catalogEmptyProgress' => $catalogEmptyProgress,

            // Équipements et activités.
            'equipmentRequestsCount' => $equipmentRequestsCount,
            'equipmentPending' => $equipmentPending,
            'equipmentApproved' => $equipmentApproved,
            'equipmentRejected' => $equipmentRejected,
            'recentEquipmentRequests' => $recentEquipmentRequests,
            'activities' => $activities,
        ]);
    }

    /**
     * Évolution quotidienne des demandes d'assistance.
     * Compatible SQLite / MySQL.
     */
    private function dailyTicketTrend(
        Builder $query,
        int $days
    ): Collection {
        $start = now()->startOfDay()->subDays($days - 1);

        $countsByDay = $query
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(
                fn ($createdAt) =>
                    Carbon::parse($createdAt)->toDateString()
            );

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use (
                $start,
                $countsByDay
            ): array {
                $date = $start->copy()->addDays($offset);

                return [
                    'date' => $date,
                    'count' => (int) $countsByDay->get(
                        $date->toDateString(),
                        0
                    ),
                ];
            });
    }

    private function badgeStatus(Exhibitor $exhibitor): string
    {
        return match (true) {
            $exhibitor->authorized_badges <= 0 =>
                self::STATUS_NO_QUOTA,

            $exhibitor->badges_count === 0 =>
                self::STATUS_PENDING,

            $exhibitor->badges_count >=
                $exhibitor->authorized_badges =>
                self::STATUS_COMPLETE,

            default => self::STATUS_PARTIAL,
        };
    }

    private function accessStatus(Exhibitor $exhibitor): string
    {
        if (! $exhibitor->user) {
            return 'none';
        }

        return $exhibitor->user->is_active
            ? 'active'
            : 'disabled';
    }

    private function percentage(int $value, int $total): float
    {
        if ($total <= 0) {
            return 0;
        }

        return min(100, round($value / $total * 100, 1));
    }

    private function latestFirst(
        Collection $exhibitors
    ): Collection {
        return $exhibitors->sortBy([
            ['created_at', 'desc'],
            ['id', 'desc'],
        ]);
    }

    private function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->take(2)
            ->map(
                fn (string $part) =>
                    mb_strtoupper(mb_substr($part, 0, 1))
            )
            ->implode('') ?: 'C';
    }
}
