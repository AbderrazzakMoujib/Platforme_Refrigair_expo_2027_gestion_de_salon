<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorshipRequestActivity extends Model
{
    protected $fillable = [
        'sponsorship_request_id',
        'user_id',
        'activity_type',
        'from_status',
        'to_status',
        'body',
    ];

    public function sponsorshipRequest(): BelongsTo
    {
        return $this->belongsTo(SponsorshipRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
