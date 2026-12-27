<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceMailOutbox extends Model
{
    protected $table = 'finance_mail_outbox';

    protected $fillable = [
        'event_key', 'message_type', 'quote_document_id', 'invoice_document_id', 'recipient_email',
        'attempts', 'available_at', 'claimed_at', 'claim_token', 'delivered_at', 'discarded_at', 'last_error',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'available_at' => 'datetime',
            'claimed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }

    public function quoteDocument(): BelongsTo
    {
        return $this->belongsTo(QuoteDocument::class);
    }

    public function invoiceDocument(): BelongsTo
    {
        return $this->belongsTo(InvoiceDocument::class);
    }
}
