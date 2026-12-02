<?php

namespace App\Enums;

/** Un seul document publié par type ; les anciennes versions repassent en brouillon. */
enum ProgrammeStatut: string
{
    case Brouillon = 'brouillon';
    case Publie = 'publie';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Publie => 'Publié',
        };
    }

    public function pillClasses(): string
    {
        return match ($this) {
            self::Brouillon => 'bg-slate-100 text-slate-700',
            self::Publie => 'bg-emerald-100 text-emerald-700',
        };
    }
}
