<x-finance.layout :user="$user" title="Gestion des devis">
    @php
        $statusLabels = [
            'requested' => 'En attente d’examen',
            'approved' => 'En préparation',
            'issued' => 'Devis envoyé',
            'revision_requested' => 'Correction demandée',
            'accepted' => 'Devis accepté',
            'refused' => 'Demande refusée',
        ];
        $statusStyles = [
            'requested' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'approved' => 'bg-violet-50 text-violet-800 ring-violet-200',
            'issued' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'revision_requested' => 'bg-orange-50 text-orange-800 ring-orange-200',
            'accepted' => 'bg-blue-50 text-blue-800 ring-blue-200',
            'refused' => 'bg-rose-50 text-rose-800 ring-rose-200',
        ];
        $stats = [
            ['Total des demandes', $statusCounts->sum(), 'Toutes les demandes reçues', 'file-pdf', 'bg-blue-50 text-blue-700'],
            ['En attente d’examen', $statusCounts['requested'] ?? 0, 'À examiner par Finance', 'clock', 'bg-amber-50 text-amber-700'],
            ['En préparation', $statusCounts['approved'] ?? 0, 'Prises en charge', 'layers', 'bg-violet-50 text-violet-700'],
            ['Devis envoyés', $sentCount, 'Versions transmises aux exposants', 'external-link', 'bg-emerald-50 text-emerald-700'],
        ];
        $currentSort = $filters['sort'] ?? 'recent';
    @endphp

    <div class="space-y-6 xl:space-y-7">
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#123568] to-[#1D4E89] p-6 text-white shadow-lg shadow-blue-950/10 sm:p-8 xl:p-9">
            <div class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full border-[36px] border-blue-300/[.07]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute bottom-0 right-1/3 h-px w-1/3 bg-gradient-to-r from-transparent via-blue-300/30 to-transparent" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-extrabold uppercase tracking-[.22em] text-blue-200">Demandes de devis</p>
                    <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Gestion des devis</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100 sm:text-base">Consultez et suivez les demandes de devis des exposants, de leur examen à l’envoi du PDF officiel.</p>
                </div>
                <div class="flex w-full items-center gap-4 rounded-2xl border border-white/15 bg-white/[.08] p-4 backdrop-blur-sm sm:w-auto sm:min-w-64 sm:p-5">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-400/20 text-blue-100 ring-1 ring-inset ring-white/10"><x-admin.icon name="inbox" class="size-6"/></span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-200">Demandent votre attention</p>
                        <p class="mt-1 text-3xl font-black leading-none text-white">{{ $needsActionCount }}</p>
                        <p class="mt-1 text-xs text-blue-100">dossier(s) à traiter</p>
                    </div>
                </div>
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistiques des devis">
            @foreach ($stats as [$label, $value, $description, $icon, $tone])
                <article class="group rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-600">{{ $label }}</p>
                            <p class="mt-3 text-3xl font-black tracking-tight text-[#0F2347]">{{ $value }}</p>
                        </div>
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $tone }} transition group-hover:scale-105"><x-admin.icon :name="$icon" class="size-6"/></span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ $description }}</p>
                </article>
            @endforeach
        </section>

        <form method="GET" action="{{ route('finance.quotes.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="inbox"/></span>
                <div>
                    <h2 class="font-extrabold text-[#0F2347]">Recherche et filtres</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Affinez la liste par entreprise, prestation, statut ou période.</p>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <label class="block text-xs font-bold text-slate-600 xl:col-span-2">Recherche
                    <span class="relative mt-1.5 block">
                        <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></span>
                        <input name="search" value="{{ $filters['search'] ?? '' }}" maxlength="150" class="w-full rounded-xl border-slate-300 py-2.5 pl-9 text-sm font-normal focus:border-blue-600 focus:ring-blue-600" placeholder="Entreprise, numéro RC, e-mail ou référence">
                    </span>
                </label>
                <label class="block text-xs font-bold text-slate-600">Statut
                    <select name="status" class="mt-1.5 w-full rounded-xl border-slate-300 py-2.5 text-sm font-normal focus:border-blue-600 focus:ring-blue-600">
                        <option value="">Tous les statuts</option>
                        @foreach ($statusLabels as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-600">Prestation
                    <select name="prestation" class="mt-1.5 w-full rounded-xl border-slate-300 py-2.5 text-sm font-normal focus:border-blue-600 focus:ring-blue-600">
                        <option value="">Toutes les prestations</option>
                        <option value="conferences" @selected(($filters['prestation'] ?? '') === 'conferences')>Conférences & Lounge</option>
                        <option value="equipements" @selected(($filters['prestation'] ?? '') === 'equipements')>Équipements</option>
                    </select>
                </label>
                <label class="block text-xs font-bold text-slate-600">Période
                    <select name="period" class="mt-1.5 w-full rounded-xl border-slate-300 py-2.5 text-sm font-normal focus:border-blue-600 focus:ring-blue-600">
                        <option value="all" @selected(($filters['period'] ?? 'all') === 'all')>Toute période</option>
                        <option value="7d" @selected(($filters['period'] ?? '') === '7d')>7 derniers jours</option>
                        <option value="30d" @selected(($filters['period'] ?? '') === '30d')>30 derniers jours</option>
                        <option value="90d" @selected(($filters['period'] ?? '') === '90d')>90 derniers jours</option>
                    </select>
                </label>
            </div>
            @if (($filters['sort'] ?? null) !== null)
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
            @endif
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <x-admin.icon name="inbox" class="size-4"/> Appliquer les filtres
                </button>
                <a href="{{ route('finance.quotes.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Réinitialiser</a>
            </div>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" aria-label="Liste des demandes de devis">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-[#0F2347]">Liste des demandes</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $quotes->total() }} résultat(s) <span class="px-1 text-slate-300">·</span> Les montants restent des références jusqu’au devis externe.</p>
                </div>
                <form method="GET" action="{{ route('finance.quotes.index') }}" class="flex items-center gap-2 self-start lg:self-auto">
                    @foreach ($filters as $key => $value)
                        @if ($key !== 'sort' && filled($value))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="quotes-sort" class="whitespace-nowrap text-xs font-semibold text-slate-500">Trier par</label>
                    <select id="quotes-sort" name="sort" class="rounded-lg border-slate-200 py-2 pl-3 pr-8 text-sm font-semibold text-slate-700 focus:border-blue-600 focus:ring-blue-600">
                        <option value="recent" @selected($currentSort === 'recent')>Plus récentes</option>
                        <option value="oldest" @selected($currentSort === 'oldest')>Plus anciennes</option>
                    </select>
                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-blue-700 transition hover:bg-blue-50">Trier</button>
                </form>
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-[1100px] w-full table-auto text-left text-sm">
                    <thead class="bg-slate-50/90 text-[11px] font-extrabold uppercase tracking-[.1em] text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-4">Référence</th>
                            <th scope="col" class="px-4 py-4">Entreprise</th>
                            <th scope="col" class="px-4 py-4">Prestation</th>
                            <th scope="col" class="px-4 py-4">Date de demande</th>
                            <th scope="col" class="px-4 py-4">Statut</th>
                            <th scope="col" class="px-4 py-4">Dernière activité</th>
                            <th scope="col" class="px-4 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($quotes as $quote)
                            @php
                                $order = $quote->order;
                                $state = $quote->status->value;
                                $hasConference = $order->items->contains(fn ($item) => $item->slot_id !== null);
                                $hasEquipment = $order->items->contains(fn ($item) => $item->equipment_request_item_id !== null);
                                $companyParts = collect(preg_split('/\s+/u', trim((string) $order->exhibitor->company_name)) ?: [])->filter()->take(2);
                                $companyInitials = $companyParts->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '—';
                                $activityDates = collect([$quote->created_at])
                                    ->merge($quote->events->pluck('created_at'))
                                    ->merge($quote->messages->pluck('created_at'))
                                    ->merge($quote->documents->pluck('created_at'))
                                    ->merge($quote->documents->pluck('sent_at'))
                                    ->filter();
                                $lastActivity = $activityDates->sortBy(fn ($date) => $date->timestamp)->last();
                            @endphp
                            <tr class="align-middle transition hover:bg-blue-50/30">
                                <td class="whitespace-nowrap px-4 py-4">
                                    <a href="{{ route('finance.quotes.show', $quote) }}" class="font-extrabold text-blue-700 hover:text-blue-900 hover:underline">{{ $order->order_number }}</a>
                                    <p class="mt-1 text-xs text-slate-400">{{ $order->currency }}</p>
                                </td>
                                <td class="max-w-64 px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-50 text-xs font-extrabold text-blue-800 ring-1 ring-inset ring-blue-100">{{ $companyInitials }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-bold text-slate-800">{{ $order->exhibitor->company_name }}</p>
                                            <p class="mt-1 truncate text-xs text-slate-500">RC : {{ $order->exhibitor_rc_snapshot ?: 'Non renseigné' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-col items-start gap-1.5">
                                        @if ($hasConference)<span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800 ring-1 ring-inset ring-blue-100">Conférences & Lounge</span>@endif
                                        @if ($hasEquipment)<span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-800 ring-1 ring-inset ring-violet-100">Équipements</span>@endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <time class="font-medium text-slate-700" datetime="{{ $quote->created_at->toIso8601String() }}">{{ $quote->created_at->format('d/m/Y') }}</time>
                                    <p class="mt-1 text-xs text-slate-500">{{ $quote->created_at->format('H:i') }}</p>
                                </td>
                                <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset {{ $statusStyles[$state] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">{{ $statusLabels[$state] ?? $state }}</span></td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if ($lastActivity)
                                        <time class="text-sm font-medium text-slate-700" datetime="{{ $lastActivity->toIso8601String() }}">{{ $lastActivity->format('d/m/Y') }}</time>
                                        <p class="mt-1 text-xs text-slate-500">{{ $lastActivity->format('H:i') }}</p>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right"><a href="{{ route('finance.quotes.show', $quote) }}" class="inline-flex items-center justify-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-800 transition hover:border-blue-300 hover:bg-blue-50">Consulter <span class="ml-1" aria-hidden="true">→</span></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-16 text-center">
                                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-500"><x-admin.icon name="file-pdf" class="size-7"/></span>
                                <p class="mt-4 font-bold text-[#0F2347]">Aucune demande à afficher</p>
                                <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500">Aucune demande ne correspond à ces critères. Modifiez les filtres ou réinitialisez la recherche.</p>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 lg:hidden">
                @forelse ($quotes as $quote)
                    @php
                        $order = $quote->order;
                        $state = $quote->status->value;
                        $hasConference = $order->items->contains(fn ($item) => $item->slot_id !== null);
                        $hasEquipment = $order->items->contains(fn ($item) => $item->equipment_request_item_id !== null);
                        $companyParts = collect(preg_split('/\s+/u', trim((string) $order->exhibitor->company_name)) ?: [])->filter()->take(2);
                        $companyInitials = $companyParts->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '—';
                        $activityDates = collect([$quote->created_at])
                            ->merge($quote->events->pluck('created_at'))
                            ->merge($quote->messages->pluck('created_at'))
                            ->merge($quote->documents->pluck('created_at'))
                            ->merge($quote->documents->pluck('sent_at'))
                            ->filter();
                        $lastActivity = $activityDates->sortBy(fn ($date) => $date->timestamp)->last();
                    @endphp
                    <article class="space-y-4 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <a href="{{ route('finance.quotes.show', $quote) }}" class="font-extrabold text-blue-700">{{ $order->order_number }}</a>
                            <span class="inline-flex max-w-[60%] rounded-full px-3 py-1.5 text-right text-xs font-bold ring-1 ring-inset {{ $statusStyles[$state] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">{{ $statusLabels[$state] ?? $state }}</span>
                        </div>
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-blue-50 text-xs font-extrabold text-blue-800 ring-1 ring-inset ring-blue-100">{{ $companyInitials }}</span>
                            <div class="min-w-0"><p class="truncate font-bold text-slate-800">{{ $order->exhibitor->company_name }}</p><p class="mt-1 truncate text-xs text-slate-500">RC : {{ $order->exhibitor_rc_snapshot ?: 'Non renseigné' }}</p></div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($hasConference)<span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800">Conférences & Lounge</span>@endif
                            @if ($hasEquipment)<span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-800">Équipements</span>@endif
                        </div>
                        <dl class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
                            <div><dt class="font-semibold text-slate-500">Date de demande</dt><dd class="mt-1 font-bold text-slate-700">{{ $quote->created_at->format('d/m/Y à H:i') }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">Dernière activité</dt><dd class="mt-1 font-bold text-slate-700">{{ $lastActivity?->format('d/m/Y à H:i') ?? '—' }}</dd></div>
                        </dl>
                        <a href="{{ route('finance.quotes.show', $quote) }}" class="inline-flex w-full items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700">Consulter la demande <span class="ml-2" aria-hidden="true">→</span></a>
                    </article>
                @empty
                    <div class="p-8 text-center">
                        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-500"><x-admin.icon name="file-pdf" class="size-7"/></span>
                        <p class="mt-4 font-bold text-[#0F2347]">Aucune demande à afficher</p>
                        <p class="mt-1 text-sm leading-6 text-slate-500">Modifiez ou réinitialisez vos filtres pour afficher les demandes.</p>
                    </div>
                @endforelse
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Affichage de {{ $quotes->firstItem() ?? 0 }} à {{ $quotes->lastItem() ?? 0 }} sur {{ $quotes->total() }} demandes</p>
                <div>{{ $quotes->onEachSide(1)->links() }}</div>
            </div>
        </section>
    </div>
</x-finance.layout>
