<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    protected $fillable = [
        'order_id', 'status', 'amount_ht', 'tax_rate', 'tax_amount', 'amount_ttc', 'currency', 'accepted_document_id',
        'issued_by', 'issued_at', 'accepted_at', 'refused_at', 'decided_by', 'decided_at', 'decision_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'amount_ht' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'amount_ttc' => 'decimal:2',
            'issued_at' => 'datetime',
            'accepted_at' => 'datetime',
            'refused_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(QuoteDocument::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(QuoteEvent::class);
    }

    public function sentDocuments(): HasMany
    {
        return $this->documents()->whereNotNull('sent_at');
    }

    public function acceptedDocument(): BelongsTo
    {
        return $this->belongsTo(QuoteDocument::class, 'accepted_document_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(QuoteMessage::class);
    }

    public function latestSentDocument(): ?QuoteDocument
    {
        return $this->sentDocuments()->latest('sent_at')->first();
    }
}

