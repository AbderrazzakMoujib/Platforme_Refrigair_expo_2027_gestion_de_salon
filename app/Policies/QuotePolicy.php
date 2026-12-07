<?php

namespace App\Policies;

use App\Enums\QuoteStatus;
use App\Enums\UserRole;
use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    public function view(User $user, Quote $quote): bool
    {
        return $user->is_active && ($user->hasAdministratorPermissions()
            || $user->role === UserRole::Finance
            || ($user->role === UserRole::Exposant && $quote->order?->exhibitor?->user_id === $user->id));
    }

    public function manage(User $user, Quote $quote): bool
    {
        return $user->is_active && ($user->hasAdministratorPermissions() || $user->role === UserRole::Finance);
    }

    public function download(User $user, Quote $quote): bool
    {
        return $this->view($user, $quote)
            && in_array($quote->status, [QuoteStatus::Issued, QuoteStatus::RevisionRequested, QuoteStatus::Accepted], true)
            && $quote->sentDocuments()->exists();
    }
}
