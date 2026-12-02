<x-responsable-conferences.layout :user="auth()->user()">
@php
    $hhmm = fn ($time) => $time ? substr((string) $time, 0, 5) : '';
    // Après une erreur de validation, on réaffiche ce qui avait été saisi.
    $rows = old('sessions') !== null
        ? collect(old('sessions'))->values()
        : $document->sessions->map(fn ($session) => [
            'espace' => $session->espace->value,
            'jour' => $session->jour?->toDateString(),
            'heure_debut' => $hhmm($session->heure_debut),
            'heure_fin' => $hhmm($session->heure_fin),
            'code' => $session->code,
            'intitule' => $session->intitule,
            'theme' => $session->theme,
            'details' => $session->details,
            'statut' => $session->statut?->value,
        ])->values();
    $input = 'block w-full min-w-0 rounded-lg border-slate-300 px-2.5 py-2 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]';
    $label = 'block text-[11px] font-bold text-slate-600';
@endphp

<div class="space-y-6">
    {{-- EN-TÊTE --}}
    <section class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('responsable-conferences.programme.index') }}" class="text-xs font-bold text-[#2563EB] hover:underline">← Retour au programme</a>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-black tracking-tight text-[#0F2347] sm:text-3xl">{{ $document->titre }}</h1>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $document->statut->pillClasses() }}">{{ $document->statut->label() }}</span>
            </div>
            <p class="mt-2 text-sm text-slate-500">
                {{ $document->type->label() }}
                @if ($document->fichier_nom_original)
                    · {{ $document->fichier_nom_original }}
                @endif
                @if ($document->published_at && $document->isPublie())
                    · publié le {{ $document->published_at->format('d/m/Y à H:i') }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($document->fichier_pdf)
                <a href="{{ route('responsable-conferences.programme.download', $document) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    <x-admin.icon name="download" class="size-4"/> Télécharger le PDF
                </a>
            @endif
            @if ($document->isPublie())
                <form method="POST" action="{{ route('responsable-conferences.programme.unpublish', $document) }}" onsubmit="return confirm('Dépublier ce programme ? Les exposants ne le verront plus.');">
                    @csrf @method('PATCH')
                    <button type="submit" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-100">Dépublier</button>
                </form>
            @endif
            <form method="POST" action="{{ route('responsable-conferences.programme.destroy', $document) }}" onsubmit="return confirm('Supprimer définitivement ce document et ses sessions ?');">
                @csrf @method('DELETE')
                <button type="submit" class="rounded-xl border border-red-200 bg-white px-4 py-2.5 text-xs font-bold text-red-700 hover:bg-red-50">Supprimer</button>
            </form>
        </div>
    </section>

    {{-- MESSAGES --}}
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[#2563EB]/30 bg-[#2563EB]/5 px-5 py-4 text-sm font-semibold text-[#2563EB]">{{ session('status') }}</div>
    @endif
    @if (session('warning'))
        <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm font-semibold text-amber-900">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <p class="font-bold">Le programme n’a pas été enregistré :</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ÉCARTS AVEC LE PLANNING --}}
    @if ($gaps->isNotEmpty())
        <section class="rounded-2xl border border-orange-200 bg-orange-50 p-5" aria-labelledby="gaps-title">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 id="gaps-title" class="font-extrabold text-orange-900">{{ $gaps->count() }} statut(s) différent(s) du planning en direct</h2>
                    <p class="mt-1 text-sm text-orange-900/80">
                        Les exposants voient toujours le planning en direct pour la salle de conférence et le Lounge.
                        Vous pouvez aligner ce document sur le planning.
                    </p>
                    <p class="mt-2 text-xs text-orange-900">
                        @foreach ($gaps->take(12) as $code => $gap)
                            <span class="mr-2 inline-block">{{ $code }} : PDF « {{ $gap['pdf']?->label() ?? '—' }} » → planning « {{ $gap['planning']->label() }} »</span>
                        @endforeach
                    </p>
                </div>
                <form method="POST" action="{{ route('responsable-conferences.programme.sync', $document) }}">
                    @csrf
                    <button type="submit" class="whitespace-nowrap rounded-xl bg-orange-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-orange-700">Reprendre les statuts du planning</button>
                </form>
            </div>
        </section>
    @endif

    {{-- REMPLACER LE PDF --}}
    <details class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" @if ($errors->replace->any()) open @endif>
        <summary class="cursor-pointer text-sm font-extrabold text-[#0F2347]">Remplacer le PDF</summary>
        <form method="POST" action="{{ route('responsable-conferences.programme.replace', $document) }}" enctype="multipart/form-data"
              class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
              onsubmit="return confirm('Remplacer le PDF ? Les sessions seront ré-extraites et le document repassera en brouillon.');">
            @csrf
            <label class="block flex-1">
                <span class="{{ $label }}">Nouveau PDF (10 Mo max.)</span>
                <input type="file" name="fichier_pdf" accept="application/pdf,.pdf" required class="mt-1 block w-full rounded-lg border border-slate-200 p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#2563EB]/10 file:px-3 file:py-1.5 file:font-bold file:text-[#2563EB]">
            </label>
            <button type="submit" class="rounded-xl bg-[#0F2347] px-4 py-2.5 text-xs font-bold text-white">Remplacer et ré-extraire</button>
        </form>
        @foreach ($errors->replace->all() as $message)
            <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
        @endforeach
    </details>

    {{-- SESSIONS --}}
    <form method="POST" action="{{ route('responsable-conferences.programme.update', $document) }}" id="programme-form" class="space-y-4">
        @csrf @method('PUT')

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="block max-w-xl">
                <span class="text-sm font-extrabold text-[#0F2347]">Titre du document</span>
                <input type="text" name="titre" required maxlength="255" value="{{ old('titre', $document->titre) }}" class="mt-2 {{ $input }}">
            </label>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="sessions-title">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="sessions-title" class="text-lg font-black text-[#0F2347]">
                        Sessions <span class="text-sm font-bold text-slate-400" data-rows-count>({{ $rows->count() }})</span>
                    </h2>
                    <p class="text-xs text-slate-500">Corrigez chaque ligne, ajoutez-en ou cochez « Supprimer ». Les lignes vides sont ignorées.</p>
                </div>
                <button type="button" data-add-row class="rounded-xl border border-[#2563EB] px-4 py-2 text-xs font-bold text-[#2563EB] hover:bg-[#2563EB]/5">+ Ajouter une session</button>
            </div>

            @if ($rows->isEmpty())
                <p class="mx-5 mt-5 rounded-xl border border-dashed border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" data-empty-hint>
                    Aucune session n’a été extraite de ce PDF. Utilisez « Ajouter une session » pour saisir le programme à la main.
                </p>
            @endif

            <div class="space-y-3 p-5" data-rows>
                @foreach ($rows as $index => $row)
                    @include('responsable-conferences.programme.partials.session-row', ['index' => $index, 'row' => $row, 'gap' => $gaps->get($row['code'] ?? '')])
                @endforeach
            </div>
        </section>

        <div class="sticky bottom-0 z-10 flex flex-col-reverse gap-2 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur sm:flex-row sm:justify-end">
            <button type="submit" name="action" value="brouillon" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                Enregistrer brouillon
            </button>
            <button type="submit" name="action" value="publier" class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#1D4ED8]"
                    onclick="return confirm('Publier ce programme ? Il remplacera la version publiée de ce type pour les exposants.');">
                {{ $document->isPublie() ? 'Enregistrer et garder publié' : 'Publier' }}
            </button>
        </div>
    </form>

    <template id="session-row-template">
        @include('responsable-conferences.programme.partials.session-row', ['index' => '__INDEX__', 'row' => ['espace' => 'panel'], 'gap' => null])
    </template>
</div>

<script>
(() => {
    const container = document.querySelector('[data-rows]');
    const template = document.getElementById('session-row-template');
    const counter = document.querySelector('[data-rows-count]');
    let next = container.querySelectorAll('[data-session-row]').length;

    const refreshCount = () => {
        counter.textContent = `(${container.querySelectorAll('[data-session-row]').length})`;
    };

    document.querySelector('[data-add-row]').addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(next++));
        container.insertAdjacentHTML('beforeend', html);
        document.querySelector('[data-empty-hint]')?.remove();
        const added = container.lastElementChild;
        added.querySelector('input, select')?.focus();
        refreshCount();
    });

    // Ligne cochée « Supprimer » : visuellement barrée (elle sera retirée à l'enregistrement).
    container.addEventListener('change', (event) => {
        if (event.target.matches('[data-delete-row]')) {
            event.target.closest('[data-session-row]').classList.toggle('opacity-40', event.target.checked);
        }
    });
})();
</script>
</x-responsable-conferences.layout>
