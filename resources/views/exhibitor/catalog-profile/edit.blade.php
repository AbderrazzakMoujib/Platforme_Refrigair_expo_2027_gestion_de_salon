<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    @php
        $isComplete = $profile?->is_complete ?? false;
        $statusLabel = $profile?->status_label ?? 'Non remplie';
        $statusTone = $isComplete
            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
            : ($profile ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-slate-200 bg-slate-50 text-slate-600');
        $statusDot = $isComplete ? 'bg-emerald-500' : ($profile ? 'bg-amber-500' : 'bg-slate-400');
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        <header class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div class="min-w-0">
                <nav aria-label="Fil d’Ariane" class="mb-4 flex items-center gap-2 text-sm text-slate-500">
                    <span class="font-medium">Espace Exposant</span>
                    <svg aria-hidden="true" class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L10.94 10 7.23 6.29a.75.75 0 1 1 1.06-1.06l4.25 4.24a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.08-.01Z" clip-rule="evenodd"/></svg>
                    <span class="font-semibold text-[#0F2347]" aria-current="page">Fiche Catalogue</span>
                </nav>

                <div class="flex items-start gap-4">
                    <div class="grid size-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-[#2563EB] ring-1 ring-blue-100 sm:size-14">
                        <svg aria-hidden="true" class="size-6 sm:size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-2xl font-extrabold tracking-tight text-[#0F2347] sm:text-3xl">Fiche Catalogue de l’entreprise</h1>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">Renseignez les informations qui figureront dans le catalogue officiel de REFRIGAIR EXPO 2027.</p>
                    </div>
                </div>
            </div>

            <aside class="w-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm xl:max-w-sm" aria-label="État de la fiche Catalogue">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Statut actuel</p>
                        <p class="mt-2 inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-bold {{ $statusTone }}">
                            <span class="size-2 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}
                        </p>
                    </div>
                    <div class="grid size-10 place-items-center rounded-xl bg-slate-50 text-slate-500">
                        <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </div>
                </div>
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-xs font-medium text-slate-500">Dernière modification</p>
                    <p class="mt-1 text-sm font-semibold text-[#0F2347]">{{ $profile?->updated_at?->format('d/m/Y à H:i') ?? 'Aucune modification enregistrée' }}</p>
                </div>
            </aside>
        </header>

        <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <img src="{{ asset('assets/images/refrig_air_expo_cover.jpg') }}" alt="REFRIGAIR EXPO 2027" class="block h-auto w-full object-contain">
        </figure>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm sm:p-5">
                <div class="flex items-start gap-3">
                    <svg aria-hidden="true" class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
                    <div>
                        <p class="font-bold">La fiche n’a pas pu être enregistrée.</p>
                        <p class="mt-1">Vérifiez les informations signalées ci-dessous :</p>
                        <ul class="mt-2 list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form id="catalog-profile-form" method="POST" action="{{ route('exhibitor.catalog-profile.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-gradient-to-r from-white to-blue-50/60 px-5 py-5 sm:px-8 sm:py-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-600 text-sm font-extrabold text-white shadow-sm shadow-blue-200">01</span>
                        <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700">
                            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01M16 14v.01M16 17v.01"/></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-[#0F2347] sm:text-xl">Informations de l’entreprise</h2>
                            <p class="mt-1 text-sm leading-5 text-slate-600">Informations générales qui seront affichées dans le catalogue officiel.</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-x-6 gap-y-5 p-5 sm:p-8 md:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">
                        Nom de l’entreprise <span class="text-red-600" aria-hidden="true">*</span>
                        <input value="{{ $exhibitor->company_name }}" readonly aria-readonly="true" class="catalog-control mt-2 cursor-not-allowed text-slate-600">
                        @error('company_name')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-slate-700">
                        Téléphone de l’entreprise <span class="text-red-600" aria-hidden="true">*</span>
                        <span class="catalog-icon-field mt-2">
                            <svg aria-hidden="true" class="catalog-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.35 1.9.68 2.8a2 2 0 0 1-.45 2.11L8.07 9.93a16 16 0 0 0 6 6l1.3-1.27a2 2 0 0 1 2.11-.45c.9.33 1.84.56 2.8.68A2 2 0 0 1 22 16.92Z"/></svg>
                            <input type="tel" name="phone" value="{{ old('phone', $profile?->phone ?? $exhibitor->phone) }}" autocomplete="tel" class="catalog-control catalog-control--icon">
                        </span>
                        @error('phone')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-slate-700 md:col-span-2">
                        Adresse de l’entreprise <span class="text-red-600" aria-hidden="true">*</span>
                        <textarea name="company_address" rows="3" maxlength="2000" class="catalog-control catalog-control--textarea mt-2 font-normal" placeholder="Adresse complète de l’entreprise">{{ old('company_address', $profile?->company_address) }}</textarea>
                        @error('company_address')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-slate-700 md:col-span-2">
                        E-mail de l’entreprise <span class="text-red-600" aria-hidden="true">*</span>
                        <span class="catalog-icon-field mt-2">
                            <svg aria-hidden="true" class="catalog-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <input type="email" name="email" value="{{ old('email', $profile?->email ?? $exhibitor->email) }}" autocomplete="email" class="catalog-control catalog-control--icon">
                        </span>
                        @error('email')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <div class="text-sm font-semibold text-slate-700 md:col-span-2">
                        <p>Logo de l’entreprise <span class="text-red-600" aria-hidden="true">*</span></p>
                        <div class="mt-3 flex flex-col gap-5 rounded-2xl border border-dashed border-blue-200 bg-blue-50/40 p-4 sm:flex-row sm:items-center sm:p-5">
                            <div id="catalog-logo-preview" class="grid size-28 shrink-0 place-items-center self-center overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm sm:size-32 sm:self-auto">
                                @if ($profile?->logo_path)
                                    <img src="{{ route('exhibitor.catalog-profile.logo') }}" alt="Logo actuel de l’entreprise" class="h-full w-full object-contain p-2">
                                @elseif (!$profile && $exhibitor->logo_url)
                                    <img src="{{ $exhibitor->logo_url }}" alt="Logo actuel de l’entreprise" class="h-full w-full object-contain p-2">
                                @else
                                    <span class="text-2xl font-extrabold tracking-wide text-slate-400">{{ mb_strtoupper(mb_substr($exhibitor->company_name, 0, 2)) }}</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-[#0F2347]">Ajouter ou remplacer le logo</p>
                                <p class="mt-1 text-xs font-normal leading-5 text-slate-600">Choisissez une image claire de votre logo. Formats autorisés : JPG, PNG ou WebP · 2 Mo maximum.</p>
                                <label for="catalog-logo" class="sr-only">Choisir le logo de l’entreprise</label>
                                <input id="catalog-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="catalog-file mt-3">
                                <p class="mt-2 text-xs font-normal text-slate-500">Le logo existant est conservé si aucun nouveau fichier n’est sélectionné.</p>
                                @error('logo')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                                @if ($profile?->logo_path || $exhibitor->logo)
                                    <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-red-700">
                                        <input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo')) class="size-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                                        Retirer le logo de la fiche Catalogue
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-gradient-to-r from-white to-violet-50/60 px-5 py-5 sm:px-8 sm:py-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-600 text-sm font-extrabold text-white shadow-sm shadow-violet-200">02</span>
                        <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700">
                            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-[#0F2347] sm:text-xl">Responsable et activité</h2>
                            <p class="mt-1 text-sm leading-5 text-slate-600">Informations du responsable et description de l’activité de votre entreprise.</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-x-6 gap-y-5 p-5 sm:p-8 md:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">
                        Nom complet du responsable <span class="text-red-600" aria-hidden="true">*</span>
                        <input type="text" name="manager_name" value="{{ old('manager_name', $profile?->manager_name ?? $exhibitor->contact_name) }}" autocomplete="name" class="catalog-control mt-2">
                        @error('manager_name')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-slate-700">
                        Fonction du responsable <span class="text-red-600" aria-hidden="true">*</span>
                        <input type="text" name="manager_function" value="{{ old('manager_function', $profile?->manager_function) }}" class="catalog-control mt-2" placeholder="Ex. Directeur commercial">
                        @error('manager_function')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-slate-700 md:col-span-2">
                        Téléphone du responsable <span class="text-red-600" aria-hidden="true">*</span>
                        <span class="catalog-icon-field mt-2">
                            <svg aria-hidden="true" class="catalog-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.35 1.9.68 2.8a2 2 0 0 1-.45 2.11L8.07 9.93a16 16 0 0 0 6 6l1.3-1.27a2 2 0 0 1 2.11-.45c.9.33 1.84.56 2.8.68A2 2 0 0 1 22 16.92Z"/></svg>
                            <input type="tel" name="manager_phone" value="{{ old('manager_phone', $profile?->manager_phone ?? $exhibitor->phone) }}" autocomplete="tel" class="catalog-control catalog-control--icon">
                        </span>
                        @error('manager_phone')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>

                    <label for="company-description" class="block text-sm font-semibold text-slate-700 md:col-span-2">
                        Description de l’activité de l’entreprise <span class="text-red-600" aria-hidden="true">*</span>
                        <textarea id="company-description" name="company_description" rows="7" maxlength="400" aria-describedby="description-help description-count" class="catalog-control catalog-control--description mt-2 resize-y font-normal leading-6" placeholder="Présentez l’activité, les produits et les solutions de votre entreprise…">{{ old('company_description', $profile?->company_description) }}</textarea>
                        <span class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs font-normal text-slate-500"><span id="description-help">Présentez votre activité en 400 caractères maximum.</span><span id="description-count" aria-live="polite" class="rounded-full bg-violet-50 px-2.5 py-1 font-semibold text-violet-700">0 / 400 caractères</span></span>
                        @error('company_description')<span class="mt-1.5 block text-sm font-medium text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:justify-end sm:p-5">
                <button name="action" value="draft" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-[#0F2347] shadow-sm transition hover:border-blue-300 hover:bg-blue-50 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                    Enregistrer comme brouillon
                </button>
                <button name="action" value="complete" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-6 py-3 text-sm font-bold text-white shadow-md shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                    Enregistrer ma fiche
                </button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const description = document.getElementById('company-description');
            const counter = document.getElementById('description-count');

            if (description && counter) {
                const updateCount = () => {
                    counter.textContent = `${description.value.length} / 400 caractères`;
                };
                updateCount();
                description.addEventListener('input', updateCount);
            }

            let previewUrl;
            document.getElementById('catalog-logo')?.addEventListener('change', (event) => {
                const file = event.target.files?.[0];
                if (!file) return;

                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = URL.createObjectURL(file);
                const preview = document.getElementById('catalog-logo-preview');
                const image = document.createElement('img');
                image.src = previewUrl;
                image.alt = 'Aperçu du nouveau logo';
                image.className = 'h-full w-full object-contain p-2';
                preview.replaceChildren(image);
            });
        })();
    </script>

    <style>
        #catalog-profile-form .catalog-control {
            display: block;
            box-sizing: border-box;
            width: 100%;
            min-height: 54px;
            padding: 14px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            background: #f8fafc;
            color: #0f2347;
            font-size: 15px;
            line-height: 1.5;
            box-shadow: 0 1px 3px rgb(15 35 71 / 7%);
            transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
        }

        #catalog-profile-form .catalog-control:hover:not(:read-only) {
            border-color: #94a3b8;
            background: #fff;
        }

        #catalog-profile-form .catalog-control:focus {
            border-color: #2563eb;
            outline: 0;
            background: #fff;
            box-shadow: 0 0 0 4px rgb(37 99 235 / 14%);
        }

        #catalog-profile-form .catalog-control::placeholder {
            color: #94a3b8;
            opacity: 1;
        }

        #catalog-profile-form .catalog-control:read-only {
            border-color: #e2e8f0;
            background: #f1f5f9;
            box-shadow: none;
        }

        #catalog-profile-form .catalog-control--icon {
            padding-left: 48px;
        }

        #catalog-profile-form .catalog-icon-field {
            position: relative;
            display: block;
        }

        #catalog-profile-form .catalog-input-icon {
            position: absolute;
            z-index: 1;
            top: 50%;
            left: 16px;
            width: 17px;
            height: 17px;
            color: #64748b;
            pointer-events: none;
            transform: translateY(-50%);
        }

        #catalog-profile-form .catalog-control--textarea {
            min-height: 110px;
            padding-top: 13px;
        }

        #catalog-profile-form .catalog-control--description {
            min-height: 190px;
            padding-top: 14px;
        }

        #catalog-profile-form .catalog-file {
            display: block;
            box-sizing: border-box;
            width: 100%;
            min-height: 56px;
            padding: 6px;
            border: 1px dashed #93c5fd;
            border-radius: 14px;
            background: #fff;
            color: #475569;
            font-size: 14px;
        }

        #catalog-profile-form .catalog-file::file-selector-button {
            min-height: 40px;
            margin-right: 12px;
            padding: 0 14px;
            border: 0;
            border-radius: 10px;
            background: #eff6ff;
            color: #0f2347;
            font-weight: 700;
            cursor: pointer;
        }

        #catalog-profile-form .catalog-file:focus-visible {
            outline: 3px solid rgb(37 99 235 / 25%);
            outline-offset: 2px;
        }

        @media (max-width: 640px) {
            #catalog-profile-form .catalog-control {
                min-height: 52px;
                font-size: 16px;
            }
        }
    </style>
</x-exhibitor.layout>
