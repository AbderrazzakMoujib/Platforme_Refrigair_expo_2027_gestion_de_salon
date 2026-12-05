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
    <div class="min-h-screen md:flex">
        <aside class="relative z-10 w-full shrink-0 overflow-hidden bg-[#0F2347] text-white md:fixed md:inset-y-0 md:w-72">
            <div class="pointer-events-none absolute -right-20 top-36 size-64 rounded-full bg-blue-500/10 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 bottom-28 size-56 rounded-full bg-cyan-400/10 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex min-h-full flex-col md:h-screen">
                <div class="border-b border-white/10 px-5 py-6">
                    <a href="{{ route('finance.dashboard') }}" class="block rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-400" aria-label="Accueil Finance REFRIGAIR EXPO 2027">
                        <img src="{{ asset('assets/images/Refrigairexpo-February-2-4-2027-OFEC-Casablanca-Morocco-logo-8.png') }}" alt="Refrigair Expo 2027" class="mx-auto h-14 max-w-full object-contain">
                    </a>
                    <p class="mt-4 text-center text-[11px] font-bold uppercase tracking-[.2em] text-blue-200">Espace Finance</p>
                </div>

                <nav class="flex gap-2 overflow-x-auto p-3 md:block md:flex-1 md:space-y-2 md:overflow-y-auto md:p-4" aria-label="Navigation Finance">
                    @foreach ([['Vue globale','finance.dashboard','finance.dashboard','overview'],['Demandes de devis','finance.quotes.index','finance.quotes.*','file-pdf'],['Notifications','finance.notifications.index','finance.notifications.*','bell'],['Mon profil','finance.profile','finance.profile','user']] as [$label,$route,$active,$icon])
                        @php($isActive = request()->routeIs($active))
                        <a href="{{ route($route) }}" @class([
                            'group flex shrink-0 items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition duration-200 md:w-full',
                            'bg-blue-600 text-white shadow-lg shadow-blue-950/30 ring-1 ring-inset ring-white/15' => $isActive,
                            'text-blue-100 hover:bg-white/10 hover:text-white' => ! $isActive,
                        ]) @if($isActive) aria-current="page" @endif>
                            <span @class([
                                'grid size-9 shrink-0 place-items-center rounded-lg transition',
                                'bg-white/15 text-white' => $isActive,
                                'bg-white/5 text-blue-200 group-hover:bg-white/10 group-hover:text-white' => ! $isActive,
                            ])>
                                <x-admin.icon :name="$icon" class="size-5"/>
                            </span>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="relative border-t border-white/10 p-4 md:mt-auto">
                    <div class="rounded-2xl border border-white/10 bg-white/[.06] p-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-500/20 text-sm font-extrabold text-blue-100 ring-1 ring-inset ring-blue-300/20">{{ $user->initials }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-white">{{ $user->name }}</p>
                                <p class="truncate text-xs text-blue-200">{{ $user->email }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="mt-4">
                            @csrf
                            <button class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 px-3 py-2.5 text-sm font-semibold text-blue-100 transition hover:border-white/25 hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-blue-400">
                                <x-admin.icon name="logout" class="size-4"/> Déconnexion
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <main class="min-w-0 flex-1 p-4 sm:p-6 md:ml-72 md:p-8 xl:p-10">
            <div class="mx-auto max-w-[1440px]">
                <x-ui.toast />
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
