<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCateringSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAdministratorPermissions();
    }

    public function rules(): array
    {
        return [
            'minimum_lead_days' => ['required', 'integer', 'min:0', 'max:365'],
            'salon_starts_on' => ['required', 'date_format:Y-m-d'],
            'salon_ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:salon_starts_on'],
            'cutoff_time' => ['nullable', 'date_format:H:i'],
        ];
    }
}
