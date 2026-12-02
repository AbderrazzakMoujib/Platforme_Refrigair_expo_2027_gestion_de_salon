<?php

namespace App\Enums;

/** Espace / nature d'une session du programme. */
enum ProgrammeEspace: string
{
    case SalleConference = 'salle_conference';
    case Lounge = 'lounge';
    case Panel = 'panel';
    case Ceremonie = 'ceremonie';
    case Pause = 'pause';

    public function label(): string
    {
        return match ($this) {
            self::SalleConference => 'Salle de conférence',
            self::Lounge => 'Lounge des technologies',
            self::Panel => 'Panel',
            self::Ceremonie => 'Cérémonie',
            self::Pause => 'Pause',
        };
    }

    /** Pauses et cérémonies : lignes grisées dans la timeline. */
    public function isInterlude(): bool
    {
        return in_array($this, [self::Pause, self::Ceremonie], true);
    }

    /** Créneaux exposants : leurs statuts viennent du planning en direct. */
    public function isExhibitorSlot(): bool
    {
        return in_array($this, [self::SalleConference, self::Lounge], true);
    }
}
