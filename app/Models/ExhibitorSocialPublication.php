<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExhibitorSocialPublication extends Model
{
    protected $fillable = [
        'logo_path',
        'logo_original_name',
        'description',
    ];

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function scopeComplete(Builder $query): Builder
    {
        return $query
            ->whereNotNull('logo_path')
            ->where('logo_path', '!=', '')
            ->whereNotNull('description')
            ->whereRaw("TRIM(description) <> ''");
    }

    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('logo_path')
                ->orWhere('logo_path', '')
                ->orWhereNull('description')
                ->orWhereRaw("TRIM(description) = ''");
        });
    }

    public function getIsCompleteAttribute(): bool
    {
        return filled($this->logo_path) && filled($this->description);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_complete ? 'Complet' : 'À compléter';
    }
}
