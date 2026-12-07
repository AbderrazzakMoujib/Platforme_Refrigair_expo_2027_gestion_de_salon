<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SponsorshipStatus;
use App\Http\Controllers\Controller;
use App\Models\SponsorshipRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SponsorshipRequestController extends Controller
{
    private function layoutData(Request $request): array
    {
        return [
            'admin' => $request->user(),
            'adminInitials' => $request->user()->initials,
        ];
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SponsorshipRequest::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_map(fn ($status) => $status->value, SponsorshipStatus::cases()))],
            'commercial_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'commercial')],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = SponsorshipRequest::query()
            ->with(['exhibitor:id,company_name,commercial_id', 'commercial:id,name'])
            ->withCount('activities')
            ->when($filters['status'] ?? null, fn ($builder, $status) => $builder->where('status', $status))
            ->when($filters['commercial_id'] ?? null, fn ($builder, $id) => $builder->where('commercial_id', $id))
            ->when($filters['search'] ?? null, function ($builder, $search): void {
                $builder->where(function ($where) use ($search): void {
                    $where->where('company_name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%");
                });
            });

        return view('admin.sponsorship.index', [
            ...$this->layoutData($request),
            'requests' => $query->latest('id')->paginate(20)->withQueryString(),
            'filters' => $filters,
            'statuses' => SponsorshipStatus::cases(),
            'commercials' => User::query()->where('role', 'commercial')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, SponsorshipRequest $sponsorshipRequest): View
    {
        Gate::authorize('view', $sponsorshipRequest);
        $sponsorshipRequest->load([
            'exhibitor:id,company_name,logo,commercial_id',
            'commercial:id,name,email,phone',
            'statusUpdater:id,name',
            'activities.user:id,name',
        ]);

        return view('admin.sponsorship.show', [
            ...$this->layoutData($request),
            'sponsorshipRequest' => $sponsorshipRequest,
        ]);
    }
}
