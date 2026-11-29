<x-admin.layout :admin="auth()->user()" :admin-initials="auth()->user()->initials">
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('admin.social-publications.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Retour aux publications</a>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div><p class="text-sm font-semibold uppercase tracking-wider text-blue-700">Publication proposée</p><h1 class="mt-1 text-3xl font-bold text-[#0F2347]">{{ $exhibitor->company_name }}</h1><p class="mt-2 text-slate-600">Commercial : {{ $exhibitor->commercial?->name ?? '—' }} <span class="mx-2">·</span> Stand : <strong>{{ $exhibitor->stand_number ?: 'Non attribué' }}</strong></p></div>
                <span class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $publication?->is_complete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $publication?->status_label ?? 'À compléter' }}</span>
            </div>
            <div class="mt-7 grid gap-7 md:grid-cols-[15rem_minmax(0,1fr)]">
                <div>
                    <h2 class="text-sm font-semibold text-slate-700">Logo haute définition</h2>
                    <div class="mt-2 grid min-h-48 place-items-center rounded-xl border border-slate-200 bg-slate-50 p-4">
                        @if ($publication?->logo_path)
                            @if (strtolower(pathinfo($publication->logo_path, PATHINFO_EXTENSION)) === 'png')<a href="{{ route('admin.social-publications.logo', $exhibitor) }}" target="_blank" rel="noopener noreferrer"><img src="{{ route('admin.social-publications.logo', $exhibitor) }}" alt="Logo de {{ $exhibitor->company_name }}" class="max-h-56 max-w-full object-contain"></a>@else<a href="{{ route('admin.social-publications.logo', $exhibitor) }}" class="text-center font-semibold text-blue-700 hover:underline">Télécharger le PDF<br><span class="mt-1 block break-all text-xs font-normal text-slate-500">{{ $publication->logo_original_name }}</span></a>@endif
                        @else<span class="text-sm text-slate-500">Logo non transmis</span>@endif
                    </div>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-slate-700">Description de la publication</h2>
                    <div class="mt-2 min-h-48 rounded-xl border border-slate-200 bg-slate-50 p-4 text-slate-700"><p class="whitespace-pre-line">{{ $publication?->description ?: 'Description non renseignée.' }}</p></div>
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
</x-admin.layout>
