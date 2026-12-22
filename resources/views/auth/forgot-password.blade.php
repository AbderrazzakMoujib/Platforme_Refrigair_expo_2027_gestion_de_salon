<x-layouts.guest title="Mot de passe oublié | REFRIGAIR EXPO 2027">
    <div class="mt-7">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-[#2563EB] ring-1 ring-blue-100" aria-hidden="true">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="m5 7 7 5 7-5" />
            </svg>
        </div>

        <p class="mt-5 text-center text-xs font-bold uppercase tracking-[0.18em] text-[#2563EB]">Récupération du compte</p>
        <h1 class="mt-2 text-center text-2xl font-bold tracking-tight text-[#0F2347] sm:text-[28px]">Mot de passe oublié ?</h1>
        <p class="mx-auto mt-3 max-w-sm text-center text-sm leading-6 text-slate-600">
            Saisissez l’adresse e-mail associée à votre compte. Si celui-ci est actif, vous recevrez un lien pour choisir un nouveau mot de passe.
        </p>

        @if (session('info'))
            <div class="mt-6 flex gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm leading-5 text-[#0F2347]" role="status" aria-live="polite">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#2563EB]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="M12 11v5m0-8h.01" />
                </svg>
                <p>{{ session('info') }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="email" class="block text-sm font-semibold text-[#0F2347]">Adresse e-mail</label>
                <div class="relative mt-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3.5" y="5" width="17" height="14" rx="2.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 7 7.5 5.5L19.5 7" />
                        </svg>
                    </span>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        inputmode="email"
                        aria-describedby="email-help @error('email') email-error @enderror"
                        @error('email') aria-invalid="true" @enderror
                        placeholder="nom@entreprise.com"
                        class="block min-h-12 w-full rounded-xl border px-11 py-3 text-sm text-[#0F2347] shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-4 focus:ring-blue-100 @error('email') border-red-400 focus:border-red-500 focus:ring-red-100 @else border-slate-200 @enderror"
                    >
                </div>
                <p id="email-help" class="mt-2 text-xs leading-5 text-slate-500">Utilisez l’adresse e-mail de votre compte REFRIGAIR EXPO.</p>
                @error('email')
                    <p id="email-error" class="mt-1.5 text-sm font-medium text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                Envoyer le lien de réinitialisation
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                </svg>
            </button>
        </form>

        <div class="mt-6 border-t border-slate-100 pt-5 text-center">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#2563EB] transition hover:text-[#0F2347] focus:outline-none focus:underline">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h11" />
                </svg>
                Retour à la connexion
            </a>
        </div>
    </div>
</x-layouts.guest>
