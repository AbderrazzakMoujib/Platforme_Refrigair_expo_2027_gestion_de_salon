<?php

namespace App\Models;

use App\Enums\PaymentDeclarationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentDeclaration extends Model
{
    protected $fillable = [
        'invoice_id', 'order_id', 'exhibitor_id', 'declared_by', 'transfer_date', 'bank_reference',
        'proof_path', 'proof_original_name', 'status', 'finance_comment', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'status' => PaymentDeclarationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function declarant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declared_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentDeclarationEvent::class)->orderBy('created_at')->orderBy('id');
    }
}
