<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExhibitorCountryChange extends Model
{
    protected $fillable = [
        'old_country_code',
        'new_country_code',
        'changed_by',
        'changed_by_name',
        'reason',
        'created_at',
    ];

    public $timestamps = false;

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
