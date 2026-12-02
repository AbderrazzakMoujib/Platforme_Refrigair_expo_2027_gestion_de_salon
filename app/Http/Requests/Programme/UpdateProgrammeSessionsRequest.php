<?php

namespace App\Http\Requests\Programme;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Sessions relues / corrigées dans l'écran de prévisualisation. */
class UpdateProgrammeSessionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('document')) ?? false;
    }

    /** Les lignes cochées « supprimer » et les lignes entièrement vides sont retirées avant validation. */
    protected function prepareForValidation(): void
    {
        $rows = collect($this->input('sessions', []))
            ->filter(fn ($row) => is_array($row) && empty($row['_supprimer']))
            ->reject(fn (array $row) => collect($row)->except(['espace', 'statut', '_supprimer'])->filter(fn ($value) => filled($value))->isEmpty())
            ->map(fn (array $row) => collect($row)->except('_supprimer')->all())
            ->values()
            ->all();

        $this->merge(['sessions' => $rows]);
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:255'],
            'action' => ['required', Rule::in(['brouillon', 'publier'])],
            'sessions' => ['array', 'max:500'],
            'sessions.*.espace' => ['required', Rule::enum(ProgrammeEspace::class)],
            'sessions.*.jour' => ['required', 'date'],
            'sessions.*.heure_debut' => ['nullable', 'date_format:H:i'],
            'sessions.*.heure_fin' => ['nullable', 'date_format:H:i'],
            'sessions.*.code' => ['nullable', 'string', 'max:30'],
            'sessions.*.intitule' => ['nullable', 'string', 'max:255'],
            'sessions.*.theme' => ['nullable', 'string', 'max:2000'],
            'sessions.*.details' => ['nullable', 'string', 'max:5000'],
            'sessions.*.statut' => ['nullable', Rule::enum(ProgrammeSessionStatut::class)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('action') === 'publier' && count($this->input('sessions', [])) === 0) {
                    $validator->errors()->add('sessions', 'Ajoutez au moins une session avant de publier le programme.');
                }

                foreach ($this->input('sessions', []) as $index => $row) {
                    $start = $row['heure_debut'] ?? null;
                    $end = $row['heure_fin'] ?? null;

                    if (filled($start) && filled($end)
                        && ! $validator->errors()->has("sessions.{$index}.heure_fin")
                        && strcmp((string) $end, (string) $start) <= 0) {
                        $validator->errors()->add(
                            "sessions.{$index}.heure_fin",
                            'L’heure de fin doit être après l’heure de début (ligne '.($index + 1).').'
                        );
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'sessions.*.espace' => 'espace',
            'sessions.*.jour' => 'jour',
            'sessions.*.heure_debut' => 'heure de début',
            'sessions.*.heure_fin' => 'heure de fin',
            'sessions.*.code' => 'code',
            'sessions.*.intitule' => 'intitulé',
            'sessions.*.theme' => 'thème',
            'sessions.*.details' => 'détails',
            'sessions.*.statut' => 'statut',
        ];
    }

    public function messages(): array
    {
        return [
            'sessions.*.jour.required' => 'Le jour est obligatoire (ligne :position).',
        ];
    }
}
