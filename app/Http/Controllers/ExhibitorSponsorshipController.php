<?php

namespace App\Http\Controllers;

use App\Enums\SponsorshipStatus;
use App\Http\Requests\StoreSponsorshipRequestForm;
use App\Models\Exhibitor;
use App\Models\SponsorshipRequest;
use App\Models\SponsorshipRequestActivity;
use App\Services\SponsorshipNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExhibitorSponsorshipController extends Controller
{
    public function index(Request $request): View
    {
        $exhibitor = $request->user()->exhibitorProfile()->firstOrFail();
        Gate::authorize('create', [SponsorshipRequest::class, $exhibitor]);

        $requests = $exhibitor->sponsorshipRequests()
            ->with('statusUpdater:id,name')
            ->latest('id')
            ->paginate(8);

        return view('exhibitor.sponsorship.index', [
            'user' => $request->user(),
            'exhibitor' => $exhibitor,
            'requests' => $requests,
        ]);
    }

    public function store(
        StoreSponsorshipRequestForm $request,
        SponsorshipNotificationService $notifications
    ): RedirectResponse {
        $data = $request->validated();
        $user = $request->user();

        $sponsorshipRequest = DB::transaction(function () use ($user, $data): SponsorshipRequest {
            $exhibitor = Exhibitor::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('create', [SponsorshipRequest::class, $exhibitor]);

            if ($exhibitor->is_sponsor) {
                throw ValidationException::withMessages([
                    'sponsorship' => 'Votre entreprise est déjà sponsor de REFRIGAIR EXPO 2027.',
                ]);
            }

            $pendingExists = SponsorshipRequest::query()
                ->where('exhibitor_id', $exhibitor->id)
                ->where('status', SponsorshipStatus::Pending->value)
                ->lockForUpdate()
                ->exists();

            if ($pendingExists) {
                throw ValidationException::withMessages([
                    'sponsorship' => 'Une demande de sponsoring est déjà en attente. Vous pourrez en envoyer une nouvelle après son traitement.',
                ]);
            }

            $created = $exhibitor->sponsorshipRequests()->create([
                'commercial_id' => $exhibitor->commercial_id,
                'company_name' => $exhibitor->company_name,
                'company_logo' => $exhibitor->logo,
                'contact_name' => $data['contact_name'],
                'contact_email' => $data['contact_email'],
                'contact_phone' => $data['contact_phone'] ?? null,
                'sponsorship_type' => $data['sponsorship_type'],
                'type_detail' => $data['type_detail'] ?? null,
                'budget_amount' => $data['budget_amount'] ?? null,
                'budget_currency' => $data['budget_currency'] ?? null,
                'message' => $data['message'],
                'status' => SponsorshipStatus::Pending,
                'status_updated_by' => $user->id,
                'status_updated_at' => now(),
            ]);

            $created->activities()->create([
                'user_id' => $user->id,
                'activity_type' => 'submitted',
                'to_status' => SponsorshipStatus::Pending->value,
                'body' => 'Demande transmise par l’Exposant.',
            ]);

            return $created;
        });

        DB::afterCommit(fn () => $notifications->requestSubmitted($sponsorshipRequest));

        return redirect()
            ->route('exhibitor.sponsorship.show', $sponsorshipRequest)
            ->with('status', 'Votre demande de sponsoring a bien été envoyée. Vous pourrez suivre son traitement ici.');
    }

    public function show(Request $request, SponsorshipRequest $sponsorshipRequest): View
    {
        Gate::authorize('view', $sponsorshipRequest);

        $sponsorshipRequest->load([
            'commercial:id,name,email,phone',
            'statusUpdater:id,name',
            'activities' => fn ($query) => $query
                ->whereIn('activity_type', ['submitted', 'status'])
                ->with('user:id,name')
                ->latest('id'),
        ]);

        return view('exhibitor.sponsorship.show', [
            'user' => $request->user(),
            'exhibitor' => $request->user()->exhibitorProfile()->firstOrFail(),
            'sponsorshipRequest' => $sponsorshipRequest,
        ]);
    }
}
