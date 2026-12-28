<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    @php
        $oldOptionIds = collect(old('option_ids', []))->map(fn ($id) => (int) $id)->all();
        $requestedOptionIds = array_map('intval', $requestedOptionIds);
        $selectedTotal = $options->whereIn('id', $oldOptionIds)->sum(fn ($option) => (float) ($option->applicable_price ?? 0));
        $placeholderIcons = [
            'insertion-catalogue' => 'layers',
            'affiche-balisage-exterieur' => 'map',
            'logo-tv-geantes-halls' => 'camera',
        ];
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 lg:space-y-7">
        <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#143765] to-[#2563EB] px-5 py-7 text-white shadow-lg sm:px-8 sm:py-9">
            <div class="pointer-events-none absolute -right-12 -top-20 size-64 rounded-full border-[34px] border-white/5"></div>
            <div class="pointer-events-none absolute -bottom-24 right-24 size-56 rounded-full bg-cyan-300/10 blur-2xl"></div>
            <div class="relative flex items-start gap-4 sm:items-center sm:gap-5">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl border border-white/15 bg-white/10 text-blue-100 shadow-inner sm:size-16">
                    <x-admin.icon name="camera" class="size-7 sm:size-8" />
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-blue-200">Services publicitaires additionnels</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Options de visibilité</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100 sm:text-base">Renforcez la visibilité de votre entreprise pendant REFRIGAIR EXPO 2027 avec des prestations complémentaires.</p>
                </div>
            </div>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                <p class="font-extrabold">Vérifiez les informations de votre demande.</p>
                @foreach ($errors->all() as $error)<p class="mt-1">{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('exhibitor.visibility-options.store') }}" data-visibility-options-form class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_21rem]">
            @csrf
            <div class="min-w-0 space-y-4">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div><p class="text-xs font-extrabold uppercase tracking-[.16em] text-blue-700">Catalogue des prestations</p><h2 class="mt-1 text-xl font-extrabold text-[#0F2347]">Choisissez vos options</h2></div>
                    <p class="text-sm text-slate-500">Tarifs de référence en {{ $currency }} HT</p>
                </div>
                @if (! $currency)
                    <p role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">Le pays de votre entreprise est manquant ou invalide. Contactez votre Commercial pour définir la devise applicable.</p>
                @endif

                <div class="grid gap-4 lg:grid-cols-2">
                    @forelse ($options as $option)
                        @php($alreadyRequested = in_array((int) $option->id, $requestedOptionIds, true))
                        <article @class(['group overflow-hidden rounded-2xl border bg-white shadow-sm transition', 'border-blue-300 ring-2 ring-blue-100' => in_array((int) $option->id, $oldOptionIds, true), 'border-slate-200 hover:border-blue-200 hover:shadow-md' => ! in_array((int) $option->id, $oldOptionIds, true)])>
                            <div class="relative grid h-40 place-items-center overflow-hidden bg-gradient-to-br from-blue-50 via-white to-emerald-50">
                                @if ($option->image_url)
                                    <img src="{{ $option->image_url }}" alt="{{ $option->name }}" class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <span class="grid size-20 place-items-center rounded-3xl border border-white bg-white/85 text-[#2563EB] shadow-sm" role="img" aria-label="Visuel illustratif pour {{ $option->name }}">
                                        <x-admin.icon :name="$placeholderIcons[$option->slug] ?? 'camera'" class="size-9" />
                                    </span>
                                    <span class="absolute bottom-3 right-3 rounded-full border border-white/80 bg-white/85 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500">Visuel illustratif</span>
                                @endif
                            </div>
                            <div class="p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0"><h3 class="text-base font-extrabold leading-6 text-[#0F2347]">{{ $option->name }}</h3><p class="mt-2 text-sm leading-6 text-slate-600">{{ $option->description }}</p></div>
                                    <span @class(['shrink-0 rounded-xl px-3 py-2 text-right', 'bg-blue-50' => $option->price_available, 'bg-amber-50' => ! $option->price_available])>
                                        @if ($option->price_available)
                                            <span class="block text-base font-black tabular-nums text-[#0F2347]">{{ number_format((float) $option->applicable_price, 2, ',', ' ') }}</span><span class="text-[10px] font-extrabold uppercase tracking-wide text-blue-700">{{ $option->applicable_currency }} HT</span>
                                        @else
                                            <span class="block max-w-28 text-xs font-extrabold leading-4 text-amber-800">Tarif indisponible</span><span class="text-[10px] font-bold uppercase text-amber-700">{{ $option->applicable_currency }} HT</span>
                                        @endif
                                    </span>
                                </div>
                                <label @class(['mt-5 flex min-h-12 items-center gap-3 rounded-xl border px-3 py-2.5 text-sm font-bold transition', 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-500' => $alreadyRequested || ! $option->price_available, 'cursor-pointer border-blue-100 bg-blue-50/60 text-[#0F2347] hover:bg-blue-50' => ! $alreadyRequested && $option->price_available])>
                                    <input type="checkbox" name="option_ids[]" value="{{ $option->id }}" data-option-price="{{ $option->applicable_price ?? 0 }}" @checked(! $alreadyRequested && $option->price_available && in_array((int) $option->id, $oldOptionIds, true)) @disabled($alreadyRequested || ! $option->price_available) class="size-4 rounded border-blue-300 text-[#2563EB] focus:ring-blue-500">
                                    <span>{{ $alreadyRequested ? 'Déjà incluse dans une demande active' : ($option->price_available ? 'Ajouter à ma sélection' : 'Tarif indisponible pour votre devise') }}</span>
                                </label>
                                @if (! $option->price_available)<p class="mt-2 text-xs leading-5 text-amber-800">Tarif indisponible pour votre devise. Veuillez contacter l’organisation.</p>@endif
                                @if ($alreadyRequested)<p class="mt-2 text-xs leading-5 text-slate-500">Cette prestation figure déjà dans une commande non annulée. Retrouvez son suivi dans <a href="{{ route('exhibitor.quotes.index') }}" class="font-bold text-blue-700 underline">Devis &amp; Factures</a>.</p>@endif
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600 lg:col-span-2">Aucune option de visibilité n’est disponible actuellement.</div>
                    @endforelse
                </div>
            </div>

            <aside class="space-y-4 xl:sticky xl:top-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="visibility-selection-heading">
                    <div class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="layers" class="size-5" /></span><div><p class="text-xs font-bold uppercase tracking-wide text-blue-700">Votre sélection</p><h2 id="visibility-selection-heading" class="font-extrabold text-[#0F2347]">Récapitulatif</h2></div></div>
                    <div data-selection-list class="mt-4 space-y-2">
                        @forelse ($options->whereIn('id', $oldOptionIds) as $selectedOption)
                            <div class="flex justify-between gap-3 text-sm"><span class="min-w-0 text-slate-600">{{ $selectedOption->name }}</span><span class="shrink-0 font-bold tabular-nums text-slate-800">{{ number_format((float) $selectedOption->applicable_price, 2, ',', ' ') }} {{ $currency }}</span></div>
                        @empty
                            <p data-empty-selection class="rounded-xl bg-slate-50 px-3 py-3 text-sm text-slate-500">Aucune prestation sélectionnée.</p>
                        @endforelse
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-3 border-t border-slate-100 pt-4"><span class="text-sm font-bold text-slate-600">Total de référence HT</span><span data-selection-total class="text-xl font-black tabular-nums text-[#0F2347]">{{ number_format((float) $selectedTotal, 2, ',', ' ') }} {{ $currency }}</span></div>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Le montant est indicatif. Finance vérifiera les données comptables et fiscales sur la facture officielle.</p>
                </section>

                <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="visibility-company-heading">
                    <h2 id="visibility-company-heading" class="flex items-center gap-2 font-extrabold text-[#0F2347]"><x-admin.icon name="building" class="size-5 text-blue-700" />Informations de facturation</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Le numéro RC sera conservé dans le snapshot de la demande financière.</p>
                    <div class="mt-4 rounded-xl bg-slate-50 px-3 py-2.5"><p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Entreprise</p><p class="mt-1 text-sm font-bold text-slate-800">{{ $exhibitor->company_name ?: 'Entreprise' }}</p></div>
                    <label for="visibility-rc-number" class="mt-4 block text-sm font-bold text-slate-700">Numéro RC <span class="text-rose-600" aria-hidden="true">*</span></label>
                    <input id="visibility-rc-number" name="rc_number" value="{{ old('rc_number', $exhibitor->rc_number) }}" maxlength="100" required autocomplete="off" class="mt-1.5 min-h-11 w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" placeholder="Saisissez le numéro RC">
                    @error('rc_number')<p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>@enderror
                    <button type="submit" data-submit-visibility disabled class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-4 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500 disabled:shadow-none">
                        <x-admin.icon name="arrow-right" class="size-4" />Demander ces options
                    </button>
                    <p class="mt-2 text-center text-xs text-slate-500">La demande sera transmise au Département Finance.</p>
                </section>
            </aside>
        </form>
    </div>

    <script>
        (() => {
            const form = document.querySelector('[data-visibility-options-form]');
            if (!form) return;

            const checkboxes = [...form.querySelectorAll('input[name="option_ids[]"]:not(:disabled)')];
            const totalNode = form.querySelector('[data-selection-total]');
            const submitButton = form.querySelector('[data-submit-visibility]');
            const listNode = form.querySelector('[data-selection-list]');
            const currency = @json($currency ?? '—');
            const formatter = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const update = () => {
                const selected = checkboxes.filter((checkbox) => checkbox.checked);
                const total = selected.reduce((sum, checkbox) => sum + Number(checkbox.dataset.optionPrice || 0), 0);
                totalNode.textContent = `${formatter.format(total)} ${currency}`;
                submitButton.disabled = selected.length === 0;
                listNode.replaceChildren();

                if (selected.length === 0) {
                    const empty = document.createElement('p');
                    empty.dataset.emptySelection = '';
                    empty.className = 'rounded-xl bg-slate-50 px-3 py-3 text-sm text-slate-500';
                    empty.textContent = 'Aucune prestation sélectionnée.';
                    listNode.append(empty);
                    return;
                }

                selected.forEach((checkbox) => {
                    const label = checkbox.closest('article')?.querySelector('h3')?.textContent?.trim() || 'Option de visibilité';
                    const row = document.createElement('div');
                    row.className = 'flex justify-between gap-3 text-sm';
                    const name = document.createElement('span');
                    name.className = 'min-w-0 text-slate-600';
                    name.textContent = label;
                    const price = document.createElement('span');
                    price.className = 'shrink-0 font-bold tabular-nums text-slate-800';
                    price.textContent = `${formatter.format(Number(checkbox.dataset.optionPrice || 0))} ${currency}`;
                    row.append(name, price);
                    listNode.append(row);
                });
            };

            checkboxes.forEach((checkbox) => checkbox.addEventListener('change', update));
            update();
        })();
    </script>
</x-exhibitor.layout>
