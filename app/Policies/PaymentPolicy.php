<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $user->is_active && ($user->hasAdministratorPermissions()
            || ($user->role === UserRole::Exposant && $payment->order?->exhibitor?->user_id === $user->id));
    }
}
