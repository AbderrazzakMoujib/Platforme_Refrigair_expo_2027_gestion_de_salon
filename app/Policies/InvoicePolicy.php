<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->is_active && (
            $user->hasAdministratorPermissions()
            || $user->role?->value === 'finance'
            || ($user->role?->value === 'exposant' && $invoice->order?->exhibitor?->user_id === $user->id)
        );
    }

    public function manage(User $user, Invoice $invoice): bool
    {
        return $user->is_active && ($user->hasAdministratorPermissions() || $user->role?->value === 'finance');
    }

    public function download(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice)
            && in_array($invoice->status, [InvoiceStatus::Issued], true)
            && $invoice->sentDocuments()->exists();
    }
}
