
@props(['commercial', 'commercialInitials'])

@php
    $navigation = [
        [
            'label' => 'Vue globale',
            'icon' => 'overview',
            'route' => 'commercial.index',
            'active' => request()->routeIs('commercial.index'),
        ],
        [
            'label' => 'Plan du Salon',
            'icon' => 'map',
            'route' => 'commercial.salon-plan.index',
            'active' => request()->routeIs('commercial.salon-plan.*'),
        ],
        [
            'label' => 'Mes exposants',
            'icon' => 'users',
            'route' => 'commercial.exhibitors.index',
            'active' => request()->routeIs('commercial.exhibitors.*'),
        ],
        [
            'label' => 'Fiches Catalogue',
            'icon' => 'layers',
            'route' => 'commercial.catalog.index',
            'active' => request()->routeIs('commercial.catalog.*'),
        ],
        [
            'label' => 'Publications exposants',
            'icon' => 'layers',
            'route' => 'commercial.social-publications.index',
            'active' => request()->routeIs('commercial.social-publications.*'),
        ],
        [
            'label' => 'Demandes de sponsoring',
            'icon' => 'badge',
            'route' => 'commercial.sponsorship.index',
            'active' => request()->routeIs('commercial.sponsorship.*'),
        ],
        [
            'label' => 'Précommandes',
            'icon' => 'layers',
            'route' => 'commercial.catering.orders.index',
            'active' => request()->routeIs('commercial.catering.*'),
        ],
        [
            'label' => 'Badges',
            'icon' => 'badge',
            'route' => 'commercial.badges.index',
            'active' => request()->routeIs('commercial.badges.*'),
        ],
        [
    'label' => 'Équipements',
    'icon' => 'box',
    'route' => 'commercial.equipements.index',
    'active' => request()->routeIs('commercial.equipements.*'),
],
[
    'label' => "Demandes d'équipements",
    'icon' => 'clipboard-check',
    'route' => 'commercial.equipment-requests.index',
    'active' => request()->routeIs('commercial.equipment-requests.*'),
],
        [
            'label' => 'Conférences & Lounge',
            'icon' => 'calendar',
            'route' => 'commercial.slots.index',
            'active' => request()->routeIs('commercial.slots.*', 'commercial.slot-requests.*'),
        ],
        [
            'label' => 'Assistance exposants',
            'icon' => 'inbox',
            'route' => 'commercial.support.index',
            'active' => request()->routeIs('commercial.support.*'),
        ],
        [
            'label' => 'Suivi financier',
            'icon' => 'file-pdf',
            'route' => 'commercial.finance.index',
            'active' => request()->routeIs('commercial.finance.*'),
        ],
        [
            'label' => 'Notifications',
            'icon' => 'bell',
            'route' => 'commercial.notifications.index',
            'active' => request()->routeIs('commercial.notifications.*'),
        ],
        [
            'label' => 'Mon profil',
            'icon' => 'settings',
            'route' => 'commercial.profile.edit',
            'active' => request()->routeIs('commercial.profile.*'),
        ],
    ];

    $labelsByRoute = [
        'commercial.equipements.index' => "\u{00C9}quipements",
        'commercial.equipment-requests.index' => "Demandes d'\u{00E9}quipements",
        'commercial.slots.index' => "Conf\u{00E9}rences & Lounge",
    ];

    foreach ($navigation as &$item) {
        $item['label'] = $labelsByRoute[$item['route']] ?? $item['label'];
    }
    unset($item);

    $directRoutes = [
        'commercial.index',
        'commercial.salon-plan.index',
        'commercial.slots.index',
        'commercial.support.index',
        'commercial.finance.index',
        'commercial.notifications.index',
        'commercial.profile.edit',
    ];

    $directNavigation = array_values(array_filter(
        $navigation,
        fn (array $item): bool => in_array($item['route'], $directRoutes, true)
    ));

    $navigationGroups = collect([
        [
            'key' => 'exhibitors',
            'label' => 'Gestion exposants',
            'icon' => 'users',
            'routes' => [
                'commercial.exhibitors.index',
                'commercial.catalog.index',
                'commercial.social-publications.index',
                'commercial.badges.index',
            ],
        ],
        [
            'key' => 'sponsorship',
            'label' => 'Sponsoring',
            'icon' => 'badge',
            'routes' => ['commercial.sponsorship.index'],
        ],
        [
            'key' => 'catering',
            'label' => 'Catering',
            'icon' => 'layers',
            'routes' => ['commercial.catering.orders.index'],
        ],
        [
            'key' => 'equipment',
            'label' => "\u{00C9}quipements",
            'icon' => 'box',
            'routes' => [
                'commercial.equipements.index',
                'commercial.equipment-requests.index',
            ],
        ],
    ])->map(function (array $group) use ($navigation): array {
        $group['items'] = array_values(array_filter(
            $navigation,
            fn (array $item): bool => in_array($item['route'], $group['routes'], true)
        ));
        $group['active'] = collect($group['items'])->contains('active', true);
        unset($group['routes']);

        return $group;
    })->all();
