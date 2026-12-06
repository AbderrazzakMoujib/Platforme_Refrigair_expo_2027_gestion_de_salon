
<x-finance.layout :user="$user" title="Mon profil">

    <div class="space-y-6">

        {{-- PAGE TITLE --}}
        <header class="flex items-center gap-4">

            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-blue-100 text-blue-700">
                <x-admin.icon name="user" class="size-7"/>
            </span>

            <div>
                <h1 class="text-2xl font-black text-[#0F2347] sm:text-3xl">
                    Mon profil – Finance
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Gérez vos informations personnelles et la sécurité de votre compte.
                </p>
            </div>

        </header>

        {{-- SUCCESS --}}
        @if (session('status'))
            <div role="status"
                 class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('password_status'))
            <div role="status"
                 class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('password_status') }}
            </div>
        @endif

        {{-- PROFILE BANNER --}}
        <section class="relative overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-r from-blue-50 via-blue-100 to-blue-500 shadow-sm">

            <div class="absolute -right-16 -top-20 size-72 rounded-full border-[35px] border-white/10"></div>

            <div class="relative flex flex-col items-start gap-5 p-6 sm:flex-row sm:items-center sm:p-8">

                <div class="shrink-0">
                    <x-profile-avatar
                        :user="$user"
                        class="size-24 border-4 border-white bg-indigo-600 text-3xl text-white shadow-lg sm:size-28"
                    />
                </div>

                <div class="min-w-0 flex-1">

                    <h2 class="break-words text-2xl font-black text-[#0F2347]">
                        {{ $user->name }}
                    </h2>

                    <p class="mt-1 text-sm font-semibold text-slate-700">
                        Département Finance
                    </p>

                    <p class="mt-3 break-all text-sm text-slate-600">
                        {{ $user->email }}
                    </p>

                    @if ($user->phone)
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $user->phone }}
                        </p>
                    @endif

                    <span @class([
                        'mt-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold',
                        'bg-emerald-100 text-emerald-800' => $user->is_active,
                        'bg-rose-100 text-rose-800' => ! $user->is_active,
                    ])>
                        <span @class([
                            'size-2 rounded-full',
                            'bg-emerald-500' => $user->is_active,
                            'bg-rose-500' => ! $user->is_active,
                        ])></span>

                        {{ $user->is_active ? 'Compte actif' : 'Compte inactif' }}
                    </span>

                </div>
            </div>
        </section>

        {{-- NAVIGATION --}}
        <nav class="flex flex-wrap gap-6 border-b border-slate-200"
             aria-label="Sections du profil">

            <a href="#informations"
               class="border-b-2 border-blue-600 px-2 py-3 text-sm font-bold text-blue-700">
                Informations personnelles
            </a>

            <a href="#securite"
               class="px-2 py-3 text-sm font-semibold text-slate-600 hover:text-blue-700">
                Sécurité
            </a>

            <a href="#compte"
               class="px-2 py-3 text-sm font-semibold text-slate-600 hover:text-blue-700">
                Informations du compte
            </a>
        </nav>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(320px,1fr)]">

            {{-- INFORMATIONS PERSONNELLES --}}
            <section id="informations"
                     class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

                <div class="mb-6 flex items-center gap-3">

                    <span class="grid size-11 place-items-center rounded-xl bg-blue-100 text-blue-700">
                        <x-admin.icon name="user" class="size-5"/>
                    </span>

                    <div>
                        <h2 class="text-lg font-extrabold text-[#0F2347]">
                            Informations personnelles
                        </h2>

                        <p class="text-sm text-slate-500">
                            Mettez à jour vos informations de profil.
                        </p>
                    </div>

                </div>

                @if ($errors->profile->any())
                    <div role="alert"
                         class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                        {{ $errors->profile->first() }}
                    </div>
                @endif

                <form method="POST"
                      action="{{ route('finance.profile.update') }}"
                      enctype="multipart/form-data"
                      class="space-y-5">

                    @csrf
                    @method('PUT')

                    <div class="grid gap-5 sm:grid-cols-2">

                        {{-- NOM COMPLET --}}
                        <div class="sm:col-span-2">
                            <label for="name"
                                   class="mb-2 block text-sm font-bold text-[#0F2347]">
                                Nom complet *
                            </label>

                            <input id="name"
                                   type="text"
                                   name="name"
                                   required
                                   maxlength="255"
                                   value="{{ old('name', $user->name) }}"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>

                        {{-- EMAIL --}}
                        <div>
                            <label for="email"
                                   class="mb-2 block text-sm font-bold text-[#0F2347]">
                                E-mail *
                            </label>

                            <input id="email"
                                   type="email"
                                   name="email"
                                   required
                                   maxlength="255"
                                   value="{{ old('email', $user->email) }}"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>

                        {{-- TELEPHONE --}}
                        <div>
                            <label for="phone"
                                   class="mb-2 block text-sm font-bold text-[#0F2347]">
                                Téléphone
                            </label>

                            <input id="phone"
                                   type="tel"
                                   name="phone"
                                   maxlength="40"
                                   value="{{ old('phone', $user->phone) }}"
                                   placeholder="+212 ..."
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>

                        {{-- DEPARTEMENT --}}
                        <div>
                            <label class="mb-2 block text-sm font-bold text-[#0F2347]">
                                Département
                            </label>

                            <input type="text"
                                   value="Finance"
                                   readonly
                                   class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-600">
                        </div>

                        {{-- ROLE --}}
                        <div>
                            <label class="mb-2 block text-sm font-bold text-[#0F2347]">
                                Rôle
                            </label>

                            <input type="text"
                                   value="Service Finance"
                                   readonly
                                   class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-600">
                        </div>

                    </div>

                    {{-- PHOTO --}}
                    <div class="space-y-3">

                        <label for="profile_photo"
                               class="block text-sm font-bold text-[#0F2347]">
                            Photo de profil
                        </label>

                        <div class="flex flex-wrap items-center gap-4 rounded-xl border border-dashed border-blue-200 bg-blue-50/30 p-4">

                            <x-profile-avatar
                                :user="$user"
                                class="size-14 border border-slate-200 text-sm"
                            />

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-[#0F2347]">
                                    Modifier la photo de profil
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    PNG, JPG ou WEBP – Max 2 Mo
                                </p>
                            </div>

                            <input id="profile_photo"
                                   type="file"
                                   name="profile_photo"
                                   accept=".jpg,.jpeg,.png,.webp"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-100 file:px-3 file:py-2 file:font-bold file:text-blue-700 sm:w-auto">
                        </div>

                        @if ($user->profile_photo)
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox"
                                       name="remove_profile_photo"
                                       value="1"
                                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                Supprimer la photo actuelle
                            </label>
                        @endif

                    </div>

                    {{-- ACTIONS --}}
                    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">

                        <a href="{{ route('finance.profile') }}"
                           class="inline-flex items-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                            Annuler
                        </a>

                        <button type="submit"
                                class="inline-flex items-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-blue-700">
                            Enregistrer les modifications
                        </button>

                    </div>

                </form>

            </section>

            {{-- COLONNE DROITE --}}
            <div class="space-y-5">

                {{-- SECURITE --}}
                <section id="securite"
                         class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-5 flex items-center gap-3">

                        <span class="grid size-11 place-items-center rounded-xl bg-blue-100 text-blue-700">
                            <x-admin.icon name="shield" class="size-5"/>
                        </span>

                        <div>
                            <h2 class="text-lg font-extrabold text-[#0F2347]">
                                Sécurité du compte
                            </h2>

                            <p class="text-sm text-slate-500">
                                Gérez votre mot de passe.
                            </p>
                        </div>

                    </div>

                    @if ($errors->passwordUpdate->any())
                        <div role="alert"
                             class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                            {{ $errors->passwordUpdate->first() }}
                        </div>
                    @endif

                    <details class="group rounded-xl border border-slate-200">

                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 [&::-webkit-details-marker]:hidden">

                            <span class="flex items-center gap-3">
                                <x-admin.icon name="lock" class="size-5 text-blue-600"/>

                                <span>
                                    <span class="block text-sm font-bold text-[#0F2347]">
                                        Mot de passe
                                    </span>

                                    <span class="mt-1 block text-xs text-slate-500">
                                        Modifier votre mot de passe
                                    </span>
                                </span>
                            </span>

                            <svg class="size-4 text-slate-500 transition group-open:rotate-180"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>

                        </summary>

                        <form method="POST"
                              action="{{ route('finance.profile.password') }}"
                              class="space-y-4 border-t border-slate-100 p-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <label for="current_password"
                                       class="mb-1 block text-xs font-bold text-slate-600">
                                    Mot de passe actuel
                                </label>

                                <input id="current_password"
                                       name="current_password"
                                       type="password"
                                       autocomplete="current-password"
                                       required
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <div>
                                <label for="password"
                                       class="mb-1 block text-xs font-bold text-slate-600">
                                    Nouveau mot de passe
                                </label>

                                <input id="password"
                                       name="password"
                                       type="password"
                                       autocomplete="new-password"
                                       required
                                       minlength="12"
                                       class="w-full rounded-xl border-slate-300 text-sm">

                                <p class="mt-1 text-xs text-slate-500">
                                    12 caractères minimum, majuscule, minuscule et chiffre.
                                </p>
                            </div>

                            <div>
                                <label for="password_confirmation"
                                       class="mb-1 block text-xs font-bold text-slate-600">
                                    Confirmer le mot de passe
                                </label>

                                <input id="password_confirmation"
                                       name="password_confirmation"
                                       type="password"
                                       autocomplete="new-password"
                                       required
                                       class="w-full rounded-xl border-slate-300 text-sm">
                            </div>

                            <button type="submit"
                                    class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700">
                                Modifier le mot de passe
                            </button>

                        </form>

                    </details>

                </section>

                {{-- ACCOUNT DETAILS --}}
                <section id="compte"
                         class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-5 flex items-center gap-3">

                        <span class="grid size-11 place-items-center rounded-xl bg-blue-100 text-blue-700">
                            <x-admin.icon name="info" class="size-5"/>
                        </span>

                        <h2 class="text-lg font-extrabold text-[#0F2347]">
                            Informations du compte
                        </h2>

                    </div>

                    <dl class="divide-y divide-slate-100 text-sm">

                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-medium text-slate-500">
                                Identifiant
                            </dt>

                            <dd class="font-bold text-[#0F2347]">
                                #{{ $user->id }}
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-medium text-slate-500">
                                Date de création
                            </dt>

                            <dd class="text-right font-bold text-[#0F2347]">
                                {{ $user->created_at?->format('d/m/Y à H:i') ?? '—' }}
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-medium text-slate-500">
                                Dernière modification
                            </dt>

                            <dd class="text-right font-bold text-[#0F2347]">
                                {{ $user->updated_at?->format('d/m/Y à H:i') ?? '—' }}
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-medium text-slate-500">
                                Statut
                            </dt>

                            <dd class="font-bold {{ $user->is_active ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $user->is_active ? 'Actif' : 'Inactif' }}
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-medium text-slate-500">
                                Rôle
                            </dt>

                            <dd class="font-bold text-[#0F2347]">
                                Finance
                            </dd>
                        </div>

                    </dl>

                </section>

            </div>
        </div>
    </div>

</x-finance.layout>
