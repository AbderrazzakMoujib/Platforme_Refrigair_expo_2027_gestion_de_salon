<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BadgeCheckIn extends Model
{
    protected $fillable = [
        'badge_id',
        'badge_api_client_id',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function apiClient(): BelongsTo
    {
        return $this->belongsTo(
            BadgeApiClient::class,
            'badge_api_client_id'
        );
    }
}
