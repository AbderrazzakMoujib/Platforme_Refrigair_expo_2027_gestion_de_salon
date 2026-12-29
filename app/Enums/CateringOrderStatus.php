<?php

namespace App\Enums;

enum CateringOrderStatus: string
{
    case Registered = 'registered';
    case ToProcess = 'to_process';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Prepared = 'prepared';
    case Delivered = 'delivered';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Enregistrée',
            self::ToProcess => 'À traiter',
            self::Confirmed => 'Confirmée',
            self::Cancelled => 'Annulée',
            self::Prepared => 'Préparée',
            self::Delivered => 'Remise',
        };
    }

    /** @return list<self> */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Registered => [self::ToProcess, self::Cancelled],
            self::ToProcess => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Prepared, self::Cancelled],
            self::Prepared => [self::Delivered],
            self::Cancelled, self::Delivered => [],
        };
    }
}
