
<x-admin.layout :admin="$admin" :admin-initials="$adminInitials">
    @php
        $number = fn ($value) => number_format((int) $value, 0, ',', ' ');

        $cards = [
            [
                'title' => 'Exposants',
                'value' => $exposantsCount,
                'detail' => 'Entreprises inscrites',
                'icon' => 'storefront',
                'tone' => 'blue',
                'url' => route('admin.exposants.index'),
            ],
            [
                'title' => 'Fiches Catalogue',
                'value' => $catalogCompleted,
                'detail' => $catalogProgress . '% complétées',
                'icon' => 'layers',
                'tone' => 'green',
                'url' => route('admin.catalog.index'),
            ],
            [
                'title' => 'Badges enregistrés',
                'value' => $totalRegisteredBadges,
                'detail' => $badgeProgress . '% des badges autorisés',
                'icon' => 'badge',
                'tone' => 'orange',
                'url' => route('admin.badges.index'),
            ],
            [
                'title' => 'Demandes équipements',
                'value' => $totalRequests,
                'detail' => $pendingRequests . ' en attente',
                'icon' => 'box',
                'tone' => 'purple',
                'url' => route('admin.demandes.index'),
            ],
            [
                'title' => 'Créneaux réservés',
                'value' => $reservedSlots,
                'detail' => $slotProgress . '% des créneaux',
                'icon' => 'calendar',
                'tone' => 'red',
                'url' => route('admin.slots.index'),
            ],
        ];

        $tones = [
            'blue' => [
                'card' => 'bg-blue-50/70',
                'icon' => 'bg-blue-100 text-blue-600',
                'value' => 'text-blue-700',
            ],
            'green' => [
                'card' => 'bg-emerald-50/70',
                'icon' => 'bg-emerald-100 text-emerald-600',
                'value' => 'text-emerald-700',
            ],
            'orange' => [
                'card' => 'bg-orange-50/70',
                'icon' => 'bg-orange-100 text-orange-600',
                'value' => 'text-orange-700',
            ],
            'purple' => [
                'card' => 'bg-violet-50/70',
                'icon' => 'bg-violet-100 text-violet-600',
                'value' => 'text-violet-700',
            ],
            'red' => [
                'card' => 'bg-rose-50/70',
                'icon' => 'bg-rose-100 text-rose-600',
                'value' => 'text-rose-700',
            ],
        ];

        $catalogEnd = min(
            100,
            $catalogProgress + $catalogDraftPct
        );

        $catalogGradient = sprintf(
            'conic-gradient(#16A34A 0%% %s%%, #F59E0B %s%% %s%%, #EF4444 %s%% 100%%)',
            $catalogProgress,
            $catalogProgress,
            $catalogEnd,
            $catalogEnd
        );
    @endphp

    <div class="space-y-5 pb-8">

        {{-- ===================================== --}}
        {{-- 1. EN-TÊTE                           --}}
        {{-- ===================================== --}}

        <section class="flex flex-wrap items-center justify-between gap-4">

            <div class="flex min-w-0 items-center gap-4">

                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-blue-600 text-white shadow-sm">
                    <x-admin.icon name="chart" class="size-7" />
                </span>

                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">
                        Bonjour, {{ $admin->name }}
                    </p>

                    <h1 class="text-2xl font-extrabold tracking-tight text-[#0F2347] sm:text-3xl">
                        Vue globale
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Suivi et pilotage général de REFRIGAIR EXPO 2027.
                    </p>
                </div>
            </div>

            @if ($nextSalon)
                <a
                    href="{{ route('admin.salons.show', $nextSalon) }}"
                    class="flex items-center gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-sm transition hover:border-blue-300"
                >
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-600">
                        <x-admin.icon name="calendar" />
                    </span>

                    <div>
                        <p class="text-xs font-semibold text-slate-700">
                            Prochain salon
                        </p>

                        <p class="text-sm font-bold text-[#0F2347]">
                            {{ $nextSalon->start_date?->format('d/m/Y') }}
                            –
                            {{ $nextSalon->end_date?->format('d/m/Y') }}
                        </p>

                        <p class="text-xs text-slate-500">
                            {{ $nextSalon->venue }}, {{ $nextSalon->city }}
                        </p>
                    </div>
                </a>
            @endif

        </section>

        {{-- ===================================== --}}
        {{-- 2. KPI PRINCIPAUX                    --}}
        {{-- ===================================== --}}

        <section
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5"
            aria-label="Indicateurs principaux"
        >

            @foreach ($cards as $card)
                @php
                    $tone = $tones[$card['tone']];
                @endphp

                <a
                    href="{{ $card['url'] }}"
                    class="group flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200 {{ $tone['card'] }} p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $tone['icon'] }}">
                            <x-admin.icon :name="$card['icon']" class="size-6" />
                        </span>

                        <span class="text-slate-400 transition group-hover:text-blue-600">
                            &nearr;
                        </span>
                    </div>

                    <div class="mt-4">
                        <p class="text-3xl font-extrabold tracking-tight {{ $tone['value'] }}">
                            {{ $number($card['value']) }}
                        </p>

                        <p class="mt-1 text-sm font-bold text-[#0F2347]">
                            {{ $card['title'] }}
                        </p>

                        <p class="mt-2 text-xs text-slate-600">
                            {{ $card['detail'] }}
                        </p>
                    </div>
                </a>
            @endforeach

        </section>

        {{-- ===================================== --}}
        {{-- 3. GRAPHIQUES                        --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-2">

            {{-- RÉPARTITION CATALOGUE --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="layers" class="text-blue-600" />
                        Répartition des fiches catalogue
                    </h2>

                    <a href="{{ route('admin.catalog.index') }}"
                       class="text-xs font-semibold text-blue-600 hover:underline">
                        Détails
                    </a>
                </div>

                <div class="flex flex-col items-center gap-6 sm:flex-row">

                    <div
                        class="grid size-44 shrink-0 place-items-center rounded-full"
                        style="background: {{ $exposantsCount > 0 ? $catalogGradient : '#E2E8F0' }};"
                        role="img"
                        aria-label="Répartition des fiches catalogue"
                    >
                        <div class="flex size-32 flex-col items-center justify-center rounded-full bg-white shadow-inner">
                            <strong class="text-3xl font-extrabold text-[#0F2347]">
                                {{ $number($exposantsCount) }}
                            </strong>

                            <span class="mt-1 text-xs text-slate-500">
                                Exposants
                            </span>
                        </div>
                    </div>

                    <div class="w-full min-w-0 flex-1 space-y-3">

                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                            <span class="size-3 shrink-0 rounded-full bg-green-500"></span>
                            <span class="flex-1 text-sm text-slate-700">Complétées</span>
                            <strong class="text-sm text-[#0F2347]">{{ $catalogCompleted }}</strong>
                            <span class="rounded-lg bg-green-100 px-2 py-1 text-xs font-bold text-green-700">
                                {{ $catalogProgress }}%
                            </span>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                            <span class="size-3 shrink-0 rounded-full bg-amber-500"></span>
                            <span class="flex-1 text-sm text-slate-700">En attente</span>
                            <strong class="text-sm text-[#0F2347]">{{ $catalogDraft }}</strong>
                            <span class="rounded-lg bg-amber-100 px-2 py-1 text-xs font-bold text-amber-700">
                                {{ $catalogDraftPct }}%
                            </span>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                            <span class="size-3 shrink-0 rounded-full bg-red-500"></span>
                            <span class="flex-1 text-sm text-slate-700">Non remplies</span>
                            <strong class="text-sm text-[#0F2347]">{{ $catalogEmpty }}</strong>
                            <span class="rounded-lg bg-red-100 px-2 py-1 text-xs font-bold text-red-700">
                                {{ $catalogEmptyPct }}%
                            </span>
                        </div>

                    </div>
                </div>
            </article>

            {{-- ÉVOLUTION DES INSCRIPTIONS --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="chart" class="text-blue-600" />
                        Évolution des inscriptions
                    </h2>

                    <span class="text-xs text-slate-400">
                        6 derniers mois
                    </span>
                </div>

                <p class="mb-4 text-xs text-slate-500">
                    Nombre cumulé d'entreprises inscrites.
                </p>

                <div class="relative h-56">

                    <div class="pointer-events-none absolute inset-x-0 bottom-8 top-0 flex flex-col justify-between">
                        @foreach (range(4, 0) as $tick)
                            <div class="border-t border-dashed border-slate-200"></div>
                        @endforeach
                    </div>

                    <div class="relative flex h-full items-end justify-around gap-3">

                        @foreach ($registrationChart as $point)

                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">

                                <div class="flex h-[calc(100%-2rem)] w-full items-end justify-center">

                                    <div
                                        class="relative w-full max-w-14 rounded-t-lg border border-blue-300 bg-gradient-to-t from-blue-500 to-blue-200 transition-all"
                                        style="height: {{ $chartMax > 0 ? round(($point['total'] / $chartMax) * 100, 2) : 0 }}%;"
                                        title="{{ $point['total'] }} exposants"
                                        aria-label="{{ $point['label'] }} : {{ $point['total'] }} exposants"
                                    >
                                        @if ($point['total'] > 0)
                                            <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-xs font-bold text-blue-700">
                                                {{ $point['total'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <span class="text-xs font-medium text-slate-600">
                                    {{ $point['label'] }}
                                </span>
                            </div>

                        @endforeach

                    </div>
                </div>
            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 4. COMMERCIAUX + DEMANDES + ACTIONS  --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">

            {{-- SUIVI PAR COMMERCIAL --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6">

                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">

                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="users" class="text-blue-600" />
                        Suivi par commercial
                    </h2>

                    <a href="{{ route('admin.commerciaux.index') }}"
                       class="text-xs font-semibold text-blue-600 hover:underline">
                        Voir le détail &rarr;
                    </a>
                </div>

                <div class="min-w-0 overflow-x-auto">

                    <table class="w-full min-w-[520px] text-left text-sm">

                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="rounded-l-lg px-3 py-3">Commercial</th>
                                <th class="px-3 py-3 text-center">Exposants</th>
                                <th class="px-3 py-3 text-center">Fiches complétées</th>
                                <th class="rounded-r-lg px-3 py-3">Progression</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse ($commercialStats->take(6) as $commercialStat)

                                <tr class="hover:bg-slate-50">

                                    <td class="px-3 py-3 font-semibold text-slate-800">

                                        <a
                                            href="{{ route('admin.commerciaux.show', $commercialStat['commercial']) }}"
                                            class="hover:text-blue-600"
                                        >
                                            {{ $commercialStat['commercial']->name }}
                                        </a>
                                    </td>

                                    <td class="px-3 py-3 text-center">
                                        {{ $commercialStat['exhibitors'] }}
                                    </td>

                                    <td class="px-3 py-3 text-center">
                                        {{ $commercialStat['completed'] }}
                                    </td>

                                    <td class="px-3 py-3">
                                        <span class="text-xs font-bold text-slate-700">
                                            {{ $commercialStat['progress'] }}%
                                        </span>

                                        <div class="mt-1 h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                class="h-full rounded-full bg-blue-600"
                                                style="width: {{ $commercialStat['progress'] }}%;"
                                            ></div>
                                        </div>
                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4" class="px-3 py-8 text-center text-slate-500">
                                        Aucun commercial enregistré.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                    </table>

                </div>
            </article>

            {{-- DEMANDES D'ÉQUIPEMENTS --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">

                <h2 class="mb-5 flex items-center gap-2 text-base font-bold text-[#0F2347]">
                    <x-admin.icon name="box" class="text-blue-600" />
                    Demandes d'équipements
                </h2>

                <div class="space-y-3">

                    <div class="flex items-center justify-between rounded-xl bg-green-50 px-3 py-3">
                        <span class="flex items-center gap-2 text-sm text-green-800">
                            <span class="size-2.5 rounded-full bg-green-500"></span>
                            Approuvées
                        </span>
                        <strong class="text-green-800">{{ $approvedRequests }}</strong>
                    </div>

                    <div class="flex items-center justify-between rounded-xl bg-amber-50 px-3 py-3">
                        <span class="flex items-center gap-2 text-sm text-amber-800">
                            <span class="size-2.5 rounded-full bg-amber-500"></span>
                            En attente
                        </span>
                        <strong class="text-amber-800">{{ $pendingRequests }}</strong>
                    </div>

                    <div class="flex items-center justify-between rounded-xl bg-red-50 px-3 py-3">
                        <span class="flex items-center gap-2 text-sm text-red-800">
                            <span class="size-2.5 rounded-full bg-red-500"></span>
                            Refusées
                        </span>
                        <strong class="text-red-800">{{ $rejectedRequests }}</strong>
                    </div>

                    <div class="flex items-center justify-between rounded-xl bg-slate-100 px-3 py-3">
                        <span class="text-sm font-semibold text-slate-700">
                            Total des demandes
                        </span>
                        <strong class="text-[#0F2347]">{{ $totalRequests }}</strong>
                    </div>

                </div>

                <a href="{{ route('admin.demandes.index') }}"
                   class="mt-5 block text-right text-xs font-semibold text-blue-600 hover:underline">
                    Voir toutes les demandes &rarr;
                </a>

            </article>

            {{-- ACTIONS RAPIDES --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">

                <h2 class="mb-5 flex items-center gap-2 text-base font-bold text-[#0F2347]">
                    <x-admin.icon name="zap" class="text-blue-600" />
                    Actions rapides
                </h2>

                <div class="space-y-3">

                    <a
                        href="{{ route('admin.exposants.index') }}"
                        class="flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700"
                    >
                        <x-admin.icon name="users" />
                        Voir les exposants
                    </a>

                    <a
                        href="{{ route('admin.catalog.export') }}"
                        class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <x-admin.icon name="download" />
                        Exporter Excel (Fiches)
                    </a>

                    <a
                        href="{{ route('admin.catalog.logos.zip') }}"
                        class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <x-admin.icon name="download" />
                        Exporter les logos (ZIP)
                    </a>

                    <a
                        href="{{ route('admin.demandes.index') }}"
                        class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <x-admin.icon name="inbox" />
                        Voir les demandes
                    </a>

                    <a
                        href="{{ route('admin.slots.index') }}"
                        class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <x-admin.icon name="calendar" />
                        Gérer les conférences
                    </a>

                </div>

            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 5. ACTIVITÉS + EXPOSANTS RÉCENTS     --}}
        {{-- CORRECTION PRINCIPALE DU LAYOUT      --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 items-stretch gap-5 xl:grid-cols-2">

            {{-- ACTIVITÉS RÉCENTES --}}

            <article class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">

                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="chart" class="text-blue-600" />
                        Activités récentes
                    </h2>

                    <a
                        href="{{ route('admin.notifications.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Notifications &rarr;
                    </a>
                </div>

                <div class="min-w-0 divide-y divide-slate-100">

                    @forelse ($activities as $activity)

                        <a
                            href="{{ $activity['url'] }}"
                            class="flex min-w-0 items-center gap-3 py-3 transition hover:bg-slate-50"
                        >

                            <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $activity['type'] === 'catalog' ? 'bg-green-50 text-green-600' : 'bg-blue-50 text-blue-600' }}">

                                <x-admin.icon
                                    :name="$activity['type'] === 'catalog' ? 'clipboard-check' : 'box'"
                                />
                            </span>

                            <div class="min-w-0 flex-1">

                                <p class="truncate text-sm font-semibold text-[#0F2347]">
                                    {{ $activity['title'] }}
                                </p>

                                <p class="truncate text-xs text-slate-500">
                                    {{ $activity['description'] }}
                                </p>

                            </div>

                            <span class="shrink-0 text-xs text-slate-400">
                                {{ $activity['date']?->locale('fr')->diffForHumans() }}
                            </span>

                        </a>

                    @empty

                        <p class="py-10 text-center text-sm text-slate-500">
                            Aucune activité récente.
                        </p>

                    @endforelse

                </div>

            </article>

            {{-- EXPOSANTS RÉCEMMENT ENREGISTRÉS --}}

            <article class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">

                    <div class="min-w-0">
                        <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                            <x-admin.icon name="storefront" class="text-blue-600" />
                            Exposants récemment enregistrés
                        </h2>

                        <p class="mt-1 text-xs text-slate-500">
                            Les dernières entreprises ajoutées à la plateforme.
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.exposants.index') }}"
                        class="shrink-0 text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Voir tous &rarr;
                    </a>

                </div>

                {{-- Horizontal scroll uniquement sur le tableau --}}

                <div class="min-w-0 w-full overflow-x-auto">

                    <table class="w-full min-w-[600px] text-left text-sm">

                        <thead class="bg-slate-50 text-xs text-slate-600">
                            <tr>
                                <th class="rounded-l-lg px-3 py-3">Entreprise</th>
                                <th class="px-3 py-3">Commercial</th>
                                <th class="px-3 py-3">N° Stand</th>
                                <th class="px-3 py-3">Inscription</th>
                                <th class="rounded-r-lg px-3 py-3">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse ($recentExhibitors as $exhibitor)

                                <tr class="transition hover:bg-slate-50">

                                    <td class="px-3 py-4 font-semibold text-[#0F2347]">
                                        {{ $exhibitor->company_name }}
                                    </td>

                                    <td class="px-3 py-4 text-slate-600">
                                        {{ $exhibitor->commercial?->name ?? '—' }}
                                    </td>

                                    <td class="px-3 py-4 text-slate-600">
                                        {{ $exhibitor->stand_number ?: '—' }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-4 text-slate-500">
                                        {{ $exhibitor->created_at?->format('d/m/Y') }}
                                    </td>

                                    <td class="px-3 py-4">
                                        <a
                                            href="{{ route('admin.exposants.show', $exhibitor) }}"
                                            class="font-semibold text-blue-600 hover:underline"
                                        >
                                            Consulter
                                        </a>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="px-3 py-10 text-center text-slate-500">
                                        Aucun exposant enregistré.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>

            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 6. BANDEAU REFRIGAIR EXPO            --}}
        {{-- PLEINE LARGEUR                      --}}
        {{-- ===================================== --}}

        <section class="w-full">

            <article class="relative flex min-h-64 w-full flex-col justify-between overflow-hidden rounded-2xl bg-[#0F2347] p-7 text-white shadow-sm sm:p-8">

                {{-- Décoration d'arrière-plan --}}

                <div class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full bg-blue-500/20 blur-3xl"></div>

                <div class="pointer-events-none absolute -bottom-24 right-12 size-56 rounded-full bg-cyan-400/10 blur-3xl"></div>

                <div class="relative">

                    <p class="text-xs font-semibold uppercase tracking-widest text-blue-200">
                        Événement officiel
                    </p>

                    <h2 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                        REFRIGAIR EXPO 2027
                    </h2>

                    <p class="mt-2 max-w-md text-sm leading-relaxed text-blue-100">
                        Le salon des solutions HVAC-R en Afrique.
                    </p>

                    @if ($nextSalon)

                        <div class="mt-5 flex flex-col gap-2 text-sm sm:flex-row sm:gap-6">

                            <div class="flex items-center gap-2">
                                <x-admin.icon name="calendar" class="size-4" />

                                {{ $nextSalon->start_date?->format('d/m/Y') }}
                                –
                                {{ $nextSalon->end_date?->format('d/m/Y') }}
                            </div>

                            <div class="flex items-center gap-2">
                                <x-admin.icon name="map" class="size-4" />

                                {{ $nextSalon->venue }},
                                {{ $nextSalon->city }}
                            </div>

                        </div>

                    @endif

                </div>

                <div class="relative mt-6 flex flex-wrap gap-3">

                    <a
                        href="{{ route('admin.salons.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#0F2347] transition hover:bg-blue-50"
                    >
                        Gérer les salons
                    </a>

                    <a
                        href="{{ route('admin.statistiques.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/30 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10"
                    >
                        Statistiques
                    </a>

                </div>

            </article>

        </section>

    </div>

</x-admin.layout>
