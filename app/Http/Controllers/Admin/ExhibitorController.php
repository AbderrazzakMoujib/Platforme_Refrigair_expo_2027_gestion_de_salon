<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\Exhibitor;
use App\Models\User;
use App\Services\AccountInvitationService;
use App\Support\ExhibitorPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExhibitorController extends Controller
{
    private function layoutData(Request $request): array
    {
        $admin = $request->user();

        return [
            'admin' => $admin,
            'adminInitials' => $admin->initials,
        ];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'commercial_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'status' => [
                'nullable',
                'in:complete,partial,pending,no_quota',
            ],
            'access' => [
                'nullable',
                'in:active,unactivated,inactive,no_account',
            ],
        ]);

        $query = Exhibitor::query()
            ->with([
                'commercial:id,name,email,profile_photo',
                'user:id,name,email,password,role,is_active',
                'user.latestInvitation',
                'user.latestSentInvitation',
            ])
            ->withCount('badges');

        // RECHERCHE
        if (!empty($filters['search'])) {
            $term = trim($filters['search']);

            $query->where(function ($q) use ($term) {
                $q->where(
                    'company_name',
                    'like',
                    "%{$term}%"
                )
                ->orWhere(
                    'contact_name',
                    'like',
                    "%{$term}%"
                )
                ->orWhere(
                    'email',
                    'like',
                    "%{$term}%"
                )
                ->orWhere(
                    'stand_number',
                    'like',
                    "%{$term}%"
                );
            });
        }

        // FILTRE COMMERCIAL
        if (!empty($filters['commercial_id'])) {
            $query->where(
                'commercial_id',
                $filters['commercial_id']
            );
        }

        // FILTRE BADGES
        $badgeCountSql = '(SELECT COUNT(*)
            FROM badges
            WHERE badges.exhibitor_id = exhibitors.id
            AND badges.deleted_at IS NULL)';

        switch ($filters['status'] ?? '') {
            case 'complete':
                $query
                    ->where('authorized_badges', '>', 0)
                    ->whereRaw(
                        "$badgeCountSql >= exhibitors.authorized_badges"
                    );
                break;

            case 'partial':
                $query
                    ->where('authorized_badges', '>', 0)
                    ->whereRaw("$badgeCountSql > 0")
                    ->whereRaw(
                        "$badgeCountSql < exhibitors.authorized_badges"
                    );
                break;

            case 'pending':
                $query
                    ->where('authorized_badges', '>', 0)
                    ->whereDoesntHave('badges');
                break;

            case 'no_quota':
                $query->where(
                    'authorized_badges',
                    0
                );
                break;
        }

        // FILTRE ACCES
        switch ($filters['access'] ?? '') {
            case 'active':
                $query->whereHas(
                    'user',
                    fn ($q) => $q->where('is_active', true)
                        ->whereNotNull('password')
                );
                break;

            case 'unactivated':
                $query->whereHas(
                    'user',
                    fn ($q) => $q->where('is_active', true)
                        ->whereNull('password')
                );
                break;

            case 'inactive':
                $query->whereHas(
                    'user',
                    fn ($q) => $q->where(
                        'is_active',
                        false
                    )
                );
                break;

            case 'no_account':
                $query->whereNull('user_id');
                break;
        }

        $exhibitors = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $commercials = User::query()
            ->where('role', 'commercial')
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalExhibitors = Exhibitor::count();

        $totalAuthorized = (int) Exhibitor::sum(
            'authorized_badges'
        );

        $totalRegistered = (int) Badge::count();

        $remainingBadges = max(
            0,
            $totalAuthorized - $totalRegistered
        );

        $activeAccounts = Exhibitor::query()
            ->whereHas(
                'user',
                fn ($q) => $q->where('is_active', true)
                    ->whereNotNull('password')
            )
            ->count();

        return view('admin.exhibitors.index', [
            ...$this->layoutData($request),

            'exhibitors' => $exhibitors,
            'commercials' => $commercials,

            'totalExhibitors' => $totalExhibitors,
            'totalAuthorized' => $totalAuthorized,
            'totalRegistered' => $totalRegistered,
            'remainingBadges' => $remainingBadges,
            'activeAccounts' => $activeAccounts,
        ]);
    }

    public function show(
        Request $request,
        Exhibitor $exhibitor
    ): View {
        $exhibitor->load([
            'commercial:id,name,email,phone,profile_photo',
            'user:id,name,email,password,role,is_active',
            'user.latestInvitation',
            'user.latestSentInvitation',
            'countryChanges.actor:id,name',
        ])->loadCount('badges');

        $badges = $exhibitor
            ->badges()
            ->latest()
            ->paginate(10);

        return view('admin.exhibitors.show', [
            ...$this->layoutData($request),
            'exhibitor' => $exhibitor,
            'badges' => $badges,
            'countries' => ExhibitorPricing::countries(),
        ]);
    }

    public function resendInvitation(Exhibitor $exhibitor, AccountInvitationService $invitations): RedirectResponse
    {
        $exhibitor->loadMissing('user');
        abort_unless($exhibitor->user && $exhibitor->user->getRawOriginal('role') === 'exposant', 404);

        $issued = $invitations->prepareResend($exhibitor->user);
        if (! isset($issued['invitation'])) {
            return back()->with('warning', match ($issued['reason'] ?? '') {
                'activated' => 'Ce compte Exposant est déjà activé.',
                'disabled' => 'Réactivez le compte avant de renvoyer une invitation.',
                'recent' => 'Une invitation vient d’être envoyée. Réessayez dans une minute.',
                default => 'Cette invitation ne peut pas être renvoyée.',
            });
        }

        $sent = $invitations->deliver($issued['invitation'], $issued['token']);

        return back()->with($sent ? 'status' : 'warning', $sent
            ? 'Invitation envoyée à l’Exposant.'
            : 'Le courriel d’invitation n’a pas pu être envoyé. Vérifiez le service de messagerie puis réessayez.');
    }

    public function updateCountry(Request $request, Exhibitor $exhibitor)
    {
        $data = $request->validate([
            'country_code' => ['required', 'string', 'size:2', function ($attribute, $value, $fail): void {
                if (! ExhibitorPricing::isCountryCode($value)) {
                    $fail('Sélectionnez un pays ISO valide.');
                }
            }],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $exhibitor, $data): void {
            $locked = Exhibitor::query()->lockForUpdate()->findOrFail($exhibitor->id);
            $newCountry = strtoupper($data['country_code']);
            $oldCountry = $locked->country_code ? strtoupper($locked->country_code) : null;

            if ($newCountry === $oldCountry) {
                return;
            }

            $locked->forceFill(['country_code' => $newCountry])->saveOrFail();
            $locked->countryChanges()->create([
                'old_country_code' => $oldCountry,
                'new_country_code' => $newCountry,
                'changed_by' => $request->user()->id,
                'changed_by_name' => $request->user()->name,
                'reason' => trim($data['reason']),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Le pays de l’entreprise a été corrigé. Les opérations et devis historiques restent inchangés.');
    }
}
