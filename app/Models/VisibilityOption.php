<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisibilityOption extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'price_ht',
        'currency',
        'price_mad',
        'price_eur',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_ht' => 'decimal:2',
            'price_mad' => 'decimal:2',
            'price_eur' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
