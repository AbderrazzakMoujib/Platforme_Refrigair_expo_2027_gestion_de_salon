<?php

namespace App\Models;

use App\Enums\SpaceType;
use App\Support\SlotCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Space extends Model
{
    protected $fillable = [
        'name',
        'type',
        'capacity',
        'price_excl_tax',
        'price_updated_by',
        'price_mad',
        'price_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => SpaceType::class,
            'capacity' => 'integer',
            'price_excl_tax' => 'decimal:2',
            'price_updated_at' => 'datetime',
            'price_mad' => 'decimal:2',
        ];
    }

    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class);
    }

    /** Dernier utilisateur ayant modifié le tarif. */
    public function priceUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'price_updated_by');
    }

    /** Tarif HT actuel de l'espace (valeur par défaut du catalogue si non défini). */
    public function currentPrice(): float
    {
        if ($this->price_excl_tax !== null) {
            return (float) $this->price_excl_tax;
        }

        return (float) ($this->type === SpaceType::Conference
            ? SlotCatalog::CONFERENCE_PRICE
            : SlotCatalog::LOUNGE_PRICE);
    }

    /** Retourne uniquement le tarif réellement configuré pour cette devise. */
    public function priceForCurrency(string $currency): ?string
    {
        return match ($currency) {
            'MAD' => $this->price_mad,
            'EUR' => $this->price_excl_tax,
            default => null,
        };
    }

    /**
     * Tarifs HT actuels par type d'espace : source unique pour les pages et le PDF.
     *
     * @return array{conference: float, lounge: float}
     */
    public static function currentPrices(): array
    {
        $prices = [
            SpaceType::Conference->value => (float) SlotCatalog::CONFERENCE_PRICE,
            SpaceType::Lounge->value => (float) SlotCatalog::LOUNGE_PRICE,
        ];

        foreach (static::query()->get(['id', 'type', 'price_excl_tax']) as $space) {
            $prices[$space->type->value] = $space->currentPrice();
        }

        return $prices;
    }

    /** Montant formaté à la française, ex. « 1 500 € ». */
    public static function formatPrice(float $amount): string
    {
        $decimals = floor($amount) == $amount ? 0 : 2;

        return number_format($amount, $decimals, ',', ' ').' €';
    }
}
