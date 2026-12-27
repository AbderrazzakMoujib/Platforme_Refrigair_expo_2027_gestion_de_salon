<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    protected $fillable = [
        'order_id', 'quote_id', 'invoice_number', 'status', 'amount_ht', 'tax_rate',
        'tax_amount', 'amount_ttc', 'currency', 'issued_at', 'due_at', 'issued_by',
        'decided_by', 'decided_at', 'decision_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'amount_ht' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'amount_ttc' => 'decimal:2',
            'issued_at' => 'datetime',
            'due_at' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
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
        return $this->hasMany(InvoiceDocument::class);
    }

    public function sentDocuments(): HasMany
    {
        return $this->documents()->whereNotNull('sent_at');
    }

    public function events(): HasMany
    {
        return $this->hasMany(InvoiceEvent::class);
    }

    public function paymentDeclarations(): HasMany
    {
        return $this->hasMany(PaymentDeclaration::class);
    }

    public function latestPaymentDeclaration(): HasOne
    {
        return $this->hasOne(PaymentDeclaration::class)->latestOfMany();
    }

    public function latestSentDocument(): ?InvoiceDocument
    {
        return $this->sentDocuments()->latest('sent_at')->first();
    }
}