@endphp

@php
    // Compteurs affichés dans la navigation (données du commercial connecté uniquement).
    $navCounts = [
        'commercial.support.index' => \App\Models\SupportTicket::query()
            ->unreadForCommercial((int) $commercial->id)
            ->count(),
        'commercial.notifications.index' => $commercial->unreadNotifications()->count(),
    ];
    $navCountLabels = [
        'commercial.support.index' => 'demande(s) avec message(s) non lu(s)',
        'commercial.notifications.index' => 'notification(s) non lue(s)',
    ];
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
        {{ $title ?? 'Espace Commercial | Refrigair Expo 2027' }}
    </title>

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('assets/images/icons/favicon_io.png') }}"
    >

    <style>
        .commercial-sidebar-scroll {
            scrollbar-color: rgb(100 116 139 / 55%) transparent;
            scrollbar-width: thin;
        }

        .commercial-sidebar-scroll::-webkit-scrollbar {
            width: 6px;
        }

        .commercial-sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .commercial-sidebar-scroll::-webkit-scrollbar-thumb {
            border-radius: 999px;
            background: rgb(100 116 139 / 55%);
        }

        .commercial-sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: rgb(148 163 184 / 75%);
        }
    </style>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

</head>

<body class="min-h-screen bg-[#F5F7FB] font-sans text-slate-900 antialiased">


    {{-- ===================================================== --}}
    {{-- DESKTOP SIDEBAR --}}
    {{-- ===================================================== --}}

    <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col overflow-x-hidden bg-[#0F2347] px-5 py-5 md:flex">


        {{-- LOGO --}}

        <a
            href="{{ route('commercial.index') }}"
            class="flex min-h-16 items-center justify-center rounded-xl px-2 py-2"
            aria-label="Refrigair Expo 2027"
        >

            <img
                src="{{ asset('assets/images/Refrigairexpo-February-2-4-2027-OFEC-Casablanca-Morocco-logo-8.png') }}"
                alt="Refrigair Expo 2027"
                class="max-h-14 w-full max-w-[220px] object-contain"
            >

        </a>


        {{-- NAVIGATION --}}

        @include('components.commercial.partials.sidebar-navigation', [
            'directNavigation' => $directNavigation,
            'navigationGroups' => $navigationGroups,
            'navCounts' => $navCounts,
            'navCountLabels' => $navCountLabels,
            'instance' => 'desktop',
            'navigationLabel' => 'Navigation commerciale',
        ])


        {{-- SIDEBAR FOOTER --}}

        <div class="shrink-0 rounded-xl border border-white/10 bg-white/5 p-3">

            <div class="flex items-center gap-3">

                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white/10 text-white">

                    <x-admin.icon
                        name="inbox"
                        class="size-5"
                    />

                </span>

                <div>

                    <p class="text-sm font-bold text-white">

                        Assistance exposants

                    </p>

                    <p class="mt-1 text-xs text-blue-200">

                        Suivi de vos clients

                    </p>

                </div>

            </div>

            <a
                href="{{ route('commercial.support.index') }}"
                class="mt-3 block rounded-xl bg-[#2563EB] px-4 py-2.5 text-center text-sm font-bold text-white transition hover:bg-blue-600"
            >

                Voir les demandes

            </a>

        </div>

    </aside>


    {{-- ===================================================== --}}
    {{-- MAIN AREA --}}
    {{-- ===================================================== --}}

    <div class="min-h-screen md:pl-72">


        {{-- HEADER --}}

        <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 px-4 py-3 backdrop-blur md:px-8">

            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">


                {{-- MOBILE MENU --}}

                <details class="relative md:hidden">

                    <summary
                        class="grid size-10 cursor-pointer list-none place-items-center rounded-lg border border-slate-200 text-slate-700"
                        aria-label="Ouvrir le menu"
                    >

                        <x-admin.icon
                            name="menu"
                            class="size-5"
                        />

                    </summary>

                    <div class="commercial-sidebar-scroll absolute left-0 top-12 z-50 max-h-[80vh] w-72 max-w-[calc(100vw-2rem)] overflow-x-hidden overflow-y-auto rounded-xl bg-[#0F2347] p-3 shadow-xl">
                        @include('components.commercial.partials.sidebar-navigation', [
                            'directNavigation' => $directNavigation,
                            'navigationGroups' => $navigationGroups,
                            'navCounts' => $navCounts,
                            'navCountLabels' => $navCountLabels,
                            'instance' => 'mobile',
                            'navigationLabel' => 'Navigation mobile commerciale',
                        ])
                    </div>

                </details>


                {{-- HEADER TITLE --}}

                <p class="hidden text-sm font-medium text-slate-500 sm:block">

                    Espace Commercial · Refrigair Expo 2027

                </p>


                {{-- HEADER RIGHT --}}

                <div class="ml-auto flex items-center gap-2 sm:gap-4">


                    {{-- LIVE NOTIFICATIONS --}}

                    <x-notifications.live
                        :user="$commercial"
                        index-route="commercial.notifications.index"
                        open-route="commercial.notifications.open"
                    />


                    {{-- ASSISTANCE SHORTCUT --}}

                    <a
                        href="{{ route('commercial.support.index') }}"
                        class="grid size-10 place-items-center rounded-lg text-slate-600 transition hover:bg-blue-50 hover:text-blue-700"
                        title="Assistance exposants"
                        aria-label="Assistance exposants"
                    >

                        <x-admin.icon
                            name="inbox"
                            class="size-5"
                        />

                    </a>


                    {{-- COMMERCIAL NAME --}}

                    <div class="hidden text-right sm:block">

                        <p class="text-sm font-semibold text-slate-800">

                            {{ $commercial->name }}

                        </p>

                        <p class="text-xs text-slate-500">

                            Commercial

                        </p>

                    </div>


                    {{-- PROFILE PHOTO --}}

                    <a
                        href="{{ route('commercial.profile.edit') }}"
                        class="block size-11 shrink-0 overflow-hidden rounded-full border-2 border-white shadow-sm ring-1 ring-slate-200 transition hover:ring-blue-400"
                        title="Mon profil"
                        aria-label="Accéder à mon profil"
                    >

                        @if ($commercial->profile_photo_url)

                            <img
                                src="{{ $commercial->profile_photo_url }}"
                                alt="Photo de {{ $commercial->name }}"
                                class="h-full w-full object-cover"
                            >

                        @else

                            <span class="grid h-full w-full place-items-center bg-[#0F2347] text-sm font-bold text-white">

                                {{ $commercialInitials }}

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


        {{-- ===================================================== --}}
        {{-- PAGE CONTENT --}}
        {{-- ===================================================== --}}

        <main class="mx-auto max-w-7xl px-4 py-7 md:px-8 md:py-9">

            {{ $slot }}

        </main>

    </div>

    <x-ui.toast />
</body>
</html>
