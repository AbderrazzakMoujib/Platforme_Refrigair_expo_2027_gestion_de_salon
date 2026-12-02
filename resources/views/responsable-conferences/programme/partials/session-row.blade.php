@php
    $input = 'block w-full min-w-0 rounded-lg border-slate-300 px-2.5 py-2 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]';
    $label = 'block text-[11px] font-bold text-slate-600';
    $name = fn (string $field) => "sessions[{$index}][{$field}]";
    $value = fn (string $field) => $row[$field] ?? '';
    $position = is_numeric($index) ? $index + 1 : '';
@endphp
<div data-session-row class="rounded-xl border {{ $gap ? 'border-orange-300 bg-orange-50/40' : 'border-slate-200 bg-slate-50/40' }} p-3 transition">
    <div class="mb-2 flex items-center justify-between gap-2">
        <p class="text-xs font-extrabold text-slate-500">
            Ligne {{ $position }}
            @if ($gap)
                <span class="ml-2 rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-bold text-orange-800">Planning : {{ $gap['planning']->label() }}</span>
            @endif
        </p>
        <label class="inline-flex items-center gap-1.5 text-xs font-bold text-red-700">
            <input type="checkbox" name="{{ $name('_supprimer') }}" value="1" data-delete-row class="rounded border-red-300 text-red-600 focus:ring-red-500">
            Supprimer
        </label>
    </div>

    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
        <label>
            <span class="{{ $label }}">Espace</span>
            <select name="{{ $name('espace') }}" class="mt-1 {{ $input }}">
                @foreach (\App\Enums\ProgrammeEspace::cases() as $espace)
                    <option value="{{ $espace->value }}" @selected($value('espace') === $espace->value)>{{ $espace->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="{{ $label }}">Jour</span>
            <input type="date" name="{{ $name('jour') }}" value="{{ $value('jour') }}" class="mt-1 {{ $input }}">
        </label>
        <label>
            <span class="{{ $label }}">Début</span>
            <input type="time" name="{{ $name('heure_debut') }}" value="{{ $value('heure_debut') }}" class="mt-1 {{ $input }}">
        </label>
        <label>
            <span class="{{ $label }}">Fin</span>
            <input type="time" name="{{ $name('heure_fin') }}" value="{{ $value('heure_fin') }}" class="mt-1 {{ $input }}">
        </label>
        <label>
            <span class="{{ $label }}">Code</span>
            <input type="text" name="{{ $name('code') }}" value="{{ $value('code') }}" maxlength="30" placeholder="C2-1, Panel 1…" class="mt-1 {{ $input }}">
        </label>
        <label>
            <span class="{{ $label }}">Statut</span>
            <select name="{{ $name('statut') }}" class="mt-1 {{ $input }}">
                <option value="">—</option>
                @foreach (\App\Enums\ProgrammeSessionStatut::cases() as $statut)
                    <option value="{{ $statut->value }}" @selected($value('statut') === $statut->value)>{{ $statut->label() }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="mt-2 grid gap-2 lg:grid-cols-3">
        <label>
            <span class="{{ $label }}">Intitulé (exposant, titre du panel…)</span>
            <input type="text" name="{{ $name('intitule') }}" value="{{ $value('intitule') }}" maxlength="255" class="mt-1 {{ $input }}">
        </label>
        <label>
            <span class="{{ $label }}">Thème</span>
            <textarea name="{{ $name('theme') }}" rows="2" maxlength="2000" class="mt-1 {{ $input }}">{{ $value('theme') }}</textarea>
        </label>
        <label>
            <span class="{{ $label }}">Détails (axes, personnalités…)</span>
            <textarea name="{{ $name('details') }}" rows="2" maxlength="5000" class="mt-1 {{ $input }}">{{ $value('details') }}</textarea>
        </label>
    </div>
</div>
