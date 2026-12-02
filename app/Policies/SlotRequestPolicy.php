<?php

namespace App\Policies;

use App\Enums\SlotRequestStatus;
use App\Enums\UserRole;
use App\Models\SlotRequest;
use App\Models\User;
use App\Models\Exhibitor;

class SlotRequestPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Exposant
            && $user->is_active
            && $user->exhibitorProfile()->exists();
    }

    public function createFor(User $user, Exhibitor $exhibitor): bool
    {
        return $user->role === UserRole::Commercial
            && $user->is_active
            && (int) $exhibitor->commercial_id === (int) $user->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Commercial, UserRole::ResponsableConferences, UserRole::ResponsableTechnique], true);
    }

    /** Accepter / refuser : réservé au commercial, demande encore en attente. */
    public function process(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::ResponsableConferences
            && $user->is_active
            && $slotRequest->status === SlotRequestStatus::Pending;
    }

    /**
     * Le responsable annule une demande en attente ou une réservation acceptée.
     * Une demande refusée ou déjà annulée est close : rien à annuler.
     */
    public function cancel(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::ResponsableConferences
            && $user->is_active
            && in_array($slotRequest->status, [SlotRequestStatus::Pending, SlotRequestStatus::Accepted], true);
    }

    /** L'exposant peut annuler sa propre demande tant qu'elle n'a pas été traitée. */
    public function cancelOwn(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::Exposant
            && $user->is_active
            && $slotRequest->status === SlotRequestStatus::Pending
            && $user->exhibitorProfile()->whereKey($slotRequest->exhibitor_id)->exists();
    }

    /** Réservation déjà acceptée : l'exposant ne peut que demander l'annulation au Responsable. */
    public function requestCancellation(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::Exposant
            && $user->is_active
            && $slotRequest->status === SlotRequestStatus::Accepted
            && $slotRequest->cancellation_requested_at === null
            && $user->exhibitorProfile()->whereKey($slotRequest->exhibitor_id)->exists();
    }

    /** Réservation acceptée : l'exposant complète / corrige le titre, le résumé et les intervenants. */
    public function updateDetails(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::Exposant
            && $user->is_active
            && $slotRequest->status === SlotRequestStatus::Accepted
            && $slotRequest->assigned_slot_id !== null
            && $user->exhibitorProfile()->whereKey($slotRequest->exhibitor_id)->exists();
    }

    /** Le Responsable refuse une demande d'annulation : la réservation est maintenue. */
    public function declineCancellation(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::ResponsableConferences
            && $user->is_active
            && $slotRequest->hasPendingCancellation();
    }

    public function viewOwn(User $user, SlotRequest $slotRequest): bool
    {
        return $user->role === UserRole::Commercial
            && $user->is_active
            && $slotRequest->exhibitor()->where('commercial_id', $user->id)->exists();
    }
}
