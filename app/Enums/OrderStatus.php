<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Validated = 'validated';
    case Cancelled = 'cancelled';
}
