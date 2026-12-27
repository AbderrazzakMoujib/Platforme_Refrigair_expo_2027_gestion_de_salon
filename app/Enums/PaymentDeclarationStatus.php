<?php

namespace App\Enums;

enum PaymentDeclarationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case NotFound = 'not_found';
}
