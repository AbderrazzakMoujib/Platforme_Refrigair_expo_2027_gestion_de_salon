<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Issued = 'issued';
    case Accepted = 'accepted';
    case Refused = 'refused';
    case RevisionRequested = 'revision_requested';
}
