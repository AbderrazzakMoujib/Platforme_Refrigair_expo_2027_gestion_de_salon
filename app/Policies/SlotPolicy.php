<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Slot;
use App\Models\User;

/**
 * Le commercial gère l'ensemble du module (planning, statuts, demandes).
 * L'admin consulte le planning et les exports, sans rien modifier.
 * L'exposant n'accède qu'à ses propres créneaux.
 */
class SlotPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === UserRole::Commercial && $user->is_active;
    }

    /** Consultation : planning, titulaires, CA et exports. */
    public function view(User $user): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Admin, UserRole::Commercial, UserRole::ResponsableConferences, UserRole::ResponsableTechnique], true);
    }

    public function update(User $user, Slot $slot): bool
    {
        if ($user->role === UserRole::ResponsableConferences) {
            return $user->is_active;
        }

        if ($user->role !== UserRole::Commercial || ! $user->is_active || ! $slot->status->isTaken()) {
            return false;
        }

        return $this->slotCommercialId($slot) === $user->id;
    }

    public function reserve(User $user): bool
    {
        return $user->role === UserRole::ResponsableConferences && $user->is_active;
    }

    /** Modifier le tarif HT d'un espace (conférence / lounge). */
    public function updatePrice(User $user): bool
    {
        return ($user->hasAdministratorPermissions() || $user->role === UserRole::ResponsableConferences) && $user->is_active;
    }

    /**
     * Modifier les informations d'une réservation gérée par le responsable :
     * réservation manuelle OU réservation déjà validée (demande acceptée),
     * qui reste modifiable après validation.
     * Une réservation créée directement par un commercial reste gérée par ce commercial.
     */
    public function editReservation(User $user, Slot $slot): bool
    {
        if ($user->role !== UserRole::ResponsableConferences || ! $user->is_active || ! $slot->status->isTaken()) {
            return false;
        }

        return $slot->commercial_id === null || $this->isValidated($slot);
    }

    /** Le créneau est attribué par une demande acceptée (réservation validée). */
    private function isValidated(Slot $slot): bool
    {
        return \App\Models\SlotRequest::query()
            ->where('assigned_slot_id', $slot->id)
            ->where('status', \App\Enums\SlotRequestStatus::Accepted->value)
            ->exists();
    }

    /** Réservation créée par le responsable, hors demande acceptée ou réservation commerciale. */
    public function manageManualReservation(User $user, Slot $slot): bool
    {
        return $user->role === UserRole::ResponsableConferences
            && $user->is_active
            && $slot->status->isTaken()
            && $slot->commercial_id === null
            && ! \App\Models\SlotRequest::query()
                ->where('assigned_slot_id', $slot->id)
                ->where('status', \App\Enums\SlotRequestStatus::Accepted->value)
                ->exists();
    }

    /**
     * Envoi du support, une fois le créneau confirmé :
     * par le titulaire exposant, ou par le commercial à sa place
     * (exposant qui n'y arrive pas, ou titulaire non exposant).
     */
    public function uploadSupport(User $user, Slot $slot): bool
    {
        return $slot->status->isSold()
            && ($this->commercialCanAccess($user, $slot) || $this->ownsSlot($user, $slot));
    }

    public function downloadSupport(User $user, Slot $slot): bool
    {
        if ($slot->support_path === null) {
            return false;
        }

        return ($user->hasAdministratorPermissions() || $user->role === UserRole::ResponsableConferences)
            ? $this->view($user)
            : ($this->commercialCanAccess($user, $slot) || $this->ownsSlot($user, $slot));
    }

    private function commercialCanAccess(User $user, Slot $slot): bool
    {
        return $this->manage($user)
            && $this->slotCommercialId($slot) === $user->id;
    }

    private function slotCommercialId(Slot $slot): ?int
    {
        if ($slot->exhibitor_id !== null) {
            return $slot->exhibitor?->commercial_id;
        }

        return $slot->commercial_id === null ? null : (int) $slot->commercial_id;
    }

    private function ownsSlot(User $user, Slot $slot): bool
    {
        return $user->role === UserRole::Exposant
            && $slot->exhibitor_id !== null
            && $user->exhibitorProfile()->whereKey($slot->exhibitor_id)->exists();
    }
}
