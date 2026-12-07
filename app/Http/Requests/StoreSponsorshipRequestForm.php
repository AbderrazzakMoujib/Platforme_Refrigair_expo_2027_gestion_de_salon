<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSponsorshipRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Exposant
            && $this->user()?->is_active === true
            && $this->user()->exhibitorProfile()->exists();
    }

    public function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email:rfc', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'sponsorship_type' => ['required', Rule::in(['unspecified', 'other'])],
            'type_detail' => ['nullable', 'required_if:sponsorship_type,other', 'string', 'max:160'],
            'budget_amount' => ['nullable', 'required_with:budget_currency', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999.99'],
            'budget_currency' => ['nullable', 'required_with:budget_amount', Rule::in(['MAD', 'EUR'])],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'contact_name' => 'nom du responsable',
            'contact_email' => 'e-mail de contact',
            'contact_phone' => 'téléphone',
            'sponsorship_type' => 'type de sponsoring',
            'type_detail' => 'précision sur le sponsoring',
            'budget_amount' => 'budget indicatif',
            'budget_currency' => 'devise du budget',
            'message' => 'message / attentes',
        ];
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('budget_amount');

        if (is_string($amount)) {
            $this->merge(['budget_amount' => str_replace(',', '.', trim($amount))]);
        }
    }
}
