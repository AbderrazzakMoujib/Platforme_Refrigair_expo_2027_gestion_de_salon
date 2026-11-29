<x-admin.layout :admin="auth()->user()" :admin-initials="auth()->user()->initials">
    <div class="space-y-6">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-blue-700">Communication du salon</p>
            <h1 class="mt-1 text-3xl font-bold text-[#0F2347]">Publications exposants</h1>
            <p class="mt-2 text-slate-600">Contenus fournis pour préparer manuellement les publications officielles REFRIGAIR EXPO 2027.</p>
        </header>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Statistiques des publications">
            @foreach ([['Total des exposants', 'total'], ['Fiches complètes', 'complete'], ['À compléter', 'incomplete']] as [$label, $key])
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-[#0F2347]">{{ $stats[$key] }}</p></article>
            @endforeach
        </section>

        <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_13rem_auto]">
            <label class="sr-only" for="publication-search">Entreprise ou numéro de stand</label>
            <input id="publication-search" type="search" name="q" value="{{ request('q') }}" placeholder="Entreprise ou numéro de stand" class="min-w-0 rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600">
            <label class="sr-only" for="publication-status">Statut</label>
            <select id="publication-status" name="status" class="rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600">
                <option value="">Tous les statuts</option>
                <option value="complete" @selected(request('status') === 'complete')>Complet</option>
                <option value="incomplete" @selected(request('status') === 'incomplete')>À compléter</option>
            </select>
            <button class="rounded-xl bg-[#0F2347] px-5 py-2.5 font-semibold text-white hover:bg-blue-900">Filtrer</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="p-4">Exposant</th><th class="p-4">Commercial</th><th class="p-4">Logo</th><th class="p-4">N° stand</th><th class="p-4">Description</th><th class="p-4">Statut</th><th class="p-4"><span class="sr-only">Action</span></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($exhibitors as $exhibitor)
                            @php($publication = $exhibitor->socialPublication)
                            <tr>
                                <td class="p-4 font-semibold text-slate-800">{{ $exhibitor->company_name }}</td>
                                <td class="p-4 text-slate-600">{{ $exhibitor->commercial?->name ?? '—' }}</td>
                                <td class="p-4">
                                    @if ($publication?->logo_path)
                                        @if (strtolower(pathinfo($publication->logo_path, PATHINFO_EXTENSION)) === 'png')<img src="{{ route('admin.social-publications.logo', $exhibitor) }}" alt="Logo de {{ $exhibitor->company_name }}" class="size-12 rounded-lg border border-slate-200 object-contain p-1">@else<a href="{{ route('admin.social-publications.logo', $exhibitor) }}" class="font-semibold text-blue-700 hover:underline">PDF</a>@endif
                                    @else<span class="text-slate-400">Manquant</span>@endif
                                </td>
                                <td class="p-4">{{ $exhibitor->stand_number ?: 'Non attribué' }}</td>
                                <td class="max-w-xs p-4 text-slate-600">{{ \Illuminate\Support\Str::limit($publication?->description ?? '', 100) ?: 'Manquante' }}</td>
                                <td class="p-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $publication?->is_complete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $publication?->status_label ?? 'À compléter' }}</span></td>
                                <td class="p-4 text-right"><a href="{{ route('admin.social-publications.show', $exhibitor) }}" class="font-semibold text-blue-700 hover:underline">Consulter</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-10 text-center text-slate-500">Aucun exposant ne correspond à ces critères.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-4">{{ $exhibitors->links() }}</div>
        </section>
    </div>
</x-admin.layout>
