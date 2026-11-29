<x-commercial.layout :commercial="$commercial" :commercial-initials="$commercial->initials">
    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('commercial.social-publications.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Retour aux publications</a>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div><p class="text-sm font-semibold uppercase tracking-wider text-blue-700">Publication proposée</p><h1 class="mt-1 text-3xl font-bold text-[#0F2347]">{{ $exhibitor->company_name }}</h1><p class="mt-2 text-slate-600">Stand : <strong>{{ $exhibitor->stand_number ?: 'Non attribué' }}</strong></p></div>
                <span class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $publication?->is_complete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $publication?->status_label ?? 'À compléter' }}</span>
            </div>
            <div class="mt-7 grid gap-7 md:grid-cols-[14rem_minmax(0,1fr)]">
                <div>
                    <h2 class="text-sm font-semibold text-slate-700">Logo haute définition</h2>
                    <div class="mt-2 grid min-h-44 place-items-center rounded-xl border border-slate-200 bg-slate-50 p-4">
                        @if ($publication?->logo_path)
                            @if (strtolower(pathinfo($publication->logo_path, PATHINFO_EXTENSION)) === 'png')<a href="{{ route('commercial.social-publications.logo', $exhibitor) }}" target="_blank" rel="noopener noreferrer"><img src="{{ route('commercial.social-publications.logo', $exhibitor) }}" alt="Logo de {{ $exhibitor->company_name }}" class="max-h-48 max-w-full object-contain"></a>@else<a href="{{ route('commercial.social-publications.logo', $exhibitor) }}" class="text-center font-semibold text-blue-700 hover:underline">Télécharger le PDF<br><span class="mt-1 block break-all text-xs font-normal text-slate-500">{{ $publication->logo_original_name }}</span></a>@endif
                        @else<span class="text-sm text-slate-500">Logo non transmis</span>@endif
                    </div>
                </div>
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-sm font-semibold text-slate-700">Description de la publication</h2>@if ($publication?->description)<button type="button" id="copy-publication-description" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Copier le texte</button>@endif</div>
                    <textarea id="publication-description" readonly class="mt-2 min-h-44 w-full resize-y rounded-xl border-slate-200 bg-slate-50 text-slate-700">{{ $publication?->description ?: 'Description non renseignée.' }}</textarea>
                    @if (!$publication?->description)<p class="mt-2 text-sm text-amber-800">Description manquante.</p>@endif
                </div>
            </div>
            @if (!$publication?->logo_path || !$publication?->description)
                <div class="mt-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <strong>Informations manquantes :</strong>
                    @if (!$publication?->logo_path) logo haute définition @endif
                    @if (!$publication?->logo_path && !$publication?->description), @endif
                    @if (!$publication?->description) description @endif.
                </div>
            @endif
        </section>
    </div>
    <script>
        document.getElementById('copy-publication-description')?.addEventListener('click', async () => {
            const field = document.getElementById('publication-description');
            try { await navigator.clipboard.writeText(field.value); }
            catch { field.select(); document.execCommand('copy'); }
        });
    </script>
</x-commercial.layout>
