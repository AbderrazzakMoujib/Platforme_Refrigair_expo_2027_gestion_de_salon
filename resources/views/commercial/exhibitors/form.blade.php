<x-commercial.layout
    :commercial="$commercial"
    :commercial-initials="$commercialInitials"
>

    @php
        $isEdit = (bool) $formMethod;
        $sponsorChecked = (bool) old('is_sponsor', $exhibitor->is_sponsor);
        $standType = old('stand_type', $exhibitor->stand_type ?: 'equipe');
        $equipmentAccessAllowed = (bool) old('allow_equipment_access', $exhibitor->allow_equipment_access ?? false);

        $cancelUrl = $isEdit
            ? route('commercial.exhibitors.show', $exhibitor)
            : route('commercial.exhibitors.index');

        $inputClass = 'h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm text-slate-800 outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100';

        $companyFields = [
            ['company_name', 'Nom de l’entreprise', 'text', 'Ex. Atlas Froid', 255],
            ['contact_name', 'Nom du responsable', 'text', 'Nom et prénom', 255],
            ['email', 'Adresse email', 'email', 'contact@entreprise.ma', 255],
            ['phone', 'Téléphone', 'tel', '+212 600 000 000', 40],
        ];
    @endphp

    <div class="min-w-0 space-y-6">

        {{-- BREADCRUMB --}}

        <nav class="flex flex-wrap gap-2 text-xs font-medium text-slate-500">

            <a href="{{ route('commercial.index') }}"
               class="hover:text-blue-600">
                Vue globale
            </a>

            <span>/</span>

            <a href="{{ route('commercial.exhibitors.index') }}"
               class="hover:text-blue-600">
                Mes exposants
            </a>

            <span>/</span>

            <span class="text-blue-600">
                {{ $isEdit ? 'Modifier' : 'Ajouter' }}
            </span>

        </nav>

        {{-- HEADER --}}

        <section class="flex flex-wrap items-center justify-between gap-4">

            <div>

                <h1 class="text-3xl font-extrabold text-[#0F2347]">
                    {{ $pageTitle }}
                </h1>

                <p class="mt-2 text-sm text-slate-500">

                    {{ $isEdit
                        ? 'Modifiez les informations de votre exposant.'
                        : 'Enregistrez une nouvelle entreprise exposante.' }}

                </p>

            </div>

            <a href="{{ route('commercial.exhibitors.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">

                ← Retour à mes exposants

            </a>

        </section>

        @if ($errors->any())

            <div role="alert"
                 class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">

                <p class="font-bold">
                    Veuillez vérifier les informations saisies.
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5">

                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif

        {{-- MAIN FORM --}}

        <form method="POST"
              action="{{ $formAction }}"
              enctype="multipart/form-data"
              id="exhibitor-form"
              class="grid min-w-0 items-start gap-6 xl:grid-cols-3">

            @csrf

            @if ($formMethod)
                @method($formMethod)
            @endif

            {{-- LEFT COLUMN --}}

            <div class="min-w-0 space-y-6 xl:col-span-2">

                {{-- LOGO UPLOAD --}}

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex items-center gap-3 border-b border-slate-100 p-5">

                        <span class="grid size-11 place-items-center rounded-xl bg-blue-50 text-blue-600">

                            <x-admin.icon name="storefront" class="size-6"/>

                        </span>

                        <div>

                            <h2 class="font-bold text-[#0F2347]">
                                Logo de l'entreprise
                            </h2>

                            <p class="mt-1 text-xs text-slate-500">
                                Personnalisez l'identité visuelle de l'exposant.
                            </p>

                        </div>

                    </div>

                    <div class="flex flex-col items-center gap-6 p-6 sm:flex-row">

                        {{-- IMAGE PREVIEW --}}

                        <div class="relative grid size-32 shrink-0 place-items-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">

                            <img
                                id="logo-preview"
                                @if ($exhibitor->logo_url)
                                    src="{{ $exhibitor->logo_url }}"
                                @endif
                                alt="Aperçu du logo de l'entreprise"
                                class="h-full w-full object-contain p-3 {{ $exhibitor->logo_url ? '' : 'hidden' }}"
                            >

                            <div id="logo-placeholder"
                                 class="flex flex-col items-center justify-center gap-2 text-slate-400 {{ $exhibitor->logo_url ? 'hidden' : '' }}">

                                <svg class="size-10"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.5"
                                     aria-hidden="true">

                                    <rect x="3" y="3" width="18" height="18" rx="3"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="m21 15-5-5L5 21"/>

                                </svg>

                                <span class="text-xs">
                                    Aucun logo
                                </span>

                            </div>

                        </div>

                        {{-- UPLOAD INPUT --}}

                        <div class="min-w-0 flex-1">

                            <h3 class="text-sm font-bold text-[#0F2347]">
                                {{ $exhibitor->logo_url
                                    ? 'Modifier le logo'
                                    : 'Ajouter un logo' }}
                            </h3>

                            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                                Formats acceptés : JPG, JPEG, PNG et WebP.
                                Taille maximale : 2 Mo.
                            </p>

                            <div class="mt-4 flex flex-wrap gap-3">

                                <label for="logo"
                                       class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-within:ring-2 focus-within:ring-blue-400">

                                    <svg class="size-5"
                                         viewBox="0 0 24 24"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         stroke-linecap="round"
                                         stroke-linejoin="round"
                                         aria-hidden="true">

                                        <path d="M12 16V4m-5 5 5-5 5 5"/>
                                        <path d="M4 16v4h16v-4"/>

                                    </svg>

                                    Choisir une image

                                    <input
                                        id="logo"
                                        name="logo"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="sr-only"
                                    >

                                </label>

                                <button type="button"
                                        id="cancel-logo-selection"
                                        class="hidden rounded-xl border border-slate-200 px-4 py-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">

                                    Annuler la sélection

                                </button>

                            </div>

                            <p id="logo-filename"
                               class="mt-3 break-all text-xs text-slate-500"
                               aria-live="polite">
                            </p>

                            <p id="logo-error"
                               class="mt-2 hidden text-xs font-medium text-red-600"
                               role="alert">
                            </p>

                            @error('logo')

                                <p class="mt-2 text-xs text-red-600">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>

                    </div>

                </section>

                {{-- COMPANY INFORMATION --}}

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex items-center gap-3 border-b border-slate-100 p-5">

                        <span class="grid size-11 place-items-center rounded-xl bg-blue-50 text-blue-600">

                            <x-admin.icon name="users" class="size-6"/>

                        </span>

                        <div>

                            <h2 class="font-bold text-[#0F2347]">
                                Informations de l'entreprise
                            </h2>

                            <p class="mt-1 text-xs text-slate-500">
                                Identité et coordonnées de l'exposant.
                            </p>

                        </div>

                    </div>

                    <div class="grid gap-5 p-6 sm:grid-cols-2">

                        @foreach ($companyFields as [$field, $label, $type, $placeholder, $maxLength])

                            <div class="min-w-0">

                                <label for="{{ $field }}"
                                       class="mb-2 block text-sm font-semibold text-slate-700">

                                    {{ $label }}

                                    <span class="text-red-500">*</span>

                                </label>

                                <input id="{{ $field }}"
                                       name="{{ $field }}"
                                       type="{{ $type }}"
                                       value="{{ old($field, $exhibitor->{$field}) }}"
                                       placeholder="{{ $placeholder }}"
                                       maxlength="{{ $maxLength }}"
                                       required
                                       class="{{ $inputClass }}">

                                @error($field)

                                    <p class="mt-2 text-xs text-red-600">
                                        {{ $message }}
                                    </p>

                                @enderror

                            </div>

                        @endforeach

                    </div>

                </section>

                {{-- COUNTRY / TARIFF GRID --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <label for="country_code" class="mb-2 block text-sm font-semibold text-slate-700">Pays de l’entreprise <span class="text-red-500">*</span></label>
                    @if ($isEdit && $countryLocked)
                        <input type="hidden" name="country_code" value="{{ $exhibitor->country_code }}">
                        <input id="country_code" type="text" value="{{ $countries[$exhibitor->country_code] ?? $exhibitor->country_code }} ({{ $exhibitor->country_code === 'MA' ? 'MAD' : 'EUR' }})" readonly class="{{ $inputClass }}">
                        <p class="mt-2 text-xs text-amber-700">Pays verrouillé après création d’une demande tarifée. Une correction doit être faite par l’Administrateur.</p>
                    @else
                        <select id="country_code" name="country_code" required class="{{ $inputClass }}">
                            <option value="">Sélectionner un pays</option>
                            @foreach ($countries as $code => $name)
                                <option value="{{ $code }}" @selected(old('country_code', $exhibitor->country_code) === $code)>{{ $name }} ({{ $code }})</option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-xs text-slate-500">Maroc : MAD. Autres pays : EUR. Aucun taux de change n’est appliqué.</p>
                    @endif
                    @error('country_code') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="sponsorship-status-title">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#2563EB]">
                            <x-admin.icon name="badge" class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="sponsorship-status-title" class="font-bold text-[#0F2347]">Statut Sponsoring</h2>
                            <label for="is_sponsor" class="mt-4 flex cursor-pointer items-start gap-3 text-sm font-semibold text-slate-700">
                                <input type="hidden" name="is_sponsor" value="0">
                                <input id="is_sponsor" type="checkbox" name="is_sponsor" value="1" @checked($sponsorChecked) class="mt-0.5 rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                                <span>Cet exposant est déjà sponsor du salon</span>
                            </label>
                            <p id="sponsorship-status-hint" aria-live="polite" class="mt-2 text-xs leading-relaxed text-slate-500">
                                {{ $sponsorChecked
                                    ? 'La bannière et le formulaire Sponsoring seront masqués pour cet exposant.'
                                    : 'L’exposant peut voir la bannière et envoyer une demande.' }}
                            </p>
                            @error('is_sponsor')
                                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- STAND TYPE --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="stand-type-title">
                    <div class="mb-4">
                        <h2 id="stand-type-title" class="font-bold text-[#0F2347]">Type de stand <span class="text-red-500">*</span></h2>
                        <p class="mt-1 text-xs text-slate-500">Choisissez la formule prévue pour cet exposant.</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div id="stand-card-nu" class="rounded-xl border p-4 transition {{ $standType === 'nu' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-slate-200 hover:border-blue-200' }}">
                            <label for="stand_type_nu" class="flex cursor-pointer items-start gap-3">
                                <input id="stand_type_nu" type="radio" name="stand_type" value="nu" required @checked($standType === 'nu') class="mt-1 border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                                <span>
                                    <span class="block text-sm font-bold text-[#0F2347]">Stand Nu — Espace uniquement</span>
                                    <span class="mt-1 block text-xs leading-relaxed text-slate-600">L'exposant am&eacute;nage lui-m&ecirc;me son espace. L'acc&egrave;s aux &eacute;quipements et options peut &ecirc;tre autoris&eacute; ci-dessous.</span>
                                </span>
                            </label>

                            <div id="nu-equipment-access" class="mt-4 border-t border-slate-200/80 pt-3 {{ $standType === 'nu' ? '' : 'hidden' }}">
                                <input type="hidden" name="allow_equipment_access" value="0">
                                <label for="allow_equipment_access" class="flex cursor-pointer items-start gap-2.5 text-sm font-semibold text-slate-700">
                                    <input id="allow_equipment_access" type="checkbox" name="allow_equipment_access" value="1" @checked($equipmentAccessAllowed) class="mt-0.5 rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                                    <span>Autoriser l'acc&egrave;s aux &eacute;quipements</span>
                                </label>
                                <p class="mt-1 pl-6 text-xs leading-relaxed text-slate-500">Autorise aussi l'acc&egrave;s aux options du stand.</p>
                                @error('allow_equipment_access')
                                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div id="stand-card-equipe" class="rounded-xl border p-4 transition {{ $standType === 'equipe' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-slate-200 hover:border-blue-200' }}">
                            <label for="stand_type_equipe" class="flex cursor-pointer items-start gap-3">
                                <input id="stand_type_equipe" type="radio" name="stand_type" value="equipe" required @checked($standType === 'equipe') class="mt-1 border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                                <span>
                                    <span class="block text-sm font-bold text-[#0F2347]">Stand &Eacute;quip&eacute;</span>
                                    <span class="mt-1 block text-xs leading-relaxed text-slate-600">Stand modulaire comprenant une table et deux chaises, avec acc&egrave;s automatique aux options et &eacute;quipements.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    @error('stand_type')
                        <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </section>

                {{-- STAND INFORMATION --}}

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex items-center gap-3 border-b border-slate-100 p-5">

                        <span class="grid size-11 place-items-center rounded-xl bg-violet-50 text-violet-600">

                            <x-admin.icon name="layers" class="size-6"/>

                        </span>

                        <div>

                            <h2 class="font-bold text-[#0F2347]">
                                Informations du stand
                            </h2>

                            <p class="mt-1 text-xs text-slate-500">
                                Emplacement, superficie et quota de badges.
                            </p>

                        </div>

                    </div>

                    <div class="space-y-5 p-6">

                        <div class="grid gap-5 sm:grid-cols-2">

                            <div>

                                <label for="stand_number"
                                       class="mb-2 block text-sm font-semibold text-slate-700">

                                    Numéro du stand

                                    <span class="text-red-500">*</span>

                                </label>

                                <input id="stand_number"
                                       name="stand_number"
                                       value="{{ old('stand_number', $exhibitor->stand_number) }}"
                                       placeholder="Ex. A12"
                                       maxlength="50"
                                       required
                                       class="{{ $inputClass }}">

                                @error('stand_number')

                                    <p class="mt-2 text-xs text-red-600">
                                        {{ $message }}
                                    </p>

                                @enderror

                            </div>

                            <div>

                                <label for="area_sqm"
                                       class="mb-2 block text-sm font-semibold text-slate-700">

                                    Surface en m²

                                    <span class="text-red-500">*</span>

                                </label>

                                <input id="area_sqm"
                                       name="area_sqm"
                                       type="number"
                                       min="0.01"
                                       max="999999.99"
                                       step="0.01"
                                       value="{{ old('area_sqm', $exhibitor->area_sqm) }}"
                                       placeholder="Ex. 36"
                                       required
                                       class="{{ $inputClass }}">

                                @error('area_sqm')

                                    <p class="mt-2 text-xs text-red-600">
                                        {{ $message }}
                                    </p>

                                @enderror

                            </div>

                        </div>

                        <div>

                            <label for="authorized_badges"
                                   class="mb-2 block text-sm font-semibold text-slate-700">

                                Nombre de badges autorisés

                                <span class="text-red-500">*</span>

                            </label>

                            <input id="authorized_badges"
                                   name="authorized_badges"
                                   type="number"
                                   min="{{ $isEdit ? ($exhibitor->badges_count ?? 0) : 0 }}"
                                   max="100000"
                                   step="1"
                                   value="{{ old('authorized_badges', $exhibitor->authorized_badges) }}"
                                   placeholder="Ex. 10"
                                   required
                                   class="{{ $inputClass }}">

                            @error('authorized_badges')

                                <p class="mt-2 text-xs text-red-600">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <label for="parking_badges_count" class="mb-2 block text-sm font-semibold text-slate-700">
                                Nombre de macarons de parking
                            </label>
                            <input id="parking_badges_count"
                                   name="parking_badges_count"
                                   type="number"
                                   min="0"
                                   max="100000"
                                   step="1"
                                   value="{{ old('parking_badges_count', $exhibitor->parking_badges_count ?? 0) }}"
                                   class="{{ $inputClass }}">
                            <p class="mt-2 text-xs leading-relaxed text-slate-500">Information distincte des badges d'accès au salon.</p>
                            @error('parking_badges_count')
                                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4">

                            <x-admin.icon name="badge" class="size-5 shrink-0 text-blue-600"/>

                            <div>

                                <p class="text-xs font-bold text-blue-800">
                                    Gestion du quota
                                </p>

                                <p class="mt-1 text-xs leading-relaxed text-blue-700">

                                    @if ($isEdit)

                                        Le quota ne peut pas être inférieur au nombre de badges déjà enregistrés.

                                        Badges enregistrés : {{ $exhibitor->badges_count ?? 0 }}.

                                    @else

                                        Ce quota sera disponible dans l'espace personnel de l'exposant.

                                    @endif

                                </p>

                            </div>

                        </div>

                    </div>

                </section>

                {{-- ACCOUNT CREATION --}}

                @if (false && ! $isEdit)

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                        <div class="flex items-center gap-3 border-b border-slate-100 p-5">

                            <span class="grid size-11 place-items-center rounded-xl bg-emerald-50 text-emerald-600">

                                <x-admin.icon name="user-plus" class="size-6"/>

                            </span>

                            <div>

                                <h2 class="font-bold text-[#0F2347]">
                                    Configuration du compte
                                </h2>

                                <p class="mt-1 text-xs text-slate-500">
                                    Identifiants de connexion de l'exposant.
                                </p>

                            </div>

                        </div>

                        <div class="grid gap-5 p-6 sm:grid-cols-2">

                            @foreach ([
                                ['password', 'Mot de passe initial'],
                                ['password_confirmation', 'Confirmer le mot de passe'],
                            ] as [$field, $label])

                                <div>

                                    <label for="{{ $field }}"
                                           class="mb-2 block text-sm font-semibold text-slate-700">

                                        {{ $label }}

                                        <span class="text-red-500">*</span>

                                    </label>

                                    <div class="relative">

                                        <input id="{{ $field }}"
                                               name="{{ $field }}"
                                               type="password"
                                               required
                                               minlength="8"
                                               autocomplete="new-password"
                                               placeholder="Minimum 8 caractères"
                                               class="{{ $inputClass }} pr-12">

                                        <button type="button"
                                                data-password-toggle="{{ $field }}"
                                                aria-label="Afficher le mot de passe"
                                                aria-pressed="false"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-blue-600">

                                            <svg class="size-5"
                                                 viewBox="0 0 24 24"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.8"
                                                 aria-hidden="true">

                                                <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/>
                                                <circle cx="12" cy="12" r="3"/>

                                            </svg>

                                        </button>

                                    </div>

                                    @error($field)

                                        <p class="mt-2 text-xs text-red-600">
                                            {{ $message }}
                                        </p>

                                    @enderror

                                </div>

                            @endforeach

                        </div>

                    </section>

                @endif

            </div>

            {{-- RIGHT COLUMN --}}

            @if (! $isEdit)
                <p class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm leading-6 text-blue-900">Après la création du dossier, l’exposant recevra une invitation par courriel et choisira lui-même son mot de passe.</p>
            @endif

            <aside class="min-w-0 space-y-6">

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex items-center gap-3 border-b border-slate-100 p-5">

                        <x-admin.icon name="clipboard-check" class="size-6 text-blue-600"/>

                        <h2 class="font-bold text-[#0F2347]">
                            Récapitulatif
                        </h2>

                    </div>

                    <div class="space-y-4 p-5">

                        {{-- SUMMARY LOGO --}}

                        <div class="flex flex-col items-center border-b border-slate-100 pb-5">

                            <div class="grid size-24 place-items-center overflow-hidden rounded-2xl border border-slate-200 bg-white">

                                <img id="summary-logo"
                                     @if ($exhibitor->logo_url)
                                         src="{{ $exhibitor->logo_url }}"
                                     @endif
                                     alt="Logo de l'exposant"
                                     class="h-full w-full object-contain p-2 {{ $exhibitor->logo_url ? '' : 'hidden' }}">

                                <span id="summary-initials"
                                      class="text-2xl font-extrabold text-blue-600 {{ $exhibitor->logo_url ? 'hidden' : '' }}">

                                    {{ $exhibitor->initials }}

                                </span>

                            </div>

                            <p id="summary-company"
                               class="mt-3 break-all text-center font-bold text-[#0F2347]">

                                {{ old('company_name', $exhibitor->company_name) ?: 'Nouvel exposant' }}

                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Entreprise exposante
                            </p>

                        </div>

                        <div class="rounded-xl bg-blue-50 p-4">

                            <p class="text-xs font-semibold text-blue-700">
                                Numéro du stand
                            </p>

                            <p id="summary-stand"
                               class="mt-2 break-words text-xl font-bold text-blue-800">

                                {{ old('stand_number', $exhibitor->stand_number) ?: '—' }}

                            </p>

                        </div>

                        <div class="rounded-xl bg-violet-50 p-4">

                            <p class="text-xs font-semibold text-violet-700">
                                Surface
                            </p>

                            <p class="mt-2 text-xl font-bold text-violet-800">

                                <span id="summary-area">{{ old('area_sqm', $exhibitor->area_sqm) ?? 0 }}</span>

                                <span class="text-sm">m²</span>

                            </p>

                        </div>

                        <div class="rounded-xl bg-emerald-50 p-4">

                            <p class="text-xs font-semibold text-emerald-700">
                                Badges autorisés
                            </p>

                            <p id="summary-badges"
                               class="mt-2 text-xl font-bold text-emerald-800">{{ old('authorized_badges', $exhibitor->authorized_badges) ?? 0 }}</p>

                        </div>

                    </div>

                </section>

                <section class="rounded-2xl border border-blue-100 bg-blue-50 p-5">

                    <h2 class="text-sm font-bold text-blue-900">
                        Informations importantes
                    </h2>

                    <ul class="mt-3 list-disc space-y-3 pl-4 text-xs leading-relaxed text-blue-800">

                        <li>Les champs marqués d'un astérisque sont obligatoires.</li>

                        <li>Utilisez un logo de bonne qualité, de préférence sur fond transparent.</li>

                        <li>Vérifiez les informations du stand et le quota de badges.</li>

                        @if ($isEdit)
                            <li>Le logo actuel est conservé si aucune nouvelle image n'est sélectionnée.</li>
                        @else
                            <li>Un compte exposant sera créé après validation.</li>
                        @endif

                    </ul>

                </section>

            </aside>

            {{-- FORM ACTIONS --}}

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">

                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">

                    <div>

                        <p class="text-sm font-bold text-[#0F2347]">
                            {{ $isEdit ? 'Enregistrer les modifications' : 'Finaliser la création' }}
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Vérifiez les informations avant de continuer.
                        </p>

                    </div>

                    <div class="flex flex-wrap gap-3">

                        <a href="{{ $cancelUrl }}"
                           class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                            Annuler
                        </a>

                        <button id="save-exhibitor"
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">

                            <x-admin.icon name="clipboard-check" class="size-5"/>

                            <span id="save-button-label">

                                {{ $isEdit
                                    ? 'Enregistrer les modifications'
                                    : 'Créer l’exposant' }}

                            </span>

                        </button>

                    </div>

                </div>

            </section>

        </form>

        <footer class="border-t border-slate-200 py-4 text-center text-xs text-slate-400">
            © 2027 Refrigair Expo — Espace Commercial
        </footer>

    </div>

    {{-- JAVASCRIPT --}}

    <script>
        (() => {

            const form = document.getElementById('exhibitor-form');

            const sponsorToggle = document.getElementById('is_sponsor');
            const sponsorHint = document.getElementById('sponsorship-status-hint');

            if (sponsorToggle && sponsorHint) {
                const updateSponsorHint = () => {
                    sponsorHint.textContent = sponsorToggle.checked
                        ? 'La bannière et le formulaire Sponsoring seront masqués pour cet exposant.'
                        : 'L’exposant peut voir la bannière et envoyer une demande.';
                };

                sponsorToggle.addEventListener('change', updateSponsorHint);
            }

            const standNuInput = document.getElementById('stand_type_nu');
            const standEquippedInput = document.getElementById('stand_type_equipe');
            const nuEquipmentAccess = document.getElementById('nu-equipment-access');
            const nuStandCard = document.getElementById('stand-card-nu');
            const equippedStandCard = document.getElementById('stand-card-equipe');

            const syncStandType = () => {
                if (!standNuInput || !standEquippedInput || !nuEquipmentAccess) return;

                const isNu = standNuInput.checked;
                nuEquipmentAccess.classList.toggle('hidden', !isNu);

                [[nuStandCard, isNu], [equippedStandCard, standEquippedInput.checked]].forEach(([card, selected]) => {
                    if (!card) return;
                    card.classList.toggle('border-blue-500', selected);
                    card.classList.toggle('bg-blue-50', selected);
                    card.classList.toggle('ring-2', selected);
                    card.classList.toggle('ring-blue-100', selected);
                    card.classList.toggle('border-slate-200', !selected);
                    card.classList.toggle('hover:border-blue-200', !selected);
                });
            };

            standNuInput?.addEventListener('change', syncStandType);
            standEquippedInput?.addEventListener('change', syncStandType);
            syncStandType();

            const logoInput = document.getElementById('logo');
            const preview = document.getElementById('logo-preview');
            const placeholder = document.getElementById('logo-placeholder');

            const summaryLogo = document.getElementById('summary-logo');
            const summaryInitials = document.getElementById('summary-initials');

            const filename = document.getElementById('logo-filename');
            const error = document.getElementById('logo-error');

            const cancelLogo = document.getElementById(
                'cancel-logo-selection'
            );

            const originalLogo = @json($exhibitor->logo_url);

            let objectUrl = null;

            // Affichage du logo.

            function displayLogo(url) {

                [preview, summaryLogo].forEach(image => {

                    if (url) {
                        image.src = url;
                        image.classList.remove('hidden');
                    } else {
                        image.removeAttribute('src');
                        image.classList.add('hidden');
                    }

                });

                placeholder.classList.toggle('hidden', Boolean(url));

                summaryInitials.classList.toggle(
                    'hidden',
                    Boolean(url)
                );

            }

            // Annuler la nouvelle sélection.

            function resetLogo() {

                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }

                logoInput.value = '';

                displayLogo(originalLogo);

                filename.textContent = '';

                error.textContent = '';

                error.classList.add('hidden');

                cancelLogo.classList.add('hidden');

            }

            // Validation de l'image.

            logoInput.addEventListener('change', () => {

                const file = logoInput.files[0];

                error.classList.add('hidden');

                if (!file) {
                    resetLogo();
                    return;
                }

                const allowedTypes = [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ];

                if (!allowedTypes.includes(file.type)) {

                    resetLogo();

                    error.textContent =
                        'Formats acceptés : JPG, PNG et WebP.';

                    error.classList.remove('hidden');

                    return;

                }

                if (file.size > 2 * 1024 * 1024) {

                    resetLogo();

                    error.textContent =
                        'La taille du logo ne doit pas dépasser 2 Mo.';

                    error.classList.remove('hidden');

                    return;

                }

                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                }

                objectUrl = URL.createObjectURL(file);

                displayLogo(objectUrl);

                filename.textContent = file.name;

                cancelLogo.classList.remove('hidden');

            });

            cancelLogo.addEventListener('click', resetLogo);

            // Récapitulatif en temps réel.

            const fields = [
                ['company_name', 'summary-company', 'Nouvel exposant'],
                ['stand_number', 'summary-stand', '—'],
                ['area_sqm', 'summary-area', '0'],
                ['authorized_badges', 'summary-badges', '0']
            ];

            fields.forEach(([inputId, summaryId, fallback]) => {

                const input = document.getElementById(inputId);

                const summary = document.getElementById(summaryId);

                const update = () => {

                    summary.textContent =
                        input.value.trim() || fallback;

                    if (inputId === 'company_name') {

                        summaryInitials.textContent =
                            input.value.trim().slice(0, 2).toUpperCase()
                            || 'EX';

                    }

                };

                input.addEventListener('input', update);

                update();

            });

            // Afficher / masquer les mots de passe.

            document.querySelectorAll('[data-password-toggle]')
                .forEach(button => {

                    button.addEventListener('click', () => {

                        const input = document.getElementById(
                            button.dataset.passwordToggle
                        );

                        const visible = input.type === 'password';

                        input.type = visible ? 'text' : 'password';

                        button.setAttribute(
                            'aria-pressed',
                            String(visible)
                        );

                        button.setAttribute(
                            'aria-label',
                            visible
                                ? 'Masquer le mot de passe'
                                : 'Afficher le mot de passe'
                        );

                    });

                });

            // Confirmation du mot de passe.

            const password = document.getElementById('password');

            const confirmation = document.getElementById(
                'password_confirmation'
            );

            if (password && confirmation) {

                const validate = () => {

                    confirmation.setCustomValidity(
                        confirmation.value !== password.value
                            ? 'Les mots de passe ne correspondent pas.'
                            : ''
                    );

                };

                password.addEventListener('input', validate);

                confirmation.addEventListener('input', validate);

            }

            // Empêcher les doubles soumissions.

            const saveButton = document.getElementById('save-exhibitor');

            const saveLabel = document.getElementById('save-button-label');

            const originalLabel = saveLabel.textContent.trim();

            form.addEventListener('submit', event => {

                if (saveButton.disabled) {

                    event.preventDefault();

                    return;

                }

                if (event.defaultPrevented) return;

                saveButton.disabled = true;

                saveLabel.textContent = 'Enregistrement en cours...';

            });

            window.addEventListener('pageshow', () => {

                saveButton.disabled = false;

                saveLabel.textContent = originalLabel;

            });

        })();
    </script>

</x-commercial.layout>
