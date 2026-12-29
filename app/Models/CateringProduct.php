<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class CateringProduct extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'composition', 'category', 'kind',
        'price_mad', 'price_eur', 'price_basis_mad', 'price_basis_eur',
        'is_active', 'is_available', 'image_path',
    ];

    protected function casts(): array
    {
        return [
            'price_mad' => 'decimal:2',
            'price_eur' => 'decimal:2',
            'is_active' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function scopeOrderable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_available', true);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(CateringOrderItem::class);
    }

    /** Prefer an Admin-uploaded image, then the packaged default for known products. */
    public function getDisplayImageUrlAttribute(): ?string
    {
        if (filled($this->image_path)) {
            if (str_starts_with($this->image_path, 'assets/') && is_file(public_path($this->image_path))) {
                return asset($this->image_path);
            }

            if (Storage::disk('public')->exists($this->image_path)) {
                return Storage::disk('public')->url($this->image_path);
            }
        }

        $path = match ($this->code) {
            'BOX-LUNCH-CLASSIC' => 'assets/catering/images/box-dejeuner-classique.webp',
            'BOX-LUNCH-PREMIUM' => 'assets/catering/images/box-dejeuner-premium.webp',
            'PACK-BREAKFAST' => 'assets/catering/images/pack-petit-dejeuner.webp',
            'COCKTAIL-NETWORKING' => 'assets/catering/images/cocktail-networking.webp',
            default => null,
        };

        return $path && is_file(public_path($path)) ? asset($path) : null;
    }

    /** Choice categories supplied by the published product brief; no dish options are fabricated. */
    public function compositionChoiceGroups(): array
    {
        return match ($this->code) {
            'BOX-LUNCH-CLASSIC' => [
                'sandwich' => 'Sandwich', 'salade' => 'Salade', 'boisson' => 'Boisson',
            ],
            'BOX-LUNCH-PREMIUM' => [
                'sandwich' => 'Sandwich', 'salade' => 'Salade', 'boisson' => 'Boisson',
                'boisson_chaude' => 'Boisson chaude', 'mini_gourmandise' => 'Mini gourmandise',
            ],
            'PACK-BREAKFAST' => [],
            default => [],
        };
    }

    /** @return array<string, list<string>> */
    public function compositionChoiceOptions(): array
    {
        return match ($this->code) {
            'BOX-LUNCH-CLASSIC' => [
                'sandwich' => ['Océan Fraicheur', 'Parisien Savoureux', 'Poulet Méditerranéen'],
                'salade' => ['Salade Fraicheur', 'Salade parmentière', 'Salade Ebly'],
                'boisson' => ['Eau', 'Soda'],
            ],
            'BOX-LUNCH-PREMIUM' => [
                'sandwich' => ['Océan Fraicheur', 'Parisien Savoureux', 'Poulet Méditerranéen'],
                'salade' => ['Salade Fraicheur', 'Salade parmentière', 'Salade Ebly'],
                'boisson' => ['Eau', 'Soda'],
                'boisson_chaude' => ['Nespresso', 'Thé à la menthe'],
                'mini_gourmandise' => ['Muffin chocolat', 'Muffin nature'],
            ],
            default => [],
        };
    }

    /** @return list<string> */
    public function fixedCompositionLines(): array
    {
        return match ($this->code) {
            'BOX-LUNCH-CLASSIC', 'BOX-LUNCH-PREMIUM' => ['1 dessert inclus'],
            'PACK-BREAKFAST' => [
                '1 boisson chaude incluse',
                '1 jus frais inclus',
                'Assortiment de viennoiseries inclus',
            ],
            default => [],
        };
    }

    public function hasUnconfiguredCompositionChoices(): bool
    {
        foreach ($this->compositionChoiceOptions() as $options) {
            if ($options === []) {
                return true;
            }
        }

        return false;
    }
}
