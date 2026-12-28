<x-admin.layout :admin="$admin" :admin-initials="$adminInitials">
    <div class="space-y-6">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-200">Catalogue publicitaire</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Gestion des options de visibilité</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100">Gérez les prestations, les visuels et les tarifs HT MAD et EUR. Chaque devise est configurée indépendamment.</p>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        <section aria-label="Statistiques des options de visibilité" class="grid gap-3 sm:grid-cols-3">
            @foreach ([['Toutes les prestations', $stats['total'], 'layers'], ['Prestations actives', $stats['active'], 'check'], ['Tarif EUR à renseigner', $stats['eur_missing'], 'currency-euro']] as [$label, $value, $icon])
                <article class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon :name="$icon" class="size-5" /></span>
                    <div><p class="text-xs font-bold text-slate-500">{{ $label }}</p><p class="mt-1 text-2xl font-black tabular-nums text-[#0F2347]">{{ number_format($value, 0, ',', ' ') }}</p></div>
                </article>
            @endforeach
        </section>

        <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_13rem_auto_auto] sm:items-end">
            <label class="block"><span class="mb-1.5 block text-xs font-bold text-slate-600">Rechercher une prestation</span><input name="search" value="{{ $filters['search'] ?? '' }}" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Nom ou description"></label>
            <label class="block"><span class="mb-1.5 block text-xs font-bold text-slate-600">Disponibilité</span><select name="status" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500"><option value="all">Tous les statuts</option><option value="active" @selected(($filters['status'] ?? 'all') === 'active')>Actives</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactives</option></select></label>
            <button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700"><x-admin.icon name="filter" class="size-4" />Filtrer</button>
            <a href="{{ route('admin.visibility-options.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Réinitialiser</a>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-end sm:justify-between sm:px-6"><div><h2 class="text-lg font-extrabold text-[#0F2347]">Prestations du catalogue</h2><p class="mt-1 text-sm text-slate-500">Les prix déjà capturés dans les commandes ne sont pas recalculés lors d’une modification.</p></div><p class="text-xs font-semibold text-slate-500">{{ number_format($options->total(), 0, ',', ' ') }} résultat(s)</p></div>
            <div class="divide-y divide-slate-100">
                @forelse ($options as $option)
                    <article class="grid gap-4 p-4 sm:grid-cols-[5rem_minmax(0,1fr)_auto] sm:items-center sm:p-5">
                        <span class="grid size-20 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-blue-700 sm:size-16">
                            @if ($option->image_url)<img src="{{ $option->image_url }}" alt="Visuel de {{ $option->name }}" class="h-full w-full object-cover" loading="lazy">@else<x-admin.icon name="camera" class="size-6" />@endif
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><h3 class="font-extrabold text-[#0F2347]">{{ $option->name }}</h3><span @class(['rounded-full px-2.5 py-1 text-[11px] font-bold', 'bg-emerald-50 text-emerald-800' => $option->is_active, 'bg-slate-100 text-slate-600' => ! $option->is_active])>{{ $option->is_active ? 'Active' : 'Inactive' }}</span></div>
                            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $option->description }}</p>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm"><p><span class="text-xs font-bold uppercase text-slate-400">MAD HT</span> <strong class="text-[#0F2347]">{{ $option->price_mad !== null ? number_format((float) $option->price_mad, 2, ',', ' ').' MAD' : 'À renseigner' }}</strong></p><p><span class="text-xs font-bold uppercase text-slate-400">EUR HT</span> <strong @class(['text-[#0F2347]' => $option->price_eur !== null, 'text-amber-700' => $option->price_eur === null])>{{ $option->price_eur !== null ? number_format((float) $option->price_eur, 2, ',', ' ').' EUR' : 'À renseigner par Admin' }}</strong></p></div>
                        </div>
                        <div class="flex flex-wrap gap-2 sm:justify-end">
                            <a href="{{ route('admin.visibility-options.edit', $option) }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-blue-100 bg-blue-50 px-3.5 py-2 text-sm font-bold text-blue-800 hover:bg-blue-100"><x-admin.icon name="edit" class="size-4" />Modifier</a>
                            <form method="POST" action="{{ route('admin.visibility-options.toggle', $option) }}">@csrf @method('PATCH')<button class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3.5 py-2 text-sm font-bold {{ $option->is_active ? 'border-rose-100 bg-rose-50 text-rose-800 hover:bg-rose-100' : 'border-emerald-100 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}"><x-admin.icon :name="$option->is_active ? 'x' : 'check'" class="size-4" />{{ $option->is_active ? 'Désactiver' : 'Activer' }}</button></form>
                        </div>
                    </article>
                @empty
                    <div class="px-5 py-14 text-center text-sm text-slate-500">Aucune prestation ne correspond à vos filtres.</div>
                @endforelse
            </div>
            @if ($options->hasPages())<div class="border-t border-slate-100 p-4">{{ $options->links() }}</div>@endif
        </section>
    </div>
</x-admin.layout>
