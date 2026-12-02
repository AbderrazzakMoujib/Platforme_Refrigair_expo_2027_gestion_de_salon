<?php

namespace App\Models;

use App\Enums\ProgrammeStatut;
use App\Enums\ProgrammeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeDocument extends Model
{
    protected $fillable = [
        'type',
        'titre',
        'fichier_pdf',
        'fichier_nom_original',
        'statut',
        'uploaded_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProgrammeType::class,
            'statut' => ProgrammeStatut::class,
            'published_at' => 'datetime',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ProgrammeSession::class)->orderBy('jour')->orderBy('ordre');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopePublie(Builder $query): Builder
    {
        return $query->where('statut', ProgrammeStatut::Publie->value);
    }

    public function isPublie(): bool
    {
        return $this->statut === ProgrammeStatut::Publie;
    }

    /** Nom du fichier proposé au téléchargement. */
    public function downloadName(): string
    {
        return 'programme-'.str_replace('_', '-', $this->type->value).'-refrigair-expo-2027.pdf';
    }
}
