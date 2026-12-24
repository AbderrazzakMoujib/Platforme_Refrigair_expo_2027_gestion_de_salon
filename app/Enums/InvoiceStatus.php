<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Issued = 'issued';
    case Refused = 'refused';
}
