
@props(['user', 'title' => 'Espace Finance'])

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} | Refrigair Expo 2027</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F5F7FB] text-slate-900 antialiased">

    @php
        $unreadNotificationCount = $user->unreadNotifications()->count();

        $unreadMessageCount = $user->unreadNotifications()
            ->get()
            ->filter(fn ($notification) => in_array(
                $notification->data['type'] ?? null,
                ['quote_revision_requested', 'quote_message'],
                true
            ))
            ->count();

        $navigation = [
            [
                'Vue globale',
                'finance.dashboard',
                'finance.dashboard',
                'overview',
            ],
            [
                'Demandes de devis',
                'finance.quotes.index',
                'finance.quotes.*',
                'file-pdf',
            ],
            [
                'Demandes de facture',
                'finance.invoices.index',
                'finance.invoices.*',
                'file-pdf',
            ],
            [
                'Paiements à vérifier',
                'finance.payment-declarations.index',
                'finance.payment-declarations.*',
                'badge',
            ],
            [
                'Messagerie',
                'finance.messages.index',
                'finance.messages.*',
                'inbox',
            ],
            [
                'Notifications',
                'finance.notifications.index',
                'finance.notifications.*',
                'bell',
            ],
            [
                'Mon profil',
                'finance.profile',
                'finance.profile*',
                'user',
            ],
        ];
    @endphp

    <div class="min-h-screen md:flex">

        {{-- SIDEBAR --}}
        <aside class="relative z-10 w-full shrink-0 overflow-hidden bg-[#0F2347] text-white md:fixed md:inset-y-0 md:w-72">

            <div
                class="pointer-events-none absolute -right-20 top-36 size-64 rounded-full bg-blue-500/10 blur-3xl"
                aria-hidden="true"
            ></div>

            <div
                class="pointer-events-none absolute -left-24 bottom-28 size-56 rounded-full bg-cyan-400/10 blur-3xl"
                aria-hidden="true"
            ></div>

            <div class="relative flex min-h-full flex-col md:h-screen">

                {{-- LOGO --}}
                <div class="border-b border-white/10 px-5 py-6">

                    <a
                        href="{{ route('finance.dashboard') }}"
                        class="block rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-400"
                        aria-label="Accueil Finance REFRIGAIR EXPO 2027"
                    >
                        <img
                            src="{{ asset('assets/images/Refrigairexpo-February-2-4-2027-OFEC-Casablanca-Morocco-logo-8.png') }}"
                            alt="Refrigair Expo 2027"
                            class="mx-auto h-14 max-w-full object-contain"
                        >
                    </a>

                    <p class="mt-4 text-center text-[11px] font-bold uppercase tracking-[.2em] text-blue-200">
                        Espace Finance
                    </p>
                </div>

                {{-- NAVIGATION --}}
                <nav
                    class="flex gap-2 overflow-x-auto p-3 md:block md:flex-1 md:space-y-2 md:overflow-y-auto md:p-4"
                    aria-label="Navigation Finance"
                >

                    @foreach ($navigation as [$label, $route, $active, $icon])

                        @php
                            $isActive = request()->routeIs($active);
                        @endphp

                        <a
                            href="{{ route($route) }}"
                            @class([
                                'group flex shrink-0 items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition duration-200 md:w-full',
                                'bg-blue-600 text-white shadow-lg shadow-blue-950/30 ring-1 ring-inset ring-white/15' => $isActive,
                                'text-blue-100 hover:bg-white/10 hover:text-white' => ! $isActive,
                            ])
                            @if ($isActive) aria-current="page" @endif
                        >

                            <span
                                @class([
                                    'grid size-9 shrink-0 place-items-center rounded-lg transition',
                                    'bg-white/15 text-white' => $isActive,
                                    'bg-white/5 text-blue-200 group-hover:bg-white/10 group-hover:text-white' => ! $isActive,
                                ])
                            >
                                <x-admin.icon :name="$icon" class="size-5"/>
                            </span>

                            <span class="min-w-0 flex-1">
                                {{ $label }}
                            </span>

                            {{-- MESSAGERIE COUNT --}}
                            @if (
                                $route === 'finance.messages.index'
                                && $unreadMessageCount > 0
                            )
                                <span
                                    class="grid min-w-6 shrink-0 place-items-center rounded-full bg-rose-500 px-1.5 py-1 text-[11px] font-extrabold text-white"
                                    aria-label="{{ $unreadMessageCount }} notifications de messagerie non lues"
                                >
                                    {{ $unreadMessageCount > 99 ? '99+' : $unreadMessageCount }}
                                </span>
                            @endif

                            {{-- NOTIFICATIONS COUNT --}}
                            @if (
                                $route === 'finance.notifications.index'
                                && $unreadNotificationCount > 0
                            )
                                <span
                                    class="grid min-w-6 shrink-0 place-items-center rounded-full bg-blue-500 px-1.5 py-1 text-[11px] font-extrabold text-white"
                                >
                                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                                </span>
                            @endif

                        </a>

                    @endforeach

                </nav>

                {{-- SIDEBAR ACCOUNT --}}
                <div class="relative border-t border-white/10 p-4 md:mt-auto">

                    <div class="rounded-2xl border border-white/10 bg-white/[.06] p-4">

                        <div class="flex min-w-0 items-center gap-3">

                            <x-profile-avatar
                                :user="$user"
                                class="size-10 shrink-0 border border-white/20 text-xs"
                            />

                            <div class="min-w-0">

                                <p class="truncate text-sm font-bold text-white">
                                    {{ $user->name }}
                                </p>

                                <p class="truncate text-xs text-blue-200">
                                    {{ $user->email }}
                                </p>

                            </div>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                            class="mt-4"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 px-3 py-2.5 text-sm font-semibold text-blue-100 transition hover:border-white/25 hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-blue-400"
                            >
                                <x-admin.icon name="logout" class="size-4"/>
                                Déconnexion
                            </button>
                        </form>

                    </div>
                </div>

            </div>
        </aside>

        {{-- MAIN CONTENT --}}
        <main class="min-w-0 flex-1 md:ml-72">

            {{-- TOPBAR --}}
            <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/95 shadow-sm shadow-slate-900/[.02] backdrop-blur">

                <div class="mx-auto flex h-[72px] max-w-[1440px] items-center justify-between gap-3 px-4 sm:px-6 xl:px-10">

                    {{-- APP TITLE --}}
                    <div class="flex min-w-0 items-center gap-2.5 text-sm sm:gap-3.5">

                        <span class="shrink-0 font-extrabold text-[#0F2347]">
                            Espace Finance
                        </span>

                        <span
                            class="h-6 w-px shrink-0 bg-slate-200"
                            aria-hidden="true"
                        ></span>

                        <span class="hidden truncate font-medium text-slate-500 sm:inline">
                            Refrigair Expo 2027
                        </span>

                    </div>

                    {{-- RIGHT ACTIONS --}}
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">

                        {{-- LIVE NOTIFICATIONS --}}
                        <x-notifications.live
                            :user="$user"
                            indexRoute="finance.notifications.index"
                            openRoute="finance.notifications.open"
                        />

                        {{-- PROFILE MENU --}}
                        <details
                            id="finance-profile-menu"
                            class="group relative"
                        >

                            <summary
                                class="flex list-none cursor-pointer items-center gap-2 rounded-xl p-1.5 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 sm:gap-3 [&::-webkit-details-marker]:hidden"
                                aria-label="Ouvrir le menu du profil"
                            >

                                <x-profile-avatar
                                    :user="$user"
                                    class="size-10 border border-slate-200 text-xs shadow-sm"
                                />

                                <span class="hidden min-w-0 text-left sm:block">

                                    <span class="block max-w-36 truncate text-sm font-extrabold text-[#0F2347]">
                                        {{ $user->name }}
                                    </span>

                                    <span class="mt-0.5 block text-xs font-medium text-slate-500">
                                        Département Finance
                                    </span>

                                </span>

                                <svg
                                    class="hidden size-4 shrink-0 text-slate-400 transition group-open:rotate-180 sm:block"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="24"
                                    height="24"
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

                            {{-- PROFILE DROPDOWN --}}
                            <div
                                class="absolute right-0 top-full z-30 mt-2 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10"
                                role="menu"
                                aria-label="Menu du profil"
                            >

                                {{-- MOBILE ACCOUNT DETAILS --}}
                                <div class="border-b border-slate-100 px-3 py-2.5 sm:hidden">

                                    <p class="truncate text-sm font-extrabold text-[#0F2347]">
                                        {{ $user->name }}
                                    </p>

                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Département Finance
                                    </p>

                                </div>

                                {{-- PROFILE LINK --}}
                                <a
                                    href="{{ route('finance.profile') }}"
                                    role="menuitem"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-800 focus:bg-blue-50 focus:outline-none"
                                >
                                    <x-admin.icon name="user" class="size-4"/>
                                    Mon profil
                                </a>

                                {{-- MESSAGERIE LINK --}}
                                <a
                                    href="{{ route('finance.messages.index') }}"
                                    role="menuitem"
                                    class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-800 focus:bg-blue-50 focus:outline-none"
                                >

                                    <span class="flex items-center gap-3">
                                        <x-admin.icon name="inbox" class="size-4"/>
                                        Messagerie
                                    </span>

                                    @if ($unreadMessageCount > 0)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-extrabold text-rose-700">
                                            {{ $unreadMessageCount }}
                                        </span>
                                    @endif

                                </a>

                                {{-- NOTIFICATIONS LINK --}}
                                <a
                                    href="{{ route('finance.notifications.index') }}"
                                    role="menuitem"
                                    class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-800 focus:bg-blue-50 focus:outline-none"
                                >

                                    <span class="flex items-center gap-3">
                                        <x-admin.icon name="bell" class="size-4"/>
                                        Notifications
                                    </span>

                                    @if ($unreadNotificationCount > 0)
                                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-extrabold text-blue-800">
                                            {{ $unreadNotificationCount }}
                                        </span>
                                    @endif

                                </a>

                                {{-- LOGOUT --}}
                                <form
                                    method="POST"
                                    action="{{ route('logout') }}"
                                    class="mt-1 border-t border-slate-100 pt-1"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        role="menuitem"
                                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:bg-rose-50 focus:outline-none"
                                    >
                                        <x-admin.icon name="logout" class="size-4"/>
                                        Déconnexion
                                    </button>

                                </form>

                            </div>
                        </details>

                    </div>

                </div>
            </header>

            {{-- PAGE CONTENT --}}
            <div class="p-4 sm:p-6 md:p-8 xl:p-10">

                <div class="mx-auto max-w-[1440px]">

                    <x-ui.toast />

                    {{ $slot }}

                </div>

            </div>

        </main>

    </div>

    {{-- PROFILE DROPDOWN SCRIPT --}}
    <script>
        (() => {
            const menu = document.getElementById(
                'finance-profile-menu'
            );

            if (!menu) return;

            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target)) {
                    menu.open = false;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && menu.open) {
                    menu.open = false;
                    menu.querySelector('summary')?.focus();
                }
            });
        })();
    </script>

</body>
</html>
