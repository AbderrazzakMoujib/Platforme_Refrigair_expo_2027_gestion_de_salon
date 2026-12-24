
@php
    $fmt = fn ($value) =>
        number_format((float) $value, 0, ',', ' ');

    $pct = fn ($value) =>
        rtrim(
            rtrim(number_format((float) $value, 1, ',', ' '), '0'),
            ','
        );

    $catalogCompletedEnd = min(100, $catalogProgress);
    $catalogDraftEnd = min(
        100,
        $catalogProgress + $catalogDraftProgress
    );

    $catalogGradient = sprintf(
        'conic-gradient(#16A34A 0%% %s%%, #F59E0B %s%% %s%%, #CBD5E1 %s%% 100%%)',
        $catalogCompletedEnd,
        $catalogCompletedEnd,
        $catalogDraftEnd,
        $catalogDraftEnd
    );

    $catalogMeta = [
        'completed' => [
            'label' => 'Complétée',
            'class' => 'bg-emerald-50 text-emerald-700',
        ],
        'draft' => [
            'label' => 'En attente',
            'class' => 'bg-amber-50 text-amber-700',
        ],
        'empty' => [
            'label' => 'Non remplie',
            'class' => 'bg-slate-100 text-slate-600',
        ],
    ];

    $badgeMeta = [
        'complete' => [
            'label' => 'Complet',
            'class' => 'bg-emerald-50 text-emerald-700',
        ],
        'partial' => [
            'label' => 'Partiel',
            'class' => 'bg-amber-50 text-amber-700',
        ],
        'pending' => [
            'label' => 'En attente',
            'class' => 'bg-red-50 text-red-700',
        ],
        'no_quota' => [
            'label' => 'Sans quota',
            'class' => 'bg-slate-100 text-slate-600',
        ],
    ];

    $supportMeta = [
        'pending' => [
            'label' => 'En attente',
            'class' => 'bg-amber-50 text-amber-700',
        ],
        'in_progress' => [
            'label' => 'En cours',
            'class' => 'bg-blue-50 text-blue-700',
        ],
        'resolved' => [
            'label' => 'Résolue',
            'class' => 'bg-emerald-50 text-emerald-700',
        ],
    ];

    $kpis = [
        [
            'label' => 'Mes exposants',
            'value' => $exhibitorsCount,
            'hint' => '+' . $newExhibitorsThisMonth . ' ce mois',
            'icon' => 'storefront',
            'card' => 'bg-blue-50',
            'iconClass' => 'bg-blue-100 text-blue-600',
            'url' => route('commercial.exhibitors.index'),
        ],
        [
            'label' => 'Fiches catalogue complétées',
            'value' => $catalogCompleted,
            'hint' => $pct($catalogProgress) . '% de mes exposants',
            'icon' => 'layers',
            'card' => 'bg-emerald-50',
            'iconClass' => 'bg-emerald-100 text-emerald-600',
            'url' => route('commercial.catalog.index'),
        ],
        [
            'label' => 'Badges enregistrés',
            'value' => $totalRegisteredBadges,
            'hint' => 'Sur ' . $fmt($totalAuthorizedBadges) . ' autorisés',
            'icon' => 'badge',
            'card' => 'bg-orange-50',
            'iconClass' => 'bg-orange-100 text-orange-600',
            'url' => route('commercial.badges.index'),
        ],
        [
            'label' => 'Demandes d’équipements',
            'value' => $equipmentRequestsCount,
            'hint' => $equipmentPending . ' en attente',
            'icon' => 'box',
            'card' => 'bg-violet-50',
            'iconClass' => 'bg-violet-100 text-violet-600',
            'url' => route('commercial.equipment-requests.index'),
        ],
    ];
@endphp

<x-commercial.layout
    :commercial="$commercial"
    :commercial-initials="$commercialInitials"
