<?php

namespace App\Enums;

/** Statut d'un créneau tel qu'il figure dans le programme. */
enum ProgrammeSessionStatut: string
{
    case Disponible = 'disponible';
    case Reserve = 'reserve';
    case Option = 'option';

    public function label(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Reserve => 'Réservé',
            self::Option => 'Option',
        };
    }

    /** Émeraude = disponible, gris = réservé, orange = option (couleurs de la plateforme). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Disponible => 'bg-emerald-100 text-emerald-700',
            self::Reserve => 'bg-slate-200 text-slate-700',
            self::Option => 'bg-orange-100 text-orange-700',
        };
    }

    /** Statut du programme correspondant au statut d'un créneau du planning. */
    public static function fromSlotStatus(SlotStatus $status): self
    {
        return match ($status) {
            SlotStatus::Available => self::Disponible,
            SlotStatus::Option => self::Option,
            SlotStatus::Reserved, SlotStatus::Paid => self::Reserve,
        };
    }

    /** « Disponible », « Réservé », « Reserve », « Option »… → statut. */
    public static function fromText(?string $text): ?self
    {
        $text = mb_strtolower(trim((string) $text));

        return match (true) {
            str_starts_with($text, 'dispo') => self::Disponible,
            str_starts_with($text, 'réserv'), str_starts_with($text, 'reserv') => self::Reserve,
            str_starts_with($text, 'option') => self::Option,
            default => null,
        };
    }
}
