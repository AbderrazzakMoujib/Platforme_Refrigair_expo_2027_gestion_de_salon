
@props(['admin', 'adminInitials'])

@php
    $isTechnical = $admin->role === \App\Enums\UserRole::ResponsableTechnique;
    $workspaceName = $isTechnical ? 'Responsable Technique' : 'Administrateur';
    $dashboardRoute = $isTechnical ? 'responsable-technique.dashboard' : 'admin.index';
    $profileRoute = $isTechnical ? 'responsable-technique.profile' : 'admin.parametres.index';
    $notificationIndexRoute = $isTechnical ? 'responsable-technique.notifications.index' : 'admin.notifications.index';
    $notificationOpenRoute = $isTechnical ? 'responsable-technique.notifications.open' : 'admin.notifications.open';
    /*
    |--------------------------------------------------------------------------
    | NAVIGATION ADMINISTRATEUR
    |--------------------------------------------------------------------------
    | Organisation en groupes repliables.
    | Toutes les routes existantes sont conservées.
    */

    $dashboard = [
        'label' => 'Vue globale',
        'icon' => 'overview',
        'route' => $dashboardRoute,
        'active' => request()->routeIs('admin.index', 'responsable-technique.dashboard'),
    ];

    $navigationGroups = [
        [
            'title' => 'Gestion des acteurs',
            'items' => [
                [
                    'label' => 'Commerciaux',
                    'icon' => 'users',
                    'route' => 'admin.commerciaux.index',
                    'active' => request()->routeIs('admin.commerciaux.*'),
                ],
                [
                    'label' => 'Responsables Conférences',
                    'icon' => 'users',
                    'route' => 'admin.responsables-conferences.index',
                    'active' => request()->routeIs('admin.responsables-conferences.*'),
                ],
                [
                    'label' => 'Responsables Techniques',
                    'icon' => 'users',
                    'route' => 'admin.responsables-techniques.index',
                    'active' => request()->routeIs('admin.responsables-techniques.*'),
                ],
                [
                    'label' => 'Équipe Finance',
                    'icon' => 'users',
                    'route' => 'admin.finance.index',
                    'active' => request()->routeIs('admin.finance.*'),
                ],
                [
                    'label' => 'Exposants',
                    'icon' => 'storefront',
                    'route' => 'admin.exposants.index',
                    'active' => request()->routeIs('admin.exposants.*'),
                ],
                [
                    'label' => 'Fiches Catalogue',
                    'icon' => 'layers',
                    'route' => 'admin.catalog.index',
                    'active' => request()->routeIs('admin.catalog.*'),
                ],
                [
                    'label' => 'Publications exposants',
                    'icon' => 'layers',
                    'route' => 'admin.social-publications.index',
                    'active' => request()->routeIs('admin.social-publications.*'),
                ],
            ],
        ],
        [
            'title' => 'Organisation du salon',
            'items' => [
                [
                    'label' => 'Salons',
                    'icon' => 'calendar',
                    'route' => 'admin.salons.index',
                    'active' => request()->routeIs('admin.salons.*'),
                ],
                [
                    'label' => 'Plan du Salon',
                    'icon' => 'map',
                    'route' => 'admin.salon-plan.index',
                    'active' => request()->routeIs('admin.salon-plan.*'),
                ],
                [
                    'label' => 'Conférences & Lounge',
                    'icon' => 'calendar',
                    'route' => 'admin.slots.index',
                    'active' => request()->routeIs('admin.slots.*'),
                ],
                [
                    'label' => 'Équipements',
                    'icon' => 'box',
                    'route' => 'admin.equipements.index',
                    'active' => request()->routeIs('admin.equipements.*'),
                ],
                [
                    'label' => 'Demandes d’équipements',
                    'icon' => 'inbox',
                    'route' => 'admin.demandes.index',
                    'active' => request()->routeIs('admin.demandes.*'),
                ],
                [
                    'label' => 'Gestion des devis',
                    'icon' => 'file-pdf',
                    'route' => 'admin.quotes.index',
                    'active' => request()->routeIs('admin.quotes.*'),
                ],
                [
                    'label' => 'Factures & paiements',
                    'icon' => 'file-pdf',
                    'route' => 'admin.invoices.index',
                    'active' => request()->routeIs('admin.invoices.*'),
                ],
                [
                    'label' => 'Options de visibilitÃ©',
                    'icon' => 'camera',
                    'route' => 'admin.visibility-options.index',
                    'active' => request()->routeIs('admin.visibility-options.*'),
                ],
                [
                    'label' => 'Badges',
                    'icon' => 'badge',
                    'route' => 'admin.badges.index',
                    'active' => request()->routeIs('admin.badges.*'),
                ],
            ],
        ],
        [
            'title' => 'Catering',
            'items' => [
                ['label' => 'Tableau de bord Catering', 'icon' => 'overview', 'route' => 'admin.catering.dashboard', 'active' => request()->routeIs('admin.catering.dashboard')],
                ['label' => 'Précommandes', 'icon' => 'inbox', 'route' => 'admin.catering.orders.index', 'active' => request()->routeIs('admin.catering.orders.*')],
                ['label' => 'Menus & Formules', 'icon' => 'layers', 'route' => 'admin.catering.products.index', 'active' => request()->routeIs('admin.catering.products.*')],
                ['label' => 'Export Excel', 'icon' => 'download', 'route' => 'admin.catering.export', 'active' => request()->routeIs('admin.catering.export')],
                ['label' => 'Paramètres', 'icon' => 'settings', 'route' => 'admin.catering.settings.index', 'active' => request()->routeIs('admin.catering.settings.*')],
            ],
        ],
        [
            'title' => 'Suivi & Administration',
            'items' => [
                [
                    'label' => 'Statistiques',
                    'icon' => 'chart',
                    'route' => 'admin.statistiques.index',
                    'active' => request()->routeIs('admin.statistiques.*'),
                ],
                [
                    'label' => 'Suivi assistance',
                    'icon' => 'inbox',
                    'route' => 'admin.support.index',
                    'active' => request()->routeIs('admin.support.*'),
                ],
                [
                    'label' => 'Demandes de sponsoring',
                    'icon' => 'badge',
                    'route' => 'admin.sponsorship.index',
                    'active' => request()->routeIs('admin.sponsorship.*'),
                ],
                [
                    'label' => 'Notifications',
                    'icon' => 'bell',
                    'route' => 'admin.notifications.index',
                    'active' => request()->routeIs('admin.notifications.*'),
                ],
                [
                    'label' => 'Paramètres',
                    'icon' => 'settings',
                    'route' => 'admin.parametres.index',
                    'active' => request()->routeIs('admin.parametres.*'),
                ],
            ],
        ],
    ];

    if ($isTechnical) {
        $navigationGroups[] = [
            'title' => 'Suivi technique',
            'items' => [
                ['label' => 'Vue technique', 'icon' => 'overview', 'route' => 'responsable-technique.overview', 'active' => request()->routeIs('responsable-technique.overview')],
                ['label' => 'Catalogue équipements', 'icon' => 'box', 'route' => 'responsable-technique.equipment', 'active' => request()->routeIs('responsable-technique.equipment')],
                ['label' => 'Suivi commerciaux', 'icon' => 'users', 'route' => 'responsable-technique.commercials', 'active' => request()->routeIs('responsable-technique.commercial*')],
                ['label' => 'Consultation conférences', 'icon' => 'calendar', 'route' => 'responsable-technique.conferences', 'active' => request()->routeIs('responsable-technique.conferences')],
            ],
        ];
    }

    // Ouvrir automatiquement le groupe de la page active.
    foreach ($navigationGroups as &$group) {
        $group['active'] = collect($group['items'])
            ->contains(fn ($item) => $item['active']);
    }
    unset($group);
