<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CateringSetting extends Model
{
    protected $fillable = ['minimum_lead_days', 'salon_starts_on', 'salon_ends_on', 'cutoff_time', 'timezone'];

    protected function casts(): array
    {
        return ['minimum_lead_days' => 'integer', 'salon_starts_on' => 'date', 'salon_ends_on' => 'date'];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'minimum_lead_days' => 3,
            'salon_starts_on' => '2027-02-02',
            'salon_ends_on' => '2027-02-04',
            'cutoff_time' => null,
            'timezone' => 'Africa/Casablanca',
        ]);
    }
}
