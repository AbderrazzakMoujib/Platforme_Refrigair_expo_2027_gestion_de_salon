<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteDocument extends Model
{
    protected $fillable = ['version', 'storage_path', 'original_name', 'sha256', 'uploaded_by', 'sent_by', 'sent_at'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'sent_at' => 'datetime'];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
