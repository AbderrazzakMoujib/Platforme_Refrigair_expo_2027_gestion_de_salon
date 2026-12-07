<?php

namespace App\Enums;

enum SponsorshipStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Contacted = 'contacted';
    case Accepted = 'accepted';
    case Refused = 'refused';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::InProgress => 'En cours de traitement',
            self::Contacted => 'Contacté',
            self::Accepted => 'Accepté',
            self::Refused => 'Refusé',
        };
    }

    public function classes(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::InProgress => 'bg-blue-100 text-blue-800',
            self::Contacted => 'bg-violet-100 text-violet-800',
            self::Accepted => 'bg-emerald-100 text-emerald-800',
            self::Refused => 'bg-red-100 text-red-800',
        };
    }
}
