<?php

namespace App\Http\Requests\Slots;

use App\Models\Slot;
use Illuminate\Foundation\Http\FormRequest;


/** Tarifs marocain et international configurés par le Responsable Conférences. */
class UpdateSpacePriceForm extends FormRequest
{
    protected $errorBag = 'price';

    public function authorize(): bool
    {
        return $this->user()?->can('updatePrice', Slot::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'price_mad' => $this->normalizeAmount($this->input('price_mad')),
            'price_excl_tax' => $this->normalizeAmount($this->input('price_excl_tax')),
        ]);
    }

    public function rules(): array
    {
        $amountRules = ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'];

        return [
            'price_mad' => $amountRules,
            'price_excl_tax' => $amountRules,
        ];
    }

    public function attributes(): array
    {
        return [
            'price_mad' => 'tarif Maroc (MAD)',
            'price_excl_tax' => 'tarif international (EUR)',
        ];
    }

    public function messages(): array
    {
        return [
            'price_mad.required' => 'Renseignez le tarif Maroc en MAD.',
            'price_excl_tax.required' => 'Renseignez le tarif international en EUR.',
            'price_mad.decimal' => 'Le tarif Maroc peut contenir au maximum deux décimales.',
            'price_excl_tax.decimal' => 'Le tarif international peut contenir au maximum deux décimales.',
            'price_mad.gt' => 'Le tarif Maroc doit être supérieur à zéro.',
            'price_excl_tax.gt' => 'Le tarif international doit être supérieur à zéro.',
        ];
    }

    private function normalizeAmount(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim(str_replace(["\u{00A0}", "\u{202F}"], ' ', $value));

        // Formats français : 1 500,50 ou 1.500,50.
        if (preg_match('/^\d{1,3}(?:[ .]\d{3})+[,]\d{1,2}$/', $value) === 1) {
            return str_replace(',', '.', preg_replace('/[ .]/', '', $value));
        }

        // Formats avec séparateur de milliers virgule : 1,500.50.
        if (preg_match('/^\d{1,3}(?:,\d{3})+[.]\d{1,2}$/', $value) === 1) {
            return str_replace(',', '', $value);
        }

        // Les groupes de trois chiffres restent compatibles avec les anciennes saisies : 1.500, 1 500.
        if (preg_match('/^\d{1,3}(?:[ .,]\d{3})+$/', $value) === 1) {
            return preg_replace('/[ .,]/', '', $value);
        }

        return str_replace(',', '.', $value);
    }
}
