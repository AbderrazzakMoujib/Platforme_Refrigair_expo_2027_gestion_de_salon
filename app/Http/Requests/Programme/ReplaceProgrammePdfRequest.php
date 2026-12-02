<?php

namespace App\Http\Requests\Programme;

use Illuminate\Foundation\Http\FormRequest;

/** Remplacement du PDF d'un document existant. */
class ReplaceProgrammePdfRequest extends FormRequest
{
    protected $errorBag = 'replace';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('document')) ?? false;
    }

    public function rules(): array
    {
        return [
            'fichier_pdf' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return ['fichier_pdf' => 'fichier PDF'];
    }

    public function messages(): array
    {
        return [
            'fichier_pdf.mimes' => 'Le programme doit être un fichier PDF.',
            'fichier_pdf.extensions' => 'Le programme doit être un fichier PDF.',
            'fichier_pdf.max' => 'Le PDF ne doit pas dépasser 10 Mo.',
        ];
    }
}
