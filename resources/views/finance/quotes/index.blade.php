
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
            [
                'Total des demandes',
                $statusCounts->sum(),
                'Toutes les demandes reçues',
                'file-pdf',
                'bg-blue-50 text-blue-700',
            ],
            [
                'En attente d’examen',
                $statusCounts['requested'] ?? 0,
                'À examiner par Finance',
                'clock',
                'bg-amber-50 text-amber-700',
            ],
            [
                'En préparation',
                $statusCounts['approved'] ?? 0,
                'Prises en charge',
                'layers',
                'bg-violet-50 text-violet-700',
            ],
            [
                'Devis envoyés',
                $sentCount,
                'Transmis aux exposants',
                'external-link',
                'bg-emerald-50 text-emerald-700',
            ],
        ];

        $currentSort = $filters['sort'] ?? 'recent';

        $hasFilters = filled($filters['search'] ?? null)
            || filled($filters['status'] ?? null)
            || filled($filters['prestation'] ?? null)
            || ! in_array($filters['period'] ?? 'all', ['', 'all'], true);
    @endphp

    <div class="space-y-6 xl:space-y-7">

        {{-- HEADER --}}
        <header
            class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#123568] to-[#1D4E89] p-6 text-white shadow-lg shadow-blue-950/10 sm:p-8 xl:p-9"
        >
            <div
                class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full border-[36px] border-blue-300/[.07]"
                aria-hidden="true"
            ></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-extrabold uppercase tracking-[.22em] text-blue-200">
                        Demandes de devis
                    </p>

                    <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">
                        Gestion des devis
                    </h1>

                    <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100 sm:text-base">
                        Consultez et suivez les demandes de devis des exposants,
                        de leur examen à l’envoi du PDF officiel.
                    </p>
                </div>

                <div
                    class="flex w-full items-center gap-4 rounded-2xl border border-white/15 bg-white/[.08] p-4 backdrop-blur-sm sm:w-auto sm:min-w-64 sm:p-5"
                >
                    <span
                        class="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-400/20 text-blue-100 ring-1 ring-inset ring-white/10"
                    >
                        <x-admin.icon name="inbox" class="size-6"/>
                    </span>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-200">
                            Demandes à traiter
                        </p>

                        <p class="mt-1 text-3xl font-black leading-none text-white">
                            {{ $needsActionCount }}
                        </p>

                        <p class="mt-1 text-xs text-blue-100">
                            Dossiers nécessitant un suivi
                        </p>
                    </div>
                </div>
            </div>
        </header>

        {{-- STATISTIQUES --}}
        <section
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            aria-label="Statistiques des devis"
        >
            @foreach ($stats as [$label, $value, $description, $icon, $tone])
                <article
                    class="group rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-6"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-600">
                                {{ $label }}
                            </p>

                            <p class="mt-3 text-3xl font-black tracking-tight text-[#0F2347]">
                                {{ $value }}
                            </p>
                        </div>

                        <span
                            class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $tone }} transition group-hover:scale-105"
                        >
                            <x-admin.icon :name="$icon" class="size-6"/>
                        </span>
                    </div>

                    <p class="mt-3 text-xs text-slate-500">
                        {{ $description }}
                    </p>
                </article>
            @endforeach
        </section>

        {{-- RECHERCHE ET FILTRES --}}
        <section
            class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6"
            aria-labelledby="finance-filters-heading"
        >
            <div class="mb-5 flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700">
                    <x-admin.icon name="inbox" class="size-5"/>
                </span>

                <div>
                    <h2
                        id="finance-filters-heading"
                        class="font-extrabold text-[#0F2347]"
                    >
                        Recherche et filtres
                    </h2>

                    <p class="mt-0.5 text-sm text-slate-500">
                        Recherchez une entreprise ou affinez les demandes.
                    </p>
                </div>
            </div>

            <form
                method="GET"
                action="{{ route('finance.quotes.index') }}"
            >
                <input
                    type="hidden"
                    name="sort"
                    value="{{ $currentSort }}"
                >

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(150px,1.2fr)_repeat(3,minmax(120px,1fr))_auto_auto] xl:items-end">

                    {{-- RECHERCHE --}}
                    <label class="block min-w-0 text-xs font-bold text-slate-600">
                        Recherche

                        <span class="relative mt-1.5 block">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"
                            >
                                <svg
                                    class="size-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <circle cx="11" cy="11" r="7"/>
                                    <path d="m20 20-4-4"/>
                                </svg>
                            </span>

                            <input
                                type="search"
                                name="search"
                                value="{{ $filters['search'] ?? '' }}"
                                maxlength="150"
                                placeholder="Entreprise, RC, référence..."
                                class="w-full min-w-0 rounded-xl border-slate-300 py-2.5 pl-9 pr-3 text-sm font-normal focus:border-blue-600 focus:ring-blue-600"
                            >
                        </span>
                    </label>

                    {{-- STATUT --}}
                    <label class="block min-w-0 text-xs font-bold text-slate-600">
                        Statut

                        <select
                            name="status"
                            class="mt-1.5 w-full min-w-0 rounded-xl border-slate-300 py-2.5 text-sm font-normal focus:border-blue-600 focus:ring-blue-600"
                        >
                            <option value="">Tous les statuts</option>

                            @foreach ($statusLabels as $key => $label)
                                <option
                                    value="{{ $key }}"
                                    @selected(($filters['status'] ?? '') === $key)
                                >
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    {{-- PRESTATION --}}
                    <label class="block min-w-0 text-xs font-bold text-slate-600">
                        Prestation

                        <select
                            name="prestation"
                            class="mt-1.5 w-full min-w-0 rounded-xl border-slate-300 py-2.5 text-sm font-normal focus:border-blue-600 focus:ring-blue-600"
                        >
                            <option value="">Toutes les prestations</option>

                            <option
                                value="conferences"
                                @selected(($filters['prestation'] ?? '') === 'conferences')
                            >
                                Conférences & Lounge
                            </option>

                            <option
                                value="equipements"
                                @selected(($filters['prestation'] ?? '') === 'equipements')
                            >
                                Équipements
                            </option>
                        </select>
                    </label>

                    {{-- PÉRIODE --}}
                    <label class="block min-w-0 text-xs font-bold text-slate-600">
                        Période

                        <select
                            name="period"
                            class="mt-1.5 w-full min-w-0 rounded-xl border-slate-300 py-2.5 text-sm font-normal focus:border-blue-600 focus:ring-blue-600"
                        >
                            <option
                                value="all"
                                @selected(($filters['period'] ?? 'all') === 'all')
                            >
                                Toute période
                            </option>

                            <option value="7d" @selected(($filters['period'] ?? '') === '7d')>
                                7 derniers jours
                            </option>

                            <option value="30d" @selected(($filters['period'] ?? '') === '30d')>
                                30 derniers jours
                            </option>

                            <option value="90d" @selected(($filters['period'] ?? '') === '90d')>
                                90 derniers jours
                            </option>
                        </select>
                    </label>

                    {{-- APPLIQUER --}}
                    <button
                        type="submit"
                        class="inline-flex h-[42px] items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-blue-600 px-4 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        <svg
                            class="size-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path d="M4 7h16M7 12h10M10 17h4"/>
                        </svg>

                        Appliquer les filtres
                    </button>

                    {{-- RÉINITIALISER --}}
                    <a
                        href="{{ route('finance.quotes.index') }}"
                        class="inline-flex h-[42px] items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                    >
                        Réinitialiser
                    </a>
                </div>
            </form>
        </section>

        {{-- LISTE DES ENTREPRISES --}}
        <section
            class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm"
            aria-labelledby="finance-quotes-heading"
        >

            {{-- EN-TÊTE DE LISTE --}}
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2
                        id="finance-quotes-heading"
                        class="text-lg font-extrabold text-[#0F2347]"
                    >
                        Liste des demandes
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        {{ $companies->total() }}
                        {{ $companies->total() === 1 ? 'entreprise trouvée' : 'entreprises trouvées' }}
                        <span class="px-1 text-slate-300">·</span>
                        Demandes regroupées par entreprise
                    </p>
                </div>

                {{-- TRI --}}
                <form
                    method="GET"
                    action="{{ route('finance.quotes.index') }}"
                    class="flex flex-wrap items-center gap-2 self-start lg:self-auto"
                >
                    @foreach ($filters as $key => $value)
                        @if ($key !== 'sort' && filled($value))
                            <input
                                type="hidden"
                                name="{{ $key }}"
                                value="{{ $value }}"
                            >
                        @endif
                    @endforeach

                    <label
                        for="quotes-sort"
                        class="whitespace-nowrap text-xs font-semibold text-slate-500"
                    >
                        Trier par
                    </label>

                    <select
                        id="quotes-sort"
                        name="sort"
                        class="rounded-lg border-slate-200 py-2 pl-3 pr-8 text-sm font-semibold text-slate-700 focus:border-blue-600 focus:ring-blue-600"
                    >
                        <option
                            value="recent"
                            @selected($currentSort === 'recent')
                        >
                            Plus récentes
                        </option>

                        <option
                            value="oldest"
                            @selected($currentSort === 'oldest')
                        >
                            Plus anciennes
                        </option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-blue-700 transition hover:bg-blue-50"
                    >
                        Trier
                    </button>
                </form>
            </div>

            {{-- TITRES DES COLONNES --}}
            <div
                class="hidden grid-cols-[minmax(0,1fr)_125px_145px_145px] gap-4 border-b border-slate-100 bg-slate-50/90 px-6 py-4 text-[11px] font-extrabold uppercase tracking-[.1em] text-slate-500 xl:grid"
            >
                <span>Entreprise</span>
                <span>Nombre de devis</span>
                <span>À traiter</span>
                <span class="text-right">Action</span>
            </div>

            {{-- REGROUPEMENT PAR ENTREPRISE --}}
            <div class="divide-y divide-slate-100">

                @forelse ($companies as $company)

                    @php
                        $companyQuotes = $quotesByCompany->get(
                            $company->exhibitor_id,
                            collect()
                        );

                        $exhibitor = $companyQuotes->first()?->order?->exhibitor;

                        $pendingCount = $companyQuotes
                            ->filter(fn ($quote) => in_array(
                                $quote->status->value,
                                [
                                    'requested',
                                    'approved',
                                    'revision_requested',
                                ],
                                true
                            ))
                            ->count();

                        $totalCompanyQuotes = (int) $company->quotes_count;
                    @endphp

                    @if ($exhibitor)
                        <details class="group">

                            {{-- ENTREPRISE --}}
                            <summary
                                class="cursor-pointer list-none px-5 py-5 transition hover:bg-blue-50/40 focus:outline-none focus-visible:bg-blue-50 sm:px-6 [&::-webkit-details-marker]:hidden"
                            >
                                <div class="flex flex-col gap-4 xl:grid xl:grid-cols-[minmax(0,1fr)_125px_145px_145px] xl:items-center">

                                    {{-- IDENTITÉ ENTREPRISE --}}
                                    <div class="flex min-w-0 items-center gap-4">

                                        {{-- LOGO --}}
                                        <div class="shrink-0">
                                            @if ($exhibitor->logo_url)
                                                <img
                                                    src="{{ $exhibitor->logo_url }}"
                                                    alt="Logo de {{ $exhibitor->company_name }}"
                                                    class="size-12 rounded-xl border border-slate-200 bg-white object-contain p-1.5 sm:size-14"
                                                    loading="lazy"
                                                >
                                            @else
                                                <span
                                                    class="grid size-12 place-items-center rounded-xl bg-blue-50 text-sm font-black text-blue-800 ring-1 ring-inset ring-blue-100 sm:size-14"
                                                >
                                                    {{ $exhibitor->initials }}
                                                </span>
                                            @endif
                                        </div>

                                        {{-- NOM --}}
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-extrabold text-[#0F2347] sm:text-base">
                                                {{ $exhibitor->company_name }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-500">
                                                RC :
                                                {{ $exhibitor->rc_number ?: 'Non renseigné' }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-400">
                                                {{ $exhibitor->email }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- STATISTIQUES + ACTION --}}
                                    <div class="flex flex-wrap items-center justify-between gap-3 xl:contents">

                                        {{-- NOMBRE DE DEVIS --}}
                                        <div>
                                            <span
                                                class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-extrabold text-blue-800 ring-1 ring-inset ring-blue-100"
                                            >
                                                <x-admin.icon name="file-pdf" class="size-4"/>

                                                {{ $totalCompanyQuotes }}
                                                {{ $totalCompanyQuotes === 1 ? 'devis' : 'devis' }}
                                            </span>
                                        </div>

                                        {{-- À TRAITER --}}
                                        <div>
                                            @if ($pendingCount > 0)
                                                <span
                                                    class="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 ring-1 ring-inset ring-amber-200"
                                                >
                                                    {{ $pendingCount }} à traiter
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700"
                                                >
                                                    Aucun en attente
                                                </span>
                                            @endif
                                        </div>

                                        {{-- OUVRIR / FERMER --}}
                                        <div class="flex justify-end">
                                            <span
                                                class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-700 transition group-open:border-blue-600 group-open:bg-blue-600 group-open:text-white"
                                            >
                                                <span class="group-open:hidden">
                                                    Voir les devis
                                                </span>

                                                <span class="hidden group-open:inline">
                                                    Masquer
                                                </span>

                                                <svg
                                                    class="size-4 transition-transform group-open:rotate-180"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    aria-hidden="true"
                                                >
                                                    <path d="m6 9 6 6 6-6"/>
                                                </svg>
                                            </span>
                                        </div>
                                    </div>

                                </div>
                            </summary>

                            {{-- LISTE DES DEVIS DE CETTE ENTREPRISE --}}
                            <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6 sm:py-5">

                                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-extrabold text-[#0F2347]">
                                            Demandes de {{ $exhibitor->company_name }}
                                        </h3>

                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $totalCompanyQuotes }}
                                            {{ $totalCompanyQuotes === 1 ? 'demande correspond aux filtres' : 'demandes correspondent aux filtres' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- TABLEAU --}}
                                <div
                                    class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm"
                                >
                                    <table class="w-full min-w-[760px] text-left text-sm">

                                        <thead
                                            class="bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-500"
                                        >
                                            <tr>
                                                <th scope="col" class="px-4 py-4">
                                                    Référence
                                                </th>

                                                <th scope="col" class="px-4 py-4">
                                                    Prestation
                                                </th>

                                                <th scope="col" class="px-4 py-4">
                                                    Date de demande
                                                </th>

                                                <th scope="col" class="px-4 py-4">
                                                    Statut
                                                </th>

                                                <th scope="col" class="px-4 py-4 text-right">
                                                    Action
                                                </th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-slate-100">

                                            @foreach ($companyQuotes as $quote)

                                                @php
                                                    $order = $quote->order;
                                                    $state = $quote->status->value;

                                                    $hasConference = $order->items->contains(
                                                        fn ($item) => $item->slot_id !== null
                                                    );

                                                    $hasEquipment = $order->items->contains(
                                                        fn ($item) => $item->equipment_request_item_id !== null
                                                    );
                                                @endphp

                                                <tr class="transition hover:bg-blue-50/40">

                                                    {{-- RÉFÉRENCE --}}
                                                    <td class="whitespace-nowrap px-4 py-4">
                                                        <a
                                                            href="{{ route('finance.quotes.show', $quote) }}"
                                                            class="font-extrabold text-blue-700 hover:text-blue-900 hover:underline"
                                                        >
                                                            {{ $order->order_number }}
                                                        </a>

                                                        <p class="mt-1 text-xs text-slate-400">
                                                            {{ $order->currency }}
                                                        </p>
                                                    </td>

                                                    {{-- PRESTATION --}}
                                                    <td class="px-4 py-4">
                                                        <div class="flex flex-wrap gap-1.5">

                                                            @if ($hasConference)
                                                                <span
                                                                    class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800 ring-1 ring-inset ring-blue-100"
                                                                >
                                                                    Conférences & Lounge
                                                                </span>
                                                            @endif

                                                            @if ($hasEquipment)
                                                                <span
                                                                    class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-800 ring-1 ring-inset ring-violet-100"
                                                                >
                                                                    Équipements
                                                                </span>
                                                            @endif

                                                        </div>
                                                    </td>

                                                    {{-- DATE --}}
                                                    <td class="whitespace-nowrap px-4 py-4">
                                                        <time
                                                            datetime="{{ $quote->created_at->toIso8601String() }}"
                                                            class="font-medium text-slate-700"
                                                        >
                                                            {{ $quote->created_at->format('d/m/Y') }}
                                                        </time>

                                                        <p class="mt-1 text-xs text-slate-500">
                                                            {{ $quote->created_at->format('H:i') }}
                                                        </p>
                                                    </td>

                                                    {{-- STATUT --}}
                                                    <td class="px-4 py-4">
                                                        <span
                                                            class="inline-flex whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset {{ $statusStyles[$state] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}"
                                                        >
                                                            {{ $statusLabels[$state] ?? $state }}
                                                        </span>
                                                    </td>

                                                    {{-- ACTION --}}
                                                    <td class="whitespace-nowrap px-4 py-4 text-right">
                                                        <a
                                                            href="{{ route('finance.quotes.show', $quote) }}"
                                                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-800 transition hover:border-blue-300 hover:bg-blue-50"
                                                        >
                                                            Consulter

                                                            <span aria-hidden="true">→</span>
                                                        </a>
                                                    </td>

                                                </tr>

                                            @endforeach

                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </details>
                    @endif

                @empty

                    {{-- EMPTY STATE --}}
                    <div class="px-6 py-16 text-center">
                        <span
                            class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-500"
                        >
                            <x-admin.icon name="file-pdf" class="size-7"/>
                        </span>

                        <h3 class="mt-4 font-bold text-[#0F2347]">
                            Aucune entreprise trouvée
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                            @if ($hasFilters)
                                Aucune demande ne correspond aux critères sélectionnés.
                                Modifiez les filtres ou réinitialisez la recherche.
                            @else
                                Aucune demande de devis n’a encore été enregistrée.
                            @endif
                        </p>

                        @if ($hasFilters)
                            <a
                                href="{{ route('finance.quotes.index') }}"
                                class="mt-5 inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700"
                            >
                                Réinitialiser les filtres
                            </a>
                        @endif
                    </div>

                @endforelse

            </div>

            {{-- PAGINATION PAR ENTREPRISE --}}
            @if ($companies->hasPages())
                <div
                    class="flex flex-col gap-3 border-t border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <p class="text-xs text-slate-500">
                        Entreprises {{ $companies->firstItem() }}
                        à {{ $companies->lastItem() }}
                        sur {{ $companies->total() }}
                    </p>

                    <div>
                        {{ $companies->onEachSide(1)->links() }}
                    </div>
                </div>
            @endif

        </section>

    </div>
</x-finance.layout>
