<?php

namespace App\Policies;

use App\Enums\SponsorshipStatus;
use App\Enums\UserRole;
use App\Models\Exhibitor;
use App\Models\SponsorshipRequest;
use App\Models\User;

class SponsorshipRequestPolicy
{
    public function create(User $user, Exhibitor $exhibitor): bool
    {
        return $user->role === UserRole::Exposant
            && $user->is_active
            && (int) $exhibitor->user_id === (int) $user->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active
            && ($user->hasAdministratorPermissions() || $user->role === UserRole::Commercial);
    }

    public function view(User $user, SponsorshipRequest $sponsorshipRequest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasAdministratorPermissions()) {
            return true;
        }

        return match ($user->role) {
            UserRole::Commercial => $sponsorshipRequest->exhibitor()
                ->where('commercial_id', $user->id)
                ->exists(),
            UserRole::Exposant => $sponsorshipRequest->exhibitor()
                ->where('user_id', $user->id)
                ->exists(),
            default => false,
        };
    }

    public function updateStatus(User $user, SponsorshipRequest $sponsorshipRequest): bool
    {
        return $user->role === UserRole::Commercial
            && $user->is_active
            && $sponsorshipRequest->exhibitor()
                ->where('commercial_id', $user->id)
                ->exists();
    }

    public function addNote(User $user, SponsorshipRequest $sponsorshipRequest): bool
    {
        return $this->updateStatus($user, $sponsorshipRequest);
    }
}
