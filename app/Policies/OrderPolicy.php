<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\EquipmentRequest;
use App\Models\Order;
use App\Models\Slot;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, [UserRole::Admin, UserRole::Exposant], true);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->is_active && ($user->role === UserRole::Admin
            || ($user->role === UserRole::Exposant && $order->exhibitor?->user_id === $user->id));
    }

    public function requestQuoteForSlot(User $user, Slot $slot): bool
    {
        return $user->is_active
            && $user->role === UserRole::Exposant
            && $slot->exhibitor_id !== null
            && $slot->status?->value === 'reserved'
            && $user->exhibitorProfile()->whereKey($slot->exhibitor_id)->exists();
    }

    public function requestQuoteForEquipment(User $user, EquipmentRequest $request): bool
    {
        return $user->is_active
            && $user->role === UserRole::Exposant
            && $request->status === 'approved'
            && $user->exhibitorProfile()->whereKey($request->exhibitor_id)->exists();
    }

    public function manage(User $user, Order $order): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }

    public function requestQuote(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::Exposant;
    }
}
