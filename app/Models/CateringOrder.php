<?php

namespace App\Models;

use App\Enums\CateringOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CateringOrder extends Model
{
    protected $fillable = [
        'reference', 'idempotency_key', 'exhibitor_id', 'commercial_id', 'exhibitor_company_snapshot',
        'commercial_name_snapshot', 'consumption_date', 'pickup_name', 'pickup_phone',
        'stand_number', 'status', 'total_reference', 'currency',
    ];

    protected function casts(): array
    {
        return [
            'consumption_date' => 'date',
            'status' => CateringOrderStatus::class,
            'total_reference' => 'decimal:2',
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

    public function items(): HasMany
    {
        return $this->hasMany(CateringOrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CateringOrderEvent::class)->latest('id');
    }
}
