<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ProgrammeDocument;
use App\Models\User;

/**
 * Programme : seul le Responsable Conférences dépose, modifie et publie.
 * L'exposant ne voit que les documents publiés.
 */
class ProgrammeDocumentPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === UserRole::ResponsableConferences && $user->is_active;
    }

    public function update(User $user, ProgrammeDocument $document): bool
    {
        return $this->manage($user);
    }

    /** Consultation / téléchargement par un exposant : document publié uniquement. */
    public function view(User $user, ProgrammeDocument $document): bool
    {
        if ($this->manage($user)) {
            return true;
        }

        return $user->role === UserRole::Exposant
            && $user->is_active
            && $document->isPublie();
    }
}
