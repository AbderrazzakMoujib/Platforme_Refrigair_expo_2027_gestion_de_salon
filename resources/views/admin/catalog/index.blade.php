<x-admin.layout :admin="auth()->user()" :admin-initials="auth()->user()->initials">
    @php($total = max(1, $stats['total']))

    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-700">Administration</p>
                <h1 class="mt-1 text-3xl font-bold text-[#0F2347]">Fiches Catalogue</h1>
                <p class="mt-2 text-slate-600">Suivi des informations destinées au catalogue officiel REFRIGAIR EXPO 2027.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.catalog.export', request()->query()) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-[#0F2347] hover:bg-slate-50">Exporter Excel</a>
                <a href="{{ route('admin.catalog.logos.zip', request()->query()) }}" class="rounded-xl bg-[#0F2347] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">Télécharger les logos ZIP</a>
            </div>
        </header>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach(['Tous les exposants' => 'total', 'Fiches complétées' => 'completed', 'Brouillons à compléter' => 'draft', 'Sans fiche' => 'empty'] as $label => $key)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <p class="mt-2 text-3xl font-bold text-[#0F2347]">{{ $stats[$key] }}</p>
                    @if($key !== 'total')<p class="mt-1 text-xs text-slate-500">{{ round($stats[$key] * 100 / $total) }} % du total</p>@endif
                </article>
            @endforeach
        </section>

        <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-4">
            <input name="q" value="{{ request('q') }}" placeholder="Entreprise, adresse, responsable…" class="rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600">
            <select name="commercial_id" class="rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600">
                <option value="">Tous les commerciaux</option>
                @foreach($commercials as $commercial)<option value="{{ $commercial->id }}" @selected((string) request('commercial_id') === (string) $commercial->id)>{{ $commercial->name }}</option>@endforeach
            </select>
            <select name="status" class="rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600">
                <option value="">Tous les statuts</option>
                @foreach(['completed' => 'Complétée', 'draft' => 'Brouillon / à compléter', 'empty' => 'Sans fiche'] as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
            </select>
            <button class="rounded-xl bg-[#0F2347] px-5 py-2.5 font-semibold text-white hover:bg-blue-900">Filtrer</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1150px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr>
                        <th class="p-4">Entreprise</th><th class="p-4">Téléphone / e-mail</th><th class="p-4">Adresse</th><th class="p-4">Responsable</th><th class="p-4">Activité</th><th class="p-4">Statut</th><th class="p-4">Commercial</th><th class="p-4">Mise à jour</th><th class="p-4"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($exhibitors as $exhibitor)
                            @php($profile = $exhibitor->catalogProfile)
                            <tr class="align-top hover:bg-slate-50/70">
                                <td class="p-4"><div class="flex items-center gap-3">@if($profile?->logo_path)<img src="{{ route('admin.catalog.logo', $exhibitor->id) }}" alt="Logo {{ $exhibitor->company_name }}" class="size-11 rounded-lg border border-slate-200 bg-white object-contain p-1">@else<div class="grid size-11 place-items-center rounded-lg bg-slate-100 font-bold text-slate-400">{{ mb_strtoupper(mb_substr($exhibitor->company_name ?: '?', 0, 2)) }}</div>@endif<div class="font-semibold text-slate-800">{{ $exhibitor->company_name }}</div></div></td>
                                <td class="p-4"><div>{{ $profile?->phone ?: '—' }}</div><div class="mt-1 text-slate-500">{{ $profile?->email ?: '—' }}</div></td>
                                <td class="max-w-56 p-4 text-slate-600">{{ $profile?->company_address ?: '—' }}</td>
                                <td class="p-4"><div class="font-medium">{{ $profile?->manager_name ?: '—' }}</div><div class="mt-1 text-slate-500">{{ $profile?->manager_function ?: 'Fonction non renseignée' }}</div><div class="mt-1 text-slate-500">{{ $profile?->manager_phone ?: '—' }}</div></td>
                                <td class="max-w-64 p-4 text-slate-600">{{ $profile?->company_description ?: '—' }}</td>
                                <td class="p-4"><span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $profile?->is_complete ? 'bg-emerald-50 text-emerald-700' : ($profile ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ $profile?->status_label ?? 'Non remplie' }}</span></td>
                                <td class="p-4 text-slate-600">{{ $exhibitor->commercial?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap p-4 text-slate-600">{{ $profile?->updated_at?->format('d/m/Y') ?? '—' }}</td>
                                <td class="p-4 text-right"><a class="whitespace-nowrap font-semibold text-blue-700 hover:underline" href="{{ route('admin.catalog.show', $exhibitor->id) }}">Détails</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="p-10 text-center text-slate-500">Aucun exposant trouvé pour ces critères.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-4">{{ $exhibitors->links() }}</div>
        </section>
    </div>
</x-admin.layout>
