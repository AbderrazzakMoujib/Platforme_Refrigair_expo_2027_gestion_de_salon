<?php

namespace App\Models;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeSession extends Model
{
    protected $fillable = [
        'programme_document_id',
        'espace',
        'jour',
        'heure_debut',
        'heure_fin',
        'code',
        'intitule',
        'theme',
        'details',
        'statut',
        'ordre',
    ];

    protected function casts(): array
    {
        return [
            'espace' => ProgrammeEspace::class,
            'statut' => ProgrammeSessionStatut::class,
            'jour' => 'date',
            'ordre' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProgrammeDocument::class, 'programme_document_id');
    }

    /** « 10h30 – 11h30 ». */
    public function getHoraireAttribute(): string
    {
        $format = fn (?string $time) => $time ? str_replace(':', 'h', substr($time, 0, 5)) : null;

        return collect([$format($this->heure_debut), $format($this->heure_fin)])->filter()->implode(' – ');
    }
}
