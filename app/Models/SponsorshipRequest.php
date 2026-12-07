<?php

namespace App\Models;

use App\Enums\SponsorshipStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorshipRequest extends Model
{
    protected $fillable = [
        'exhibitor_id',
        'commercial_id',
        'company_name',
        'company_logo',
        'contact_name',
        'contact_email',
        'contact_phone',
        'sponsorship_type',
        'type_detail',
        'budget_amount',
        'budget_currency',
        'message',
        'status',
        'status_updated_by',
        'status_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'budget_amount' => 'decimal:2',
            'status' => SponsorshipStatus::class,
            'status_updated_at' => 'datetime',
        ];
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function commercial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commercial_id');
    }

    public function statusUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_updated_by');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(SponsorshipRequestActivity::class)->latest('id');
    }
}
