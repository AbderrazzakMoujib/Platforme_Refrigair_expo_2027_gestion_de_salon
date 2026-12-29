<?php

namespace App\Http\Requests\Admin;

use App\Models\CateringProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCateringProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAdministratorPermissions();
    }

    public function rules(): array
    {
        $product = $this->route('cateringProduct');
        $productId = $product instanceof CateringProduct ? $product->id : null;

        return [
            'code' => ['required', 'string', 'max:80', Rule::unique('catering_products', 'code')->ignore($productId)],
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:5000'],
            'composition' => ['nullable', 'string', 'max:10000'],
            'category' => ['required', 'string', 'max:100'],
            'kind' => ['required', Rule::in(['individual', 'group'])],
            'price_mad' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999.99'],
            'price_eur' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999.99'],
            'price_basis_mad' => ['required', Rule::in(['reference', 'HT', 'TTC'])],
            'price_basis_eur' => ['required', Rule::in(['reference', 'HT', 'TTC'])],
            'is_active' => ['sometimes', 'boolean'],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
