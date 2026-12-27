<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentDeclarationEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['payment_declaration_id', 'actor_id', 'event', 'comment', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function declaration(): BelongsTo
    {
        return $this->belongsTo(PaymentDeclaration::class, 'payment_declaration_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
