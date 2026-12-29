<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CateringOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'catering_order_id', 'catering_product_id', 'product_name_snapshot',
        'composition_snapshot', 'options_snapshot', 'quantity', 'unit_price',
        'line_total', 'currency', 'price_basis', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'options_snapshot' => 'array',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CateringOrder::class, 'catering_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CateringProduct::class, 'catering_product_id');
    }

    public function financeOrderItem(): HasOne
    {
        return $this->hasOne(OrderItem::class, 'catering_order_item_id');
    }
}
