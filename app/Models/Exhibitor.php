<?php

namespace App\Models;

use App\Notifications\NewExhibitorNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class Exhibitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'rc_number',
        'contact_name',
        'email',
        'phone',
        'stand_number',
        'stand_type',
        'allow_equipment_access',
        'area_sqm',
        'authorized_badges',
        'parking_badges_count',
        'country_code',
        'logo',
        'is_sponsor',
    ];

    protected function casts(): array
    {
        return [
            'area_sqm' => 'decimal:2',
            'authorized_badges' => 'integer',
            'parking_badges_count' => 'integer',
            'is_sponsor' => 'boolean',
            'allow_equipment_access' => 'boolean',
        ];
    }

    /** Whether this exhibitor may browse or request stand equipment. */
    public function canAccessStandEquipmentModules(): bool
    {
        // Keep the historical behavior for rows created before this field existed.
        $standType = $this->stand_type ?: 'equipe';

        return $standType === 'equipe'
            || ($standType === 'nu' && (bool) $this->allow_equipment_access);
    }

    protected static function booted(): void
    {
        static::created(function (Exhibitor $exhibitor): void {
            $admins = User::query()
                ->whereIn('role', ['admin', 'responsable_technique'])
                ->where('is_active', true)
                ->get();

            Notification::send(
                $admins,
                new NewExhibitorNotification($exhibitor)
            );
        });
    }

    public function commercial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commercial_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function catalogProfile(): HasOne
    {
        return $this->hasOne(ExhibitorCatalogProfile::class);
    }

    public function socialPublication(): HasOne
    {
        return $this->hasOne(ExhibitorSocialPublication::class);
    }

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cateringOrders(): HasMany
    {
        return $this->hasMany(CateringOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasManyThrough(Invoice::class, Order::class);
    }

    public function equipmentRequests(): HasMany
    {
        return $this->hasMany(EquipmentRequest::class);
    }

    /** Créneaux de conférence / lounge attribués à l'exposant. */
    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class);
    }

    public function slotRequests(): HasMany
    {
        return $this->hasMany(SlotRequest::class);
    }

    public function sponsorshipRequests(): HasMany
    {
        return $this->hasMany(SponsorshipRequest::class);
    }

    public function countryChanges(): HasMany
    {
        return $this->hasMany(ExhibitorCountryChange::class)->latest('id');
    }

    /** The tariff country is fixed once any priced request or quote exists. */
    public function hasPricingActivity(): bool
    {
        return $this->orders()->exists()
            || $this->equipmentRequests()->exists()
            || $this->slotRequests()->where('status', \App\Enums\SlotRequestStatus::Accepted->value)->exists();
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo
            ? Storage::disk('public')->url($this->logo)
            : null;
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(
            mb_substr(trim($this->company_name ?? ''), 0, 2)
        ) ?: 'EX';
    }
}
