<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExhibitorCatalogProfile extends Model
{
    protected $fillable = [
        'exhibitor_id',
        'company_description',
        'website',
        'email',
        'phone',
        'company_address',
        'manager_name',
        'manager_function',
        'manager_phone',
        'logo_path',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function scopeComplete(Builder $query): Builder
    {
        foreach ([
            'phone',
            'company_address',
            'manager_name',
            'manager_function',
            'manager_phone',
            'email',
            'company_description',
            'logo_path',
        ] as $field) {
            $column = $query->getModel()->qualifyColumn($field);
            $query->whereNotNull($column)
                ->where($column, '!=', '')
                ->whereRaw('TRIM('.$column.') <> ?', ['']);
        }

        $driver = $query->getConnection()->getDriverName();
        $lengthFunction = $driver === 'mysql' ? 'CHAR_LENGTH' : 'LENGTH';
        $description = $query->getModel()->qualifyColumn('company_description');

        return $query
            ->where('status', 'completed')
            ->whereRaw($lengthFunction.'('.$description.') <= ?', [400]);
    }

    public function scopeIncomplete(Builder $query): Builder
    {
        $id = $query->getModel()->qualifyColumn('id');

        return $query->whereNotIn($id, self::query()->complete()->select('id'));
    }

    public function getHasRequiredInformationAttribute(): bool
    {
        foreach ([
            $this->phone,
            $this->company_address,
            $this->manager_name,
            $this->manager_function,
            $this->manager_phone,
            $this->email,
            $this->company_description,
            $this->logo_path,
        ] as $value) {
            if (blank($value)) {
                return false;
            }
        }

        return mb_strlen($this->company_description) <= 400;
    }

    public function getIsCompleteAttribute(): bool
    {
        return $this->status === 'completed' && $this->has_required_information;
    }

    public function getComputedStatusAttribute(): string
    {
        return $this->is_complete ? 'completed' : 'draft';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->computed_status) {
            'completed' => 'Complétée',
            default => 'Brouillon',
        };
    }
}
