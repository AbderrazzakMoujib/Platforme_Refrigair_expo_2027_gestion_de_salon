<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'email',
    'phone',
    'password',
    'role',
    'is_active',
    'profile_photo',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function exhibitors(): HasMany
    {
        return $this->hasMany(
            Exhibitor::class,
            'commercial_id'
        );
    }

    public function exhibitorProfile(): HasOne
    {
        return $this->hasOne(Exhibitor::class);
    }

    public function orders(): HasManyThrough
    {
        return $this->hasManyThrough(Order::class, Exhibitor::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(CommercialInvitation::class);
    }

    public function latestInvitation(): HasOne
    {
        return $this->hasOne(CommercialInvitation::class)->latestOfMany();
    }

    public function latestSentInvitation(): HasOne
    {
        return $this->hasOne(CommercialInvitation::class)
            ->whereNotNull('sent_at')
            ->latestOfMany('sent_at');
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->profile_photo
            ? Storage::disk('public')->url($this->profile_photo)
            : null;
    }

    public function getInitialsAttribute(): string
    {
        return collect(
            preg_split('/\s+/', trim($this->name))
        )
            ->filter()
            ->take(2)
            ->map(
                fn (string $part) =>
                    mb_strtoupper(mb_substr($part, 0, 1))
            )
            ->implode('') ?: 'U';
    }

    public function hasAdministratorPermissions(): bool
    {
        return $this->is_active
            && in_array($this->role, [UserRole::Admin, UserRole::ResponsableTechnique], true);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }
}
