<?php

namespace App\Enums;

/** Type de document « Programme » déposé par le Responsable Conférences. */
enum ProgrammeType: string
{
    case ConferencesLounge = 'conferences_lounge';
    case Scientifique = 'scientifique';

    public function label(): string
    {
        return match ($this) {
            self::ConferencesLounge => 'Conférences exposants & Lounge des technologies',
            self::Scientifique => 'Programme scientifique / panels',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::ConferencesLounge => 'Conférences & Lounge',
            self::Scientifique => 'Programme scientifique',
        };
    }
}