@endphp

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>
        {{ $title ?? ($isTechnical ? 'Responsable Technique | Refrigair Expo 2027' : 'Administration | Refrigair Expo 2027') }}
    </title>

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('assets/images/icons/favicon_io.png') }}"
    >

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="min-h-screen bg-[#F5F7FB] font-sans text-slate-900 antialiased">

    {{-- ===================================== --}}
    {{-- SIDEBAR DESKTOP                       --}}
    {{-- ===================================== --}}

    <aside
        class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col bg-[#0F2347] md:flex"
    >

        {{-- LOGO --}}

        <div class="shrink-0 border-b border-white/10 px-5 py-5">

            <a
                href="{{ route($dashboardRoute) }}"
                class="flex min-h-16 items-center justify-center rounded-xl px-2"
                aria-label="Refrigair Expo 2027"
            >
                <img
                    src="{{ asset('assets/images/Refrigairexpo-February-2-4-2027-OFEC-Casablanca-Morocco-logo-8.png') }}"
                    alt="Refrigair Expo 2027"
                    class="block max-h-14 w-full max-w-[220px] object-contain"
                >
            </a>

        </div>

        {{-- NAVIGATION --}}

        <nav
            class="min-h-0 flex-1 space-y-5 overflow-y-auto px-4 py-5"
            aria-label="Navigation {{ $workspaceName }}"
        >

            {{-- TABLEAU DE BORD --}}

            <div class="space-y-2">

                <p class="px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-blue-200/65">
                    Tableau de bord
                </p>

                <x-admin.sidebar-link
                    :label="$dashboard['label']"
                    :icon="$dashboard['icon']"
                    :href="route($dashboard['route'])"
                    :active="$dashboard['active']"
                    :available="true"
                />

            </div>

            {{-- GROUPES ACCORDION --}}

            @foreach ($navigationGroups as $group)

                <details
                    class="group border-t border-white/10 pt-4"
                    @if ($group['active']) open @endif
                >

                    <summary
                        class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-lg px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-blue-200 transition hover:bg-white/5 hover:text-white [&::-webkit-details-marker]:hidden"
                    >

                        <span>
                            {{ $group['title'] }}
                        </span>

                        <svg
                            class="size-4 shrink-0 transition-transform duration-200 group-open:rotate-180"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                    </summary>

                    <div class="mt-2 space-y-1">

                        @foreach ($group['items'] as $item)

                            <x-admin.sidebar-link
                                :label="$item['label']"
                                :icon="$item['icon']"
                                :href="route($item['route'])"
                                :active="$item['active']"
                                :available="true"
                            />

                        @endforeach

                    </div>

                </details>

            @endforeach

        </nav>

        {{-- FOOTER SIMPLE --}}

        <div class="shrink-0 border-t border-white/10 px-5 py-4">

            <div class="flex items-center gap-3">

                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white/10 text-blue-100">
                    <x-admin.icon name="settings" class="size-5"/>
                </span>

                <div class="min-w-0">
                    <p class="text-xs font-semibold text-white">
                        {{ $workspaceName }}
                    </p>

                    <p class="mt-0.5 text-[11px] text-blue-200/70">
                        Refrigair Expo 2027
                    </p>
                </div>

            </div>

        </div>

    </aside>

    {{-- ===================================== --}}
    {{-- MAIN AREA                             --}}
    {{-- ===================================== --}}

    <div class="min-h-screen md:pl-72">

        {{-- HEADER --}}

        <header
            class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 px-4 py-3 backdrop-blur md:px-8"
        >

            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">

                {{-- MOBILE MENU --}}

                <details class="group relative md:hidden">

                    <summary
                        class="grid size-10 cursor-pointer list-none place-items-center rounded-lg border border-slate-200 text-slate-700 [&::-webkit-details-marker]:hidden"
                        aria-label="Ouvrir le menu"
                    >
                        <x-admin.icon name="menu" class="size-5"/>
                    </summary>

                    <div
                        class="absolute left-0 top-12 z-50 max-h-[80vh] w-72 overflow-y-auto rounded-xl bg-[#0F2347] p-4 shadow-xl"
                    >

                        <nav
                            class="space-y-5"
                            aria-label="Navigation mobile {{ $workspaceName }}"
                        >

                            {{-- MOBILE DASHBOARD --}}

                            <div class="space-y-2">

                                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-blue-200/70">
                                    Tableau de bord
                                </p>

                                <x-admin.sidebar-link
                                    :label="$dashboard['label']"
                                    :icon="$dashboard['icon']"
                                    :href="route($dashboard['route'])"
                                    :active="$dashboard['active']"
                                    :available="true"
                                />

                            </div>

                            {{-- MOBILE GROUPES --}}

                            @foreach ($navigationGroups as $group)

                                <details
                                    class="group border-t border-white/10 pt-3"
                                    @if ($group['active']) open @endif
                                >

                                    <summary
                                        class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-lg px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-blue-200 hover:bg-white/5 [&::-webkit-details-marker]:hidden"
                                    >

                                        <span>
                                            {{ $group['title'] }}
                                        </span>

                                        <svg
                                            class="size-4 shrink-0 transition-transform duration-200 group-open:rotate-180"
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path d="m6 9 6 6 6-6"/>
                                        </svg>

                                    </summary>

                                    <div class="mt-2 space-y-1">

                                        @foreach ($group['items'] as $item)

                                            <x-admin.sidebar-link
                                                :label="$item['label']"
                                                :icon="$item['icon']"
                                                :href="route($item['route'])"
                                                :active="$item['active']"
                                                :available="true"
                                            />

                                        @endforeach

                                    </div>

                                </details>

                            @endforeach

                        </nav>

                    </div>

                </details>

                {{-- HEADER TITLE --}}

                <p class="hidden text-sm font-medium text-slate-500 sm:block">
                    Espace {{ $workspaceName }} · Refrigair Expo 2027
                </p>

                {{-- HEADER RIGHT --}}

                <div class="ml-auto flex items-center gap-2 sm:gap-4">

                    {{-- LIVE NOTIFICATIONS --}}

                    <x-notifications.live
                        :user="$admin"
                        :index-route="$notificationIndexRoute"
                        :open-route="$notificationOpenRoute"
                    />

                    {{-- ADMIN NAME --}}

                    <div class="hidden text-right sm:block">

                        <p class="text-sm font-semibold text-slate-800">
                            {{ $admin->name }}
                        </p>

                        <p class="text-xs text-slate-500">
                            {{ $workspaceName }}
                        </p>

                    </div>

                    {{-- PROFILE PHOTO --}}

                    <a
                        href="{{ route($profileRoute) }}"
                        class="block size-11 shrink-0 overflow-hidden rounded-full border-2 border-white shadow-sm ring-1 ring-slate-200 transition hover:ring-blue-400"
                        title="Mon profil"
                        aria-label="Accéder à mon profil"
                    >

                        @if ($admin->profile_photo_url)

                            <img
                                src="{{ $admin->profile_photo_url }}"
                                alt="Photo de {{ $admin->name }}"
                                class="h-full w-full object-cover"
                            >

                        @else

                            <span class="grid h-full w-full place-items-center bg-[#0F2347] text-sm font-bold text-white">
                                {{ $adminInitials }}
                            </span>

                        @endif

                    </a>

                    {{-- LOGOUT --}}

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700"
                        >

                            <x-admin.icon
                                name="logout"
                                class="size-4"
                            />

                            <span class="hidden sm:inline">
                                Déconnexion
                            </span>

                        </button>

                    </form>

                </div>

            </div>

        </header>

        {{-- ===================================== --}}
        {{-- CONTENT                              --}}
        {{-- ===================================== --}}

        <main class="mx-auto max-w-7xl px-4 py-7 md:px-8 md:py-9">

            {{ $slot }}

        </main>

    </div>

    <x-ui.toast />

</body>
</html>
