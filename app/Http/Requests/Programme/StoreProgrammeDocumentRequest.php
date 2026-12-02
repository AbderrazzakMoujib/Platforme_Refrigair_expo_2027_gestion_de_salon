<?php

namespace App\Http\Requests\Programme;

use App\Enums\ProgrammeType;
use App\Models\ProgrammeDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dépôt d'un PDF de programme (PDF uniquement, 10 Mo max). */
class StoreProgrammeDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', ProgrammeDocument::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ProgrammeType::class)],
            'titre' => ['required', 'string', 'max:255'],
            'fichier_pdf' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'type de programme',
            'titre' => 'titre',
            'fichier_pdf' => 'fichier PDF',
        ];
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
