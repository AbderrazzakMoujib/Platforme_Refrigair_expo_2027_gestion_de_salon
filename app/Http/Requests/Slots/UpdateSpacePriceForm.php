<?php

namespace App\Http\Requests\Slots;

use App\Models\Slot;
use Illuminate\Foundation\Http\FormRequest;

/** Nouveau tarif HT d'un espace, saisi par le Responsable Conférences. */
class UpdateSpacePriceForm extends FormRequest
{
    protected $errorBag = 'price';

    public function authorize(): bool
    {
        return $this->user()?->can('updatePrice', Slot::class) ?? false;
    }

    /**
     * Tarif en euros entiers (les pages et le PDF affichent les prix sans centimes).
     * Les séparateurs de milliers sont acceptés : « 1500 », « 1 500 », « 1.500 », « 1,500 ».
     * Un montant avec centimes (« 1500,50 ») est refusé plutôt que mal interprété.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('price_excl_tax');

        if (! is_string($value)) {
            return;
        }

        $value = trim(str_replace(["\u{00A0}", "\u{202F}"], ' ', $value));

        // Groupes de 3 chiffres séparés par espace, point ou virgule → séparateurs de milliers.
        if (preg_match('/^\d{1,3}(?:[ .,]\d{3})+$/', $value) === 1) {
            $value = preg_replace('/[ .,]/', '', $value);
        }

        $this->merge(['price_excl_tax' => $value]);
    }

    public function rules(): array
    {
        return [
            'price_excl_tax' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function attributes(): array
    {
        return ['price_excl_tax' => 'tarif HT'];
    }

    public function messages(): array
    {
        return [
            'price_excl_tax.integer' => 'Saisissez le tarif HT en euros entiers, par exemple 1500 ou 1 500.',
        ];
    }
}