>

    <div class="space-y-5 pb-8">

        {{-- ===================================== --}}
        {{-- 1. EN-TÊTE                           --}}
        {{-- ===================================== --}}

        <section class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            <div class="flex min-w-0 items-center gap-4">

                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-blue-500 text-white shadow-sm">
                    <x-admin.icon name="users" class="size-7" />
                </span>

                <div class="min-w-0">

                    <p class="text-sm font-medium text-slate-600">
                        Bonjour, {{ $commercial->name }}
                    </p>

                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#0F2347] sm:text-3xl">
                        Mon tableau de bord
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Suivi de mon portefeuille Exposants — REFRIGAIR EXPO 2027.
                    </p>

                </div>
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-blue-100 bg-gradient-to-r from-white to-blue-50 px-5 py-4 shadow-sm">

                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-600">
                    <x-admin.icon name="calendar" />
                </span>

                <div>
                    <p class="text-sm font-bold text-[#0F2347]">
                        REFRIGAIR EXPO 2027
                    </p>

                    <p class="mt-1 text-xs text-slate-600">
                        Du 02/02/2027 au 04/02/2027
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Casablanca
                    </p>
                </div>
            </div>

        </section>

        {{-- ===================================== --}}
        {{-- 2. STATISTIQUES PRINCIPALES          --}}
        {{-- ===================================== --}}

        <section
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
            aria-label="Indicateurs clés"
        >

            @foreach ($kpis as $kpi)

                <a
                    href="{{ $kpi['url'] }}"
                    class="group flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200 {{ $kpi['card'] }} p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                >

                    <div class="flex items-start justify-between gap-3">

                        <span class="grid size-12 shrink-0 place-items-center rounded-xl {{ $kpi['iconClass'] }}">
                            <x-admin.icon :name="$kpi['icon']" class="size-6" />
                        </span>

                        <span class="text-slate-400 group-hover:text-blue-600">
                            &nearr;
                        </span>

                    </div>

                    <div class="mt-4">
                        <p class="text-2xl font-extrabold text-[#0F2347]">
                            {{ $fmt($kpi['value']) }}
                        </p>

                        <p class="mt-1 text-sm font-bold text-[#0F2347]">
                            {{ $kpi['label'] }}
                        </p>

                        <p class="mt-2 text-xs text-slate-600">
                            {{ $kpi['hint'] }}
                        </p>
                    </div>

                </a>

            @endforeach

        </section>

        {{-- ===================================== --}}
        {{-- 3. CATALOGUE + EXPOSANTS RÉCENTS     --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 items-stretch gap-5 xl:grid-cols-12">

            {{-- PROGRESSION CATALOGUE --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-5">

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">

                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="layers" class="text-blue-600" />
                        Progression des fiches catalogue
                    </h2>

                    <a
                        href="{{ route('commercial.catalog.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Voir les fiches
                    </a>

                </div>

                <div class="flex flex-col items-center gap-6 sm:flex-row xl:flex-col 2xl:flex-row">

                    <div
                        class="grid size-44 shrink-0 place-items-center rounded-full"
                        style="background: {{ $exhibitorsCount > 0 ? $catalogGradient : '#E2E8F0' }};"
                        role="img"
                        aria-label="Répartition des fiches catalogue"
                    >

                        <div class="flex size-32 flex-col items-center justify-center rounded-full bg-white">

                            <strong class="text-3xl font-extrabold text-[#0F2347]">
                                {{ $pct($catalogProgress) }}%
                            </strong>

                            <span class="mt-1 text-xs text-slate-500">
                                Complétées
                            </span>

                        </div>
                    </div>

                    <div class="w-full min-w-0 flex-1 space-y-3">

                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                            <span class="size-3 shrink-0 rounded-full bg-green-500"></span>
                            <span class="min-w-0 flex-1 text-sm text-slate-700">Complétées</span>
                            <strong class="text-sm text-[#0F2347]">{{ $catalogCompleted }}</strong>
                            <span class="text-xs font-bold text-green-700">
                                {{ $pct($catalogProgress) }}%
                            </span>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                            <span class="size-3 shrink-0 rounded-full bg-amber-500"></span>
                            <span class="min-w-0 flex-1 text-sm text-slate-700">En attente</span>
                            <strong class="text-sm text-[#0F2347]">{{ $catalogDraft }}</strong>
                            <span class="text-xs font-bold text-amber-700">
                                {{ $pct($catalogDraftProgress) }}%
                            </span>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                            <span class="size-3 shrink-0 rounded-full bg-slate-400"></span>
                            <span class="min-w-0 flex-1 text-sm text-slate-700">Non remplies</span>
                            <strong class="text-sm text-[#0F2347]">{{ $catalogEmpty }}</strong>
                            <span class="text-xs font-bold text-slate-600">
                                {{ $pct($catalogEmptyProgress) }}%
                            </span>
                        </div>

                    </div>

                </div>

            </article>

            {{-- MES` EXPOSANTS RÉCENTS --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-7">

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">

                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="storefront" class="text-blue-600" />
                        Mes derniers exposants
                    </h2>

                    <a
                        href="{{ route('commercial.exhibitors.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Voir tous mes exposants &rarr;
                    </a>
                </div>

                <div class="min-w-0 w-full overflow-x-auto">

                    <table class="w-full min-w-[650px] text-left text-sm">

                        <thead class="bg-slate-50 text-xs text-slate-600">

                            <tr>
                                <th class="rounded-l-lg px-3 py-3">
                                    Entreprise
                                </th>
                                <th class="px-3 py-3">
                                    N° Stand
                                </th>
                                <th class="px-3 py-3">
                                    Fiche catalogue
                                </th>
                                <th class="px-3 py-3">
                                    Badges
                                </th>
                                <th class="rounded-r-lg px-3 py-3">
                                    Action
                                </th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse ($recentExhibitors as $exhibitor)

                                @php
                                    $catalogStatus =
                                        $exhibitor->catalogProfile?->computed_status
                                        ?? 'empty';

                                    $catalogTone =
                                        $catalogMeta[$catalogStatus]
                                        ?? $catalogMeta['empty'];

                                    $badgeTone =
                                        $badgeMeta[$exhibitor->badge_status]
                                        ?? $badgeMeta['no_quota'];
                                @endphp

                                <tr class="hover:bg-slate-50">

                                    <td class="px-3 py-4">

                                        <a
                                            href="{{ route('commercial.exhibitors.show', $exhibitor) }}"
                                            class="block font-semibold text-[#0F2347] hover:text-blue-600"
                                        >
                                            {{ $exhibitor->company_name }}
                                        </a>

                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $exhibitor->created_at?->format('d/m/Y') }}
                                        </span>
                                    </td>

                                    <td class="px-3 py-4 text-slate-600">
                                        {{ $exhibitor->stand_number ?: '—' }}
                                    </td>

                                    <td class="px-3 py-4">

                                        <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $catalogTone['class'] }}">
                                            {{ $catalogTone['label'] }}
                                        </span>

                                    </td>

                                    <td class="px-3 py-4">

                                        <p class="whitespace-nowrap font-semibold text-slate-700">
                                            {{ $fmt($exhibitor->badges_count) }}
                                            /
                                            {{ $fmt($exhibitor->authorized_badges) }}
                                        </p>

                                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs {{ $badgeTone['class'] }}">
                                            {{ $badgeTone['label'] }}
                                        </span>
                                    </td>

                                    <td class="px-3 py-4">

                                        <a
                                            href="{{ route('commercial.exhibitors.show', $exhibitor) }}"
                                            class="font-semibold text-blue-600 hover:underline"
                                        >
                                            Voir
                                        </a>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="px-3 py-10 text-center text-slate-500">
                                        Aucun exposant disponible
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                    </table>

                </div>

                <div class="mt-4 flex flex-wrap gap-2">

                    <a
                        href="{{ route('commercial.exhibitors.create') }}"
                        class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100"
                    >
                        + Ajouter un exposant
                    </a>

                    <a
                        href="{{ route('commercial.catalog.index') }}"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Fiches catalogue
                    </a>
                </div>

            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 4. ACTIVITÉS + ACTIONS RAPIDES       --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 items-stretch gap-5 xl:grid-cols-2">

            {{-- ACTIVITÉS RÉCENTES --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">

                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0F2347]">
                        <x-admin.icon name="chart" class="text-blue-600" />
                        Mes activités récentes
                    </h2>

                    <a
                        href="{{ route('commercial.notifications.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Notifications &rarr;
                    </a>

                </div>

                <div class="divide-y divide-slate-100">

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
                                    {{ $activity['company'] }}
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

            {{-- ACTIONS RAPIDES --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <h2 class="mb-5 flex items-center gap-2 text-base font-bold text-[#0F2347]">
                    <x-admin.icon name="zap" class="text-blue-600" />
                    Actions rapides
                </h2>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">

                    <a
                        href="{{ route('commercial.exhibitors.create') }}"
                        class="flex min-h-32 flex-col items-center justify-center gap-3 rounded-xl bg-blue-50 p-3 text-center text-sm font-semibold text-blue-800 transition hover:bg-blue-100"
                    >
                        <span class="grid size-12 place-items-center rounded-xl bg-blue-100 text-blue-600">
                            <x-admin.icon name="user-plus" class="size-6" />
                        </span>

                        Ajouter un exposant
                    </a>

                    <a
                        href="{{ route('commercial.catalog.index') }}"
                        class="flex min-h-32 flex-col items-center justify-center gap-3 rounded-xl bg-violet-50 p-3 text-center text-sm font-semibold text-violet-800 transition hover:bg-violet-100"
                    >
                        <span class="grid size-12 place-items-center rounded-xl bg-violet-100 text-violet-600">
                            <x-admin.icon name="layers" class="size-6" />
                        </span>

                        Suivre les fiches catalogue
                    </a>

                    <a
                        href="{{ route('commercial.badges.index') }}"
                        class="flex min-h-32 flex-col items-center justify-center gap-3 rounded-xl bg-orange-50 p-3 text-center text-sm font-semibold text-orange-800 transition hover:bg-orange-100"
                    >
                        <span class="grid size-12 place-items-center rounded-xl bg-orange-100 text-orange-600">
                            <x-admin.icon name="badge" class="size-6" />
                        </span>

                        Gérer les badges
                    </a>

                    <a
                        href="{{ route('commercial.equipment-requests.index') }}"
                        class="flex min-h-32 flex-col items-center justify-center gap-3 rounded-xl bg-green-50 p-3 text-center text-sm font-semibold text-green-800 transition hover:bg-green-100"
                    >
                        <span class="grid size-12 place-items-center rounded-xl bg-green-100 text-green-600">
                            <x-admin.icon name="box" class="size-6" />
                        </span>

                        Traiter les demandes
                    </a>

                    <a
                        href="{{ route('commercial.finance.index') }}"
                        class="flex min-h-32 flex-col items-center justify-center gap-3 rounded-xl bg-indigo-50 p-3 text-center text-sm font-semibold text-indigo-800 transition hover:bg-indigo-100"
                    >
                        <span class="grid size-12 place-items-center rounded-xl bg-indigo-100 text-indigo-600">
                            <x-admin.icon name="file-pdf" class="size-6" />
                        </span>

                        Suivi devis, factures et paiements
                    </a>

                </div>

            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 5. SUIVI DES BADGES                  --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-7">

                <div class="flex flex-wrap items-start justify-between gap-3">

                    <div>
                        <h2 class="text-base font-bold text-[#0F2347]">
                            Progression générale des badges
                        </h2>

                        <p class="mt-1 text-xs text-slate-500">
                            Badges enregistrés par rapport au quota autorisé.
                        </p>
                    </div>

                    <span class="rounded-xl bg-blue-50 px-3 py-2 text-lg font-bold text-blue-700">
                        {{ $pct($badgeProgress) }}%
                    </span>

                </div>

                <div class="mt-5 grid grid-cols-3 gap-3">

                    <div class="rounded-xl bg-slate-50 p-3 text-center">
                        <p class="text-xs text-slate-500">Autorisés</p>
                        <p class="mt-1 text-xl font-bold text-[#0F2347]">
                            {{ $fmt($totalAuthorizedBadges) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3 text-center">
                        <p class="text-xs text-slate-500">Enregistrés</p>
                        <p class="mt-1 text-xl font-bold text-[#0F2347]">
                            {{ $fmt($totalRegisteredBadges) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3 text-center">
                        <p class="text-xs text-slate-500">Restants</p>
                        <p class="mt-1 text-xl font-bold text-[#0F2347]">
                            {{ $fmt($remainingBadges) }}
                        </p>
                    </div>

                </div>

                @if ($totalAuthorizedBadges > 0)

                    <div
                        class="mt-5 h-3 overflow-hidden rounded-full bg-slate-100"
                        role="progressbar"
                        aria-label="Remplissage des badges"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $badgeProgress }}"
                    >
                        <div
                            class="h-full rounded-full bg-blue-600"
                            style="width: {{ $badgeProgress }}%"
                        ></div>
                    </div>

                @else

                    <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">
                        Aucun quota de badges n'est encore attribué.
                    </p>

                @endif

                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">

                    <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-3">
                        <p class="text-xs text-emerald-700">Complet</p>
                        <p class="mt-1 text-xl font-bold text-emerald-800">
                            {{ $completedExhibitors }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-amber-100 bg-amber-50 p-3">
                        <p class="text-xs text-amber-700">Partiel</p>
                        <p class="mt-1 text-xl font-bold text-amber-800">
                            {{ $partialExhibitors }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-red-100 bg-red-50 p-3">
                        <p class="text-xs text-red-700">En attente</p>
                        <p class="mt-1 text-xl font-bold text-red-800">
                            {{ $pendingExhibitors }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-xs text-slate-600">Sans quota</p>
                        <p class="mt-1 text-xl font-bold text-slate-800">
                            {{ $noQuotaExhibitors }}
                        </p>
                    </div>

                </div>

            </article>

            {{-- EXPOSANTS À RELANCER --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-5">

                <h2 class="text-base font-bold text-[#0F2347]">
                    À relancer
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Exposants sans badge ou sans accès actif.
                </p>

                <div class="mt-4 flex flex-wrap gap-2 text-xs">
                    <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-600">
                        {{ $withoutAccessCount }} sans accès
                    </span>

                    <span class="rounded-full bg-red-50 px-3 py-1.5 text-red-700">
                        {{ $disabledAccessCount }} accès désactivés
                    </span>
                </div>

                <div class="mt-4 divide-y divide-slate-100">

                    @forelse ($followUpExhibitors as $exhibitor)

                        <a
                            href="{{ route('commercial.exhibitors.show', $exhibitor) }}"
                            class="flex items-center justify-between gap-3 py-3 hover:bg-slate-50"
                        >

                            <span class="min-w-0">

                                <span class="block truncate text-sm font-semibold text-[#0F2347]">
                                    {{ $exhibitor->company_name }}
                                </span>

                                <span class="block text-xs text-slate-500">
                                    {{ $exhibitor->access_status === 'active' ? 'Accès actif' : 'Accès à vérifier' }}
                                </span>

                            </span>

                            <span class="shrink-0 text-xs font-semibold text-blue-600">
                                Ouvrir &rarr;
                            </span>

                        </a>

                    @empty

                        <p class="py-8 text-center text-sm text-slate-500">
                            Rien à relancer
                        </p>

                    @endforelse

                </div>

            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 6. DEMANDES D'ASSISTANCE             --}}
        {{-- ===================================== --}}

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">

            {{-- STATISTIQUES ASSISTANCE --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-4">

                <div class="mb-4 flex items-center justify-between gap-3">

                    <h2 class="text-base font-bold text-[#0F2347]">
                        Suivi assistance
                    </h2>

                    <a
                        href="{{ route('commercial.support.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Ouvrir &rarr;
                    </a>

                </div>

                <div class="grid grid-cols-2 gap-3">

                    <div class="rounded-xl bg-blue-50 p-3">
                        <p class="text-xs text-slate-600">Demandes actives</p>
                        <p class="mt-1 text-2xl font-bold text-blue-700">
                            {{ $activeTickets }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-emerald-50 p-3">
                        <p class="text-xs text-slate-600">Résolues</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">
                            {{ $resolvedTickets }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-amber-50 p-3">
                        <p class="text-xs text-slate-600">En attente</p>
                        <p class="mt-1 text-2xl font-bold text-amber-700">
                            {{ $pendingTickets }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-violet-50 p-3">
                        <p class="text-xs text-slate-600">En cours</p>
                        <p class="mt-1 text-2xl font-bold text-violet-700">
                            {{ $inProgressTickets }}
                        </p>
                    </div>

                </div>

                <p class="mt-4 text-xs text-slate-500">
                    {{ $newTicketsToday }} nouvelle(s) demande(s) aujourd'hui.
                    {{ $resolvedTicketsThisMonth }} résolue(s) ce mois.
                </p>

            </article>

            {{-- DEMANDES RÉCENTES --}}

            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-8">

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">

                    <h2 class="text-base font-bold text-[#0F2347]">
                        Demandes d'assistance récentes
                    </h2>

                    <a
                        href="{{ route('commercial.support.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline"
                    >
                        Voir tout &rarr;
                    </a>

                </div>

                @if ($recentTickets->isNotEmpty())

                    <div class="min-w-0 overflow-x-auto">

                        <table class="w-full min-w-[580px] text-left text-sm">

                            <thead class="bg-slate-50 text-xs text-slate-600">

                                <tr>
                                    <th class="px-3 py-3">Exposant</th>
                                    <th class="px-3 py-3">Sujet</th>
                                    <th class="px-3 py-3">Statut</th>
                                    <th class="px-3 py-3">Action</th>
                                </tr>

                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                @foreach ($recentTickets as $ticket)

                                    @php
                                        $supportTone =
                                            $supportMeta[$ticket->status]
                                            ?? $supportMeta['pending'];
                                    @endphp

                                    <tr class="hover:bg-slate-50">

                                        <td class="px-3 py-4 font-semibold text-[#0F2347]">
                                            {{ $ticket->exhibitor?->company_name ?? 'Exposant' }}
                                        </td>

                                        <td class="px-3 py-4 text-slate-600">
                                            {{ $ticket->subject }}
                                        </td>

                                        <td class="px-3 py-4">

                                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $supportTone['class'] }}">
                                                {{ $supportTone['label'] }}
                                            </span>

                                        </td>

                                        <td class="px-3 py-4">

                                            <a
                                                href="{{ route('commercial.support.show', $ticket) }}"
                                                class="font-semibold text-blue-600 hover:underline"
                                            >
                                                Voir
                                            </a>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @else

                    <p class="py-10 text-center text-sm text-slate-500">
                          Aucune demande d&#039;assistance
                    </p>

                @endif

            </article>

        </section>

        {{-- ===================================== --}}
        {{-- 7. ÉVOLUTION DES DEMANDES            --}}
        {{-- ===================================== --}}

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="flex flex-wrap items-center justify-between gap-3">

                <div>

                    <h2 class="text-base font-bold text-[#0F2347]">
                        Évolution des demandes
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ $trendDays }} derniers jours
                    </p>

                </div>

                <form
                    method="GET"
                    action="{{ route('commercial.index') }}"
                >

                    <label for="trend-period" class="sr-only">
                        Période
                    </label>

                    <select
                        id="trend-period"
                        name="period"
                        onchange="this.form.submit()"
                        class="rounded-lg border-slate-200 text-sm"
                    >

                        @foreach ($trendPeriods as $days)

                            <option
                                value="{{ $days }}"
                                @selected($trendDays === $days)
                            >
                                {{ $days }} derniers jours
                            </option>

                        @endforeach

                    </select>

                    <noscript>
                        <button type="submit" class="mt-2 rounded-lg bg-blue-600 px-3 py-2 text-sm text-white">
                            Appliquer
                        </button>
                    </noscript>

                </form>

            </div>

            @php
                $trendTotal = (int) $ticketTrend->sum('count');
                $trendMax = max(
                    1,
                    (int) $ticketTrend->max('count')
                );
            @endphp

            @if ($trendTotal > 0)

                <div class="mt-5 flex h-40 items-end gap-1.5 overflow-hidden">

                    @foreach ($ticketTrend as $day)

                        <div class="flex h-full min-w-0 flex-1 flex-col justify-end">

                            <div
                                class="w-full rounded-t bg-blue-500"
                                style="height: {{ $day['count'] > 0 ? max(3, round($day['count'] / $trendMax * 100)) : 0 }}%;"
                                title="{{ $day['date']->format('d/m/Y') }} : {{ $day['count'] }} demandes"
                            ></div>

                        </div>

                    @endforeach

                </div>

                <div class="mt-2 flex justify-between text-xs text-slate-500">
                    <span>{{ $ticketTrend->first()['date']->format('d/m') }}</span>
                    <span>{{ $ticketTrend->last()['date']->format('d/m') }}</span>
                </div>

            @else

                <p class="mt-5 rounded-xl bg-slate-50 py-12 text-center text-sm text-slate-500">
                    Aucune demande sur cette période
                </p>

            @endif

        </section>


{{-- ============================================ --}}
{{-- 8. CONFÉRENCES & LOUNGE DES TECHNOLOGIES    --}}
{{-- ============================================ --}}

@php
    $slotTotal = $slotStats['total'];

    $eur = fn ($value) =>
        number_format((float) $value, 0, ',', ' ') . ' €';
@endphp

<section
    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
    aria-labelledby="slots-title"
>
    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <h2
                id="slots-title"
                class="flex items-center gap-2 text-lg font-bold text-[#0F2347]"
            >
                <x-admin.icon
                    name="calendar"
                    class="text-blue-600"
                />

                Conférences & Lounge des Technologies
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Suivi des réservations, du chiffre d'affaires
                et du remplissage des créneaux.
            </p>
        </div>

        <a
            href="{{ route('commercial.slots.index') }}"
            class="text-sm font-semibold text-blue-600 hover:underline"
        >
            Ouvrir le planning &rarr;
        </a>

    </div>

    @if ($slotTotal['total'] === 0)

        <p class="mt-5 rounded-xl bg-slate-50 px-4 py-4 text-sm text-slate-500">
            Aucun créneau n'est encore configuré.
        </p>

    @else

        {{-- STATISTIQUES PAR ESPACE --}}

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">

            @foreach ($slotStats['spaces'] as $space)

                <div class="min-w-0 rounded-xl border border-slate-100 bg-slate-50 p-4">

                    <p class="text-xs font-semibold text-slate-500">
                        {{ $space['label'] }}
                    </p>

                    <p class="mt-2 text-2xl font-extrabold text-[#0F2347]">
                        {{ $space['sold'] }}

                        <span class="text-sm font-medium text-slate-400">
                            / {{ $space['total'] }} vendus
                        </span>
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        {{ $eur($space['revenue']) }} HT
                        · {{ $space['options'] }} en option
                    </p>

                </div>

            @endforeach

            {{-- CA TOTAL --}}

            <div class="rounded-xl bg-violet-50 p-4">

                <p class="text-xs font-semibold text-violet-700">
                    CA conférences + lounge
                </p>

                <p class="mt-2 text-2xl font-extrabold text-violet-900">
                    {{ $eur($slotTotal['revenue']) }}
                </p>

                <p class="mt-1 text-xs text-violet-700">
                    HT · Réservé + payé
                </p>

            </div>

            {{-- CA ENCAISSÉ --}}

            <div class="rounded-xl bg-emerald-50 p-4">

                <p class="text-xs font-semibold text-emerald-700">
                    CA encaissé
                </p>

                <p class="mt-2 text-2xl font-extrabold text-emerald-900">
                    {{ $eur($slotTotal['collected']) }}
                </p>

                <p class="mt-1 text-xs text-emerald-700">
                    HT · Créneaux payés
                </p>

            </div>

        </div>

        {{-- TAUX DE REMPLISSAGE PAR JOUR --}}

        <div class="mt-7">

            <h3 class="text-sm font-bold text-[#0F2347]">
                Taux de remplissage par jour
            </h3>

            <div class="mt-4 space-y-4">

                @foreach ($slotStats['days'] as $day)

                    <div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">

                            <span class="font-semibold capitalize text-slate-700">
                                {{ $day['date']->locale('fr')->isoFormat('dddd D MMMM') }}
                            </span>

                            <span class="text-slate-500">
                                {{ $day['sold'] }} / {{ $day['total'] }}

                                <strong class="ml-2 text-[#0F2347]">
                                    {{ $pct($day['fill_rate']) }} %
                                </strong>
                            </span>

                        </div>

                        <div
                            class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-100"
                            role="progressbar"
                            aria-label="Remplissage du {{ $day['date']->format('d/m') }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $day['fill_rate'] }}"
                        >
                            <div
                                class="h-full rounded-full bg-blue-600"
                                style="width: {{ $day['fill_rate'] }}%;"
                            ></div>
                        </div>

                    </div>

                @endforeach

            </div>

        </div>

    @endif

</section>


    </div>

</x-commercial.layout>
