<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'slot_id', 'equipment_request_item_id', 'visibility_option_id', 'catering_order_item_id', 'description', 'quantity',
        'unit_price_ht', 'subtotal_ht', 'tax_rate', 'tax_amount', 'total_ttc',
        'currency', 'source_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_ht' => 'decimal:2',
            'subtotal_ht' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_ttc' => 'decimal:2',
            'source_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrderItem $item): void {
            $sourceCount = (int) ($item->slot_id !== null)
                + (int) ($item->equipment_request_item_id !== null)
                + (int) ($item->visibility_option_id !== null)
                + (int) ($item->catering_order_item_id !== null);

            if ($sourceCount !== 1) {
                throw new \LogicException('An order item must reference exactly one supported source.');
            }

            $orderCurrency = $item->order?->currency;
            if ($orderCurrency !== null && $orderCurrency !== $item->currency) {
                throw new \LogicException('An order cannot contain lines in different currencies.');
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    public function equipmentRequestItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentRequestItem::class);
    }

    public function visibilityOption(): BelongsTo
    {
        return $this->belongsTo(VisibilityOption::class);
    }

    public function cateringOrderItem(): BelongsTo
    {
        return $this->belongsTo(CateringOrderItem::class);
    }
}
