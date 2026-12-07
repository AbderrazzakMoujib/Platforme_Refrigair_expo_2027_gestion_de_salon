<?php

namespace App\Http\Controllers;

use App\Enums\SponsorshipStatus;
use App\Models\SponsorshipRequest;
use App\Services\SponsorshipNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommercialSponsorshipController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SponsorshipRequest::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_map(fn ($status) => $status->value, SponsorshipStatus::cases()))],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = SponsorshipRequest::query()
            ->whereHas('exhibitor', fn ($exhibitor) => $exhibitor->where('commercial_id', $request->user()->id))
            ->with(['exhibitor:id,company_name,logo,commercial_id', 'commercial:id,name'])
            ->withCount('activities')
            ->when($filters['status'] ?? null, fn ($builder, $status) => $builder->where('status', $status))
            ->when($filters['search'] ?? null, function ($builder, $search): void {
                $builder->where(function ($where) use ($search): void {
                    $where->where('company_name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%");
                });
            });

        return view('commercial.sponsorship.index', [
            'commercial' => $request->user(),
            'commercialInitials' => $request->user()->initials,
            'requests' => $query->latest('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'statuses' => SponsorshipStatus::cases(),
        ]);
    }

    public function show(Request $request, SponsorshipRequest $sponsorshipRequest): View
    {
        Gate::authorize('view', $sponsorshipRequest);
        $sponsorshipRequest->load([
            'exhibitor:id,company_name,logo,commercial_id,email,phone',
            'commercial:id,name,email',
            'statusUpdater:id,name',
            'activities.user:id,name',
        ]);

        return view('commercial.sponsorship.show', [
            'commercial' => $request->user(),
            'commercialInitials' => $request->user()->initials,
            'sponsorshipRequest' => $sponsorshipRequest,
            'statuses' => SponsorshipStatus::cases(),
        ]);
    }

    public function updateStatus(
        Request $request,
        SponsorshipRequest $sponsorshipRequest,
        SponsorshipNotificationService $notifications
    ): RedirectResponse {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn ($status) => $status->value, SponsorshipStatus::cases()))],
        ]);

        $updated = DB::transaction(function () use ($request, $sponsorshipRequest, $data, $notifications): bool {
            $locked = SponsorshipRequest::query()->lockForUpdate()->findOrFail($sponsorshipRequest->id);
            Gate::authorize('updateStatus', $locked);

            $from = $locked->status;
            $to = SponsorshipStatus::from($data['status']);

            if ($from === $to) {
                return false;
            }

            $locked->update([
                'status' => $to,
                'status_updated_by' => $request->user()->id,
                'status_updated_at' => now(),
            ]);

            $locked->activities()->create([
                'user_id' => $request->user()->id,
                'activity_type' => 'status',
                'from_status' => $from->value,
                'to_status' => $to->value,
            ]);

            DB::afterCommit(fn () => $notifications->statusChanged($locked->fresh()));

            return true;
        });

        return back()->with('status', $updated
            ? 'Le statut a été mis à jour et l’Exposant en a été informé.'
            : 'Cette demande possède déjà ce statut.');
    }

    public function addNote(Request $request, SponsorshipRequest $sponsorshipRequest): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:4000'],
        ]);

        DB::transaction(function () use ($request, $sponsorshipRequest, $data): void {
            $locked = SponsorshipRequest::query()->lockForUpdate()->findOrFail($sponsorshipRequest->id);
            Gate::authorize('addNote', $locked);

            $locked->activities()->create([
                'user_id' => $request->user()->id,
                'activity_type' => 'note',
                'body' => trim($data['body']),
            ]);
        });

        return back()->with('status', 'La note de suivi interne a été enregistrée.');
    }
}
