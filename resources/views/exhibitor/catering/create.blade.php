<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor" :show-sponsorship-banner="false" title="Catering — Précommande de repas">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="overflow-hidden rounded-2xl">
            <h1 class="sr-only">Catering — Précommande de repas</h1>
            <img
                src="{{ asset('assets/catering/images/catering_banner_sans_espaces.webp') }}"
                alt="Catering — Précommande de repas"
                width="1161"
                height="130"
                class="catering-page-banner block h-auto w-full"
            >
            <div class="border border-t-0 border-blue-100 bg-white px-4 py-3 sm:hidden">
                <h2 class="text-base font-black tracking-tight text-[#0F2347]">Catering — Précommande de repas</h2>
                <p class="mt-1 text-sm leading-5 text-slate-600">Organisez les repas de votre &eacute;quipe pour Refrigair Expo 2027.</p>
            </div>
        </header>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"><p class="font-bold">Vérifiez les informations de la précommande.</p><ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <main class="min-w-0 space-y-5">
                <section role="note" aria-labelledby="catering-deadline-title" class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-950 shadow-sm sm:p-5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-red-100 text-red-700"><x-admin.icon name="alert-triangle" class="size-5" /></span>
                    <div class="min-w-0"><h2 id="catering-deadline-title" class="font-black tracking-wide text-red-900">ATTENTION — DATE LIMITE DE PRÉCOMMANDE</h2><p class="mt-1 leading-5 text-red-900">Effectuez vos précommandes de repas au plus tard le 1er janvier 2027, pour les journées des 2, 3 et 4 février 2027.</p></div>
                </section>

                <form id="catering-order-form" method="POST" action="{{ route('exhibitor.catering.store') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <div id="catering-hidden-items"></div>

                    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[0.45fr_0.55fr]">
                    <section aria-labelledby="salon-days-title" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#2563EB]"><x-admin.icon name="calendar-days" class="size-5" /></span>
                            <div><h2 id="salon-days-title" class="text-lg font-extrabold text-[#0F2347]">Journ&eacute;es du salon</h2><p class="mt-1 text-sm text-slate-600">Pour quelles journ&eacute;es souhaitez-vous commander ?</p></div>
                        </div>
                        <div class="mt-4 space-y-2">
                            @foreach ($dates as $date)
                                <label data-date-card data-available="{{ $date['available'] ? '1' : '0' }}" class="group flex min-h-16 items-center gap-3 rounded-xl border p-3 transition-colors duration-150 {{ ! $date['available'] ? 'cursor-not-allowed border-slate-200 bg-slate-50 opacity-70' : ($initialDays->has($date['value']) ? 'cursor-pointer border-blue-500 bg-blue-50 focus-within:ring-2 focus-within:ring-blue-200' : 'cursor-pointer border-slate-200 bg-white hover:border-blue-300 hover:bg-blue-50/40 focus-within:ring-2 focus-within:ring-blue-200') }}">
                                    <span data-day-icon class="grid size-8 shrink-0 place-items-center rounded-lg {{ ! $date['available'] ? 'bg-slate-200 text-slate-500' : ($initialDays->has($date['value']) ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600') }}"><x-admin.icon :name="$date['available'] ? 'calendar-check' : 'lock-keyhole'" class="size-4" /></span>
                                    <span class="min-w-0 flex-1"><strong class="block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $date['weekday'] }}</strong><span class="mt-0.5 block text-sm font-extrabold text-[#0F2347]">{{ $date['full_date'] }}</span>@unless ($date['available'])<span class="mt-1 block text-xs font-semibold leading-4 text-slate-500">Commandes clôturées</span>@endunless</span>
                                    <input type="checkbox" data-day-date value="{{ $date['value'] }}" @checked($initialDays->has($date['value'])) @disabled(! $date['available']) aria-label="{{ $date['label'] }}" class="ml-auto size-5 shrink-0 rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-3 flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-600"><x-admin.icon name="calendar-days" class="size-4 shrink-0 text-blue-700" /><span data-selected-days-count data-total-days="{{ $dates->count() }}" aria-live="polite">{{ $initialDays->count() }} {{ $initialDays->count() > 1 ? 'journées sélectionnées' : 'journée sélectionnée' }} sur {{ $dates->count() }}</span></div>
                        @error('days')<p role="alert" class="mt-2 text-sm font-semibold text-rose-700">{{ $message }}</p>@enderror
                    </section>

                    <section aria-labelledby="pickup-info-title" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#2563EB]"><x-admin.icon name="package-check" class="size-5" /></span>
                            <div><h2 id="pickup-info-title" class="text-lg font-extrabold text-[#0F2347]">Informations de retrait</h2><p class="mt-1 text-sm text-slate-500">Les repas seront remis au stand de votre entreprise.</p></div>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @if (filled($exhibitor->rc_number))
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 sm:col-span-2">
                                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-emerald-800"><x-admin.icon name="file-check" class="size-4" />Num&eacute;ro RC</p>
                                    <p class="mt-1 break-all text-sm font-extrabold text-[#0F2347]">{{ $exhibitor->rc_number }}</p>
                                    <p class="mt-1 text-xs text-slate-600">Num&eacute;ro enregistr&eacute; sur votre fiche entreprise, repris sans modification.</p>
                                </div>
                            @else
                                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">
                                    <span class="mb-1.5 flex items-center gap-2"><x-admin.icon name="file-text" class="size-4 text-blue-700" />Num&eacute;ro RC</span>
                                    <input name="rc_number" value="{{ old('rc_number') }}" maxlength="100" required aria-invalid="{{ $errors->has('rc_number') ? 'true' : 'false' }}" aria-describedby="rc-number-help rc-number-error" placeholder="Saisissez votre num&eacute;ro RC" class="min-h-11 w-full rounded-xl border-slate-300 focus:border-[#2563EB] focus:ring-[#2563EB] {{ $errors->has('rc_number') ? 'border-rose-500' : '' }}">
                                    <span id="rc-number-help" class="mt-1 block text-xs font-normal text-slate-500">Ce num&eacute;ro sera transmis au D&eacute;partement Finance avec la demande.</span>
                                    <span id="rc-number-error" class="mt-1 block text-xs font-semibold text-rose-700">{{ $errors->first('rc_number') }}</span>
                                </label>
                            @endif
                        </div>

                        <input type="hidden" name="pickup_mode" data-pickup-mode-value value="{{ old('pickup_mode', 'shared') }}">
                        <div data-same-contact-control class="mt-4" @if ($initialDays->count() < 2) hidden @endif>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-blue-100 bg-blue-50/60 p-3 text-sm font-semibold text-[#0F2347] focus-within:ring-2 focus-within:ring-blue-200">
                                <input type="checkbox" data-same-contact @checked(old('pickup_mode', 'shared') === 'shared') class="size-4 rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                                <x-admin.icon name="users-round" class="size-4 shrink-0 text-blue-700" />
                                <span>Utiliser le m&ecirc;me contact pour toutes les journ&eacute;es s&eacute;lectionn&eacute;es</span>
                            </label>
                        </div>

                        <div data-shared-contact class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                <span class="mb-1.5 flex items-center gap-2"><x-admin.icon name="user-round" class="size-4 text-blue-700" />Nom complet</span>
                                <input name="shared_pickup_name" value="{{ old('shared_pickup_name', $exhibitor->contact_name) }}" maxlength="191" required aria-invalid="{{ $errors->has('shared_pickup_name') ? 'true' : 'false' }}" placeholder="Nom et pr&eacute;nom" class="min-h-11 w-full rounded-xl border-slate-300 focus:border-[#2563EB] focus:ring-[#2563EB] {{ $errors->has('shared_pickup_name') ? 'border-rose-500' : '' }}">
                                <span class="mt-1 block text-xs font-semibold text-rose-700">{{ $errors->first('shared_pickup_name') }}</span>
                            </label>
                            <label class="block text-sm font-semibold text-slate-700">
                                <span class="mb-1.5 flex items-center gap-2"><x-admin.icon name="phone" class="size-4 text-blue-700" />T&eacute;l&eacute;phone</span>
                                <input name="shared_pickup_phone" value="{{ old('shared_pickup_phone', $exhibitor->phone) }}" maxlength="50" required aria-invalid="{{ $errors->has('shared_pickup_phone') ? 'true' : 'false' }}" placeholder="Num&eacute;ro de t&eacute;l&eacute;phone" class="min-h-11 w-full rounded-xl border-slate-300 focus:border-[#2563EB] focus:ring-[#2563EB] {{ $errors->has('shared_pickup_phone') ? 'border-rose-500' : '' }}">
                                <span class="mt-1 block text-xs font-semibold text-rose-700">{{ $errors->first('shared_pickup_phone') }}</span>
                            </label>
                        </div>

                        <div data-day-contacts class="mt-3 space-y-3" hidden>
                            @foreach ($dates as $date)
                                @php($initialDay = $initialDays->get($date['value'], []))
                                @php($contactIndex = $initialDays->keys()->search($date['value']))
                                <fieldset data-day-contact data-contact-date="{{ $date['value'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3" hidden>
                                    <legend class="flex items-center gap-2 px-1 text-sm font-extrabold text-[#0F2347]"><x-admin.icon name="calendar" class="size-4 text-blue-700" />{{ $date['label'] }}</legend>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="block text-sm font-semibold text-slate-700"><span class="mb-1.5 flex items-center gap-2"><x-admin.icon name="user-round" class="size-4 text-blue-700" />Nom complet</span><input data-day-pickup-name value="{{ $initialDay['pickup_name'] ?? $exhibitor->contact_name }}" maxlength="191" placeholder="Nom et pr&eacute;nom" class="min-h-11 w-full rounded-xl border-slate-300 focus:border-[#2563EB] focus:ring-[#2563EB]"><span class="mt-1 block text-xs font-semibold text-rose-700">{{ $contactIndex !== false ? $errors->first("days.{$contactIndex}.pickup_name") : '' }}</span></label>
                                        <label class="block text-sm font-semibold text-slate-700"><span class="mb-1.5 flex items-center gap-2"><x-admin.icon name="phone" class="size-4 text-blue-700" />T&eacute;l&eacute;phone</span><input data-day-pickup-phone value="{{ $initialDay['pickup_phone'] ?? $exhibitor->phone }}" maxlength="50" placeholder="Num&eacute;ro de t&eacute;l&eacute;phone" class="min-h-11 w-full rounded-xl border-slate-300 focus:border-[#2563EB] focus:ring-[#2563EB]"><span class="mt-1 block text-xs font-semibold text-rose-700">{{ $contactIndex !== false ? $errors->first("days.{$contactIndex}.pickup_phone") : '' }}</span></label>
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>

                        <p class="mt-4 flex items-center gap-2 rounded-xl bg-slate-50 p-3 text-sm"><x-admin.icon name="storefront" class="size-4 shrink-0 text-slate-500" /><span class="text-slate-500">Stand</span><strong class="ml-auto text-[#0F2347]">{{ $exhibitor->stand_number ?: 'Non attribu&eacute;' }}</strong><span class="text-xs text-slate-500">(lecture seule)</span></p>
                    </section>
                    </div>

                    <div id="catering-day-panels" class="space-y-5">
                        @foreach ($dates as $date)
                            <section data-day-panel data-date="{{ $date['value'] }}" data-date-label="{{ $date['label'] }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" hidden>
                                <header class="flex flex-wrap items-center justify-between gap-3"><div><p class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-blue-700"><x-admin.icon name="calendar" class="size-4" />Commande de la journ&eacute;e</p><h2 class="mt-1 text-xl font-extrabold text-[#0F2347]">{{ $date['label'] }}</h2></div><button type="button" data-copy-day class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-[#1d4e89] hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500" hidden><x-admin.icon name="copy" class="size-4" />Copier la s&eacute;lection vers les autres journ&eacute;es</button></header>
                                @unless ($date['available'])<p class="rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-800">{{ $date['reason'] }}</p>@endunless
                                <div class="grid gap-4 md:grid-cols-2">
                                    @foreach ($productsByCategory as $category => $products)
                                        @foreach ($products as $product)
                                            @php($groups = $product->compositionChoiceGroups())
                                            @php($choiceOptions = $product->compositionChoiceOptions())
                                            @php($multipleCompositions = in_array($product->code, ['BOX-LUNCH-CLASSIC', 'BOX-LUNCH-PREMIUM'], true))
                                            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white" data-product-card data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-price="{{ $product->display_tariff['amount'] ?? '' }}" data-currency="{{ $product->display_tariff['currency'] ?? '' }}" data-available="{{ $product->display_price_available ? '1' : '0' }}" data-multiple-compositions="{{ $multipleCompositions ? '1' : '0' }}">
                                                @if ($product->display_image_url)<img src="{{ $product->display_image_url }}" alt="{{ $product->name }}" class="h-36 w-full object-cover">@else<div class="grid h-28 place-items-center bg-gradient-to-br from-blue-50 to-slate-100 text-blue-300"><x-admin.icon name="catering" class="size-10"/></div>@endif
                                                <div class="space-y-3 p-4"><div><h3 class="font-extrabold text-[#0F2347]">{{ $product->name }}</h3>@if ($product->description)<p class="mt-1 text-sm text-slate-600">{{ $product->description }}</p>@endif @if ($product->composition)<p class="mt-2 whitespace-pre-line text-xs text-slate-500">{{ $product->composition }}</p>@endif</div>
                                                    <p class="font-black {{ $product->display_price_available ? 'text-[#0F2347]' : 'text-amber-700' }}">@if ($product->display_price_available){{ number_format((float) $product->display_tariff['amount'], 2, ',', ' ') }} {{ $product->display_tariff['currency'] }}@if ($product->display_tariff['price_basis'])<span class="ml-1 text-xs font-semibold text-slate-500">? {{ $product->display_tariff['price_basis'] }}</span>@endif @else Tarif indisponible @endif</p>
                                                    @if ($product->fixedCompositionLines())<div class="rounded-xl bg-slate-50 p-3"><p class="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Inclus dans la formule</p><ul class="mt-2 space-y-1 text-sm text-slate-700">@foreach ($product->fixedCompositionLines() as $line)<li>{{ $line }}</li>@endforeach</ul></div>@endif
                                                    @if ($multipleCompositions)
                                                        <div data-composition-list class="space-y-3"></div>
                                                        <template data-composition-template><fieldset data-composition class="rounded-xl border border-slate-200 bg-slate-50/70 p-3"><legend data-composition-title class="mb-3 text-sm font-extrabold text-[#0F2347]">Composition</legend><div class="mb-2 flex justify-end"><button type="button" data-remove-composition class="min-h-8 rounded-lg px-2 text-xs font-bold text-rose-700 hover:bg-rose-50">Supprimer cette composition</button></div><label class="mb-3 block text-xs font-bold text-slate-600">Quantit&eacute; de Box<input data-composition-quantity type="number" min="1" max="1000" value="1" inputmode="numeric" aria-invalid="false" class="mt-1 block h-10 w-full rounded-lg border-slate-300 text-sm"></label><div class="grid gap-2 sm:grid-cols-2">@foreach ($groups as $key => $label)@php($choices = $choiceOptions[$key] ?? [])<label class="text-xs font-semibold text-slate-600">{{ $label }}<select data-choice="{{ $key }}" data-choice-label="{{ $label }}" @if ($choices) required @else disabled @endif aria-invalid="false" class="mt-1 min-h-10 w-full rounded-lg border-slate-300 bg-white text-sm"><option value="">S&eacute;lectionner</option>@foreach ($choices as $choice)<option value="{{ $choice }}">{{ $choice }}</option>@endforeach</select></label>@endforeach</div></fieldset></template>
                                                        <button type="button" data-add-composition class="inline-flex min-h-9 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-[#1d4e89]">+ Ajouter une composition</button>
                                                    @else
                                                        <label class="block text-xs font-bold text-slate-600">Quantit&eacute;<input data-quantity type="number" min="1" max="1000" value="1" class="mt-1 block h-10 w-24 rounded-lg border-slate-300"></label>
                                                    @endif
                                                    <button type="button" data-add @disabled(! $product->display_price_available || ! $date['available']) class="inline-flex min-h-10 w-full items-center justify-center rounded-xl bg-[#2563EB] px-4 text-sm font-bold text-white disabled:cursor-not-allowed disabled:bg-slate-300">{{ ! $product->display_price_available ? 'Tarif indisponible' : 'Ajouter au panier' }}</button>
                                                </div>
                                            </article>
                                        @endforeach
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                </form>
            </main>

            <aside class="xl:sticky xl:top-5"><section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5"><div class="flex items-center justify-between"><div><p class="text-xs font-black uppercase tracking-widest text-blue-700">Votre sélection</p><h2 class="mt-1 text-xl font-extrabold text-[#0F2347]">Ma précommande</h2></div><span id="cart-count" class="grid size-9 place-items-center rounded-xl bg-blue-50 text-sm font-black text-blue-800">0</span></div><div id="cart-lines" class="mt-4 space-y-3"><p id="cart-empty" class="rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-500">Votre panier est vide.</p></div><div class="mt-4 border-t border-slate-100 pt-4"><div class="flex justify-between text-sm text-slate-500"><span>Total de référence</span><span id="cart-total">0,00</span></div><p id="cart-currency" class="mt-1 text-right text-xs text-slate-400">{{ $exhibitor->country_code === 'MA' ? 'MAD' : 'EUR' }}</p><p class="mt-3 text-xs leading-5 text-slate-500">Montant indicatif selon le tarif du catalogue. La base fiscale et la facture officielle sont vérifiées par Finance.</p><button type="submit" form="catering-order-form" formnovalidate id="submit-order" @disabled(! $dates->contains(fn ($date) => $date['available']) || $productsByCategory->flatten()->where('display_price_available', true)->isEmpty()) class="mt-4 min-h-12 w-full rounded-xl bg-[#2563EB] px-4 text-sm font-extrabold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300">Valider la précommande</button></div></section></aside>
        </div>
    </div>

    <script>
        (() => {
            const cartByDay = new Map();
            const form = document.getElementById('catering-order-form');
            const hidden = document.getElementById('catering-hidden-items');
            const panels = [...document.querySelectorAll('[data-day-panel]')];
            const dateInputs = [...document.querySelectorAll('[data-day-date]')];
            const dateCards = [...document.querySelectorAll('[data-date-card]')];
            const dayContacts = [...document.querySelectorAll('[data-contact-date]')];
            const sharedContact = document.querySelector('[data-shared-contact]');
            const sameContactControl = document.querySelector('[data-same-contact-control]');
            const sameContact = document.querySelector('[data-same-contact]');
            const pickupModeInput = document.querySelector('[data-pickup-mode-value]');
            const selectedDaysCount = document.querySelector('[data-selected-days-count]');
            const initialDays = @json($initialDays->values());
            const count = document.getElementById('cart-count');
            const total = document.getElementById('cart-total');
            const lines = document.getElementById('cart-lines');
            const empty = document.getElementById('cart-empty');
            const money = value => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
            const toast = (type, title, message) => window.showToast?.({ type, title, message, duration: 4000, replaceExisting: true, scope: 'catering-cart' });
            const pickupMode = () => selectedDates().length > 1 && !sameContact.checked ? 'per_day' : 'shared';
            const selectedDates = () => dateInputs.filter(input => input.checked).map(input => input.value);
            const dateLabel = date => panels.find(panel => panel.dataset.date === date)?.dataset.dateLabel || date;

            function setInvalid(input, invalid) {
                if (!input) return;
                input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
                input.classList.toggle('border-rose-500', invalid);
                input.classList.toggle('ring-2', invalid);
                input.classList.toggle('ring-rose-200', invalid);
            }
            function renumber(card) {
                card.querySelectorAll('[data-composition]').forEach((group, index) => {
                    group.dataset.compositionNumber = String(index + 1);
                    group.querySelector('[data-composition-title]').textContent = `Composition ${index + 1}`;
                });
            }
            function addComposition(card) {
                const template = card.querySelector('[data-composition-template]');
                const list = card.querySelector('[data-composition-list]');
                if (!template || !list || list.children.length >= 50) return;
                list.append(template.content.firstElementChild.cloneNode(true));
                renumber(card);
            }
            function renderCart() {
                lines.querySelectorAll('[data-cart-day]').forEach(node => node.remove());
                const activeDates = selectedDates();
                empty.hidden = activeDates.some(date => (cartByDay.get(date) || []).length > 0);
                let overall = 0;
                let pieces = 0;
                activeDates.forEach(date => {
                    const entries = cartByDay.get(date) || [];
                    const dayTotal = entries.reduce((sum, line) => sum + Number(line.price) * line.quantity, 0);
                    const dayPieces = entries.reduce((sum, line) => sum + line.quantity, 0);
                    overall += dayTotal;
                    pieces += dayPieces;
                    const day = document.createElement('section'); day.dataset.cartDay = '1'; day.className = 'rounded-xl border border-slate-200 p-3';
                    const heading = document.createElement('h3'); heading.className = 'text-sm font-extrabold text-[#0F2347]'; heading.textContent = `${dateLabel(date)} - ${dayPieces} repas`;
                    const subtotal = document.createElement('p'); subtotal.className = 'mt-1 text-xs font-semibold text-slate-500'; subtotal.textContent = `Sous-total : ${money(dayTotal)} {{ $exhibitor->country_code === 'MA' ? 'MAD' : 'EUR' }}`;
                    day.append(heading, subtotal);
                    const grouped = new Map();
                    entries.forEach(line => {
                        if (!grouped.has(line.product_id)) grouped.set(line.product_id, { name: line.name, rows: [] });
                        grouped.get(line.product_id).rows.push(line);
                    });
                    grouped.forEach(product => {
                        const productTitle = document.createElement('p'); productTitle.className = 'mt-3 text-xs font-bold text-slate-700'; productTitle.textContent = product.name;
                        day.append(productTitle);
                        product.rows.forEach(line => {
                            const composition = document.createElement('div'); composition.className = 'mt-1 rounded-lg bg-slate-50 p-2';
                            const summary = document.createElement('p'); summary.className = 'text-xs text-slate-700'; summary.textContent = `${line.quantity} \u00d7 ${Object.values(line.options).join(' / ') || 'Formule fixe'}`;
                            composition.append(summary);
                            if (Object.entries(line.options).length > 3) {
                                const details = document.createElement('p'); details.className = 'mt-1 text-[11px] text-slate-500'; details.textContent = Object.entries(line.options).map(([key, value]) => `${key.replaceAll('_', ' ')} : ${value}`).join(' \u00b7 ');
                                composition.append(details);
                            }
                            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'mt-1 text-[11px] font-bold text-rose-700'; remove.textContent = 'Retirer cette composition';
                            remove.addEventListener('click', () => { const current = cartByDay.get(date) || []; const index = current.indexOf(line); if (index !== -1) current.splice(index, 1); cartByDay.set(date, current); renderCart(); });
                            composition.append(remove);
                            day.append(composition);
                        });
                    });
                    if (!entries.length) {
                        const note = document.createElement('p'); note.className = 'mt-2 text-xs text-slate-400'; note.textContent = 'Aucun repas ajoute pour cette journee.'; day.append(note);
                    }
                    lines.append(day);
                });
                count.textContent = String(pieces);
                total.textContent = money(overall);
            }
            function syncDays() {
                const active = new Set(selectedDates());
                const activeCount = active.size;
                const mode = pickupMode();
                pickupModeInput.value = mode;
                selectedDaysCount.textContent = `${activeCount} ${activeCount > 1 ? 'journées sélectionnées' : 'journée sélectionnée'} sur ${selectedDaysCount.dataset.totalDays}`;
                dateCards.forEach(card => {
                    const input = card.querySelector('[data-day-date]');
                    const selected = Boolean(input?.checked);
                    const available = card.dataset.available === '1';
                    card.classList.toggle('border-blue-500', selected);
                    card.classList.toggle('bg-blue-50', selected);
                    card.classList.toggle('border-slate-200', !selected);
                    card.classList.toggle('bg-white', !selected && available);
                    card.classList.toggle('bg-slate-50', !selected && !available);
                    const icon = card.querySelector('[data-day-icon]');
                    if (available) {
                        icon.classList.toggle('bg-blue-100', selected);
                        icon.classList.toggle('text-blue-700', selected);
                        icon.classList.toggle('bg-slate-100', !selected);
                        icon.classList.toggle('text-slate-600', !selected);
                    }
                });
                panels.forEach(panel => {
                    const selected = active.has(panel.dataset.date);
                    panel.hidden = !selected;
                    panel.querySelectorAll('[data-copy-day]').forEach(button => { button.hidden = active.size < 2; });
                });
                sameContactControl.hidden = activeCount < 2;
                sharedContact.hidden = mode !== 'shared';
                dayContacts.forEach(contact => {
                    contact.hidden = mode !== 'per_day' || !active.has(contact.dataset.contactDate);
                });
                renderCart();
            }
            dateInputs.forEach(input => input.addEventListener('change', syncDays));
            sameContact.addEventListener('change', () => {
                const dates = selectedDates();
                if (sameContact.checked) {
                    const firstContact = dayContacts.find(contact => contact.dataset.contactDate === dates[0]);
                    const name = firstContact?.querySelector('[data-day-pickup-name]')?.value.trim();
                    const phone = firstContact?.querySelector('[data-day-pickup-phone]')?.value.trim();
                    const sharedName = form.querySelector('[name="shared_pickup_name"]');
                    const sharedPhone = form.querySelector('[name="shared_pickup_phone"]');
                    if (name && !sharedName.dataset.userEdited) sharedName.value = name;
                    if (phone && !sharedPhone.dataset.userEdited) sharedPhone.value = phone;
                } else {
                    const sharedName = form.querySelector('[name="shared_pickup_name"]').value.trim();
                    const sharedPhone = form.querySelector('[name="shared_pickup_phone"]').value.trim();
                    dates.forEach(date => {
                        const contact = dayContacts.find(item => item.dataset.contactDate === date);
                        const name = contact?.querySelector('[data-day-pickup-name]');
                        const phone = contact?.querySelector('[data-day-pickup-phone]');
                        if (name && !name.dataset.userEdited && sharedName) name.value = sharedName;
                        if (phone && !phone.dataset.userEdited && sharedPhone) phone.value = sharedPhone;
                    });
                }
                syncDays();
            });
            form.querySelectorAll('[name="shared_pickup_name"], [name="shared_pickup_phone"], [data-day-pickup-name], [data-day-pickup-phone]').forEach(input => {
                input.addEventListener('input', () => { input.dataset.userEdited = '1'; });
            });

            panels.forEach(panel => {
                const date = panel.dataset.date;
                panel.querySelectorAll('[data-product-card]').forEach(card => {
                    const multiple = card.dataset.multipleCompositions === '1';
                    if (multiple) addComposition(card);
                    card.addEventListener('change', event => {
                        const input = event.target.closest('[data-choice], [data-composition-quantity], [data-quantity]');
                        if (!input) return;
                        const invalid = input.matches('[data-choice]') ? input.required && !input.value.trim() : !Number.isInteger(Number(input.value)) || Number(input.value) < 1 || Number(input.value) > 1000;
                        setInvalid(input, invalid);
                    });
                    card.addEventListener('click', event => {
                        if (event.target.closest('[data-add-composition]')) { addComposition(card); return; }
                        const remove = event.target.closest('[data-remove-composition]');
                        if (remove) { remove.closest('[data-composition]')?.remove(); renumber(card); return; }
                        if (!event.target.closest('[data-add]')) return;
                        const groups = multiple ? [...card.querySelectorAll('[data-composition]')] : [card];
                        const prepared = [];
                        const issues = [];
                        if (multiple && groups.length === 0) issues.push({ number: 1, labels: ['ajouter une composition'], input: card.querySelector('[data-add-composition]') });
                        groups.forEach((group, index) => {
                            const number = index + 1;
                            const quantityInput = group.querySelector(multiple ? '[data-composition-quantity]' : '[data-quantity]');
                            const quantity = Number(quantityInput?.value);
                            const quantityInvalid = !Number.isInteger(quantity) || quantity < 1 || quantity > 1000;
                            setInvalid(quantityInput, quantityInvalid);
                            const missing = quantityInvalid ? ['quantit\u00e9 (1-1 000)'] : [];
                            const options = {};
                            group.querySelectorAll('[data-choice]').forEach(input => {
                                const invalid = input.required && !input.value.trim();
                                setInvalid(input, invalid);
                                if (invalid) missing.push(input.dataset.choiceLabel || input.dataset.choice);
                                else if (input.value.trim()) options[input.dataset.choice] = input.value.trim();
                            });
                            if (missing.length) issues.push({ number, labels: missing, input: group.querySelector('[aria-invalid="true"]') });
                            else prepared.push({ quantity, options });
                        });
                        const productId = Number(card.dataset.productId);
                        const existingUnits = (cartByDay.get(date) || []).filter(line => line.product_id === productId).reduce((sum, line) => sum + line.quantity, 0);
                        const totalUnits = existingUnits + prepared.reduce((sum, item) => sum + item.quantity, 0);
                        if (!issues.length && totalUnits > 1000) issues.push({ number: 1, labels: ['quantit\u00e9 totale maximum : 1 000'], input: groups[0]?.querySelector('[data-composition-quantity], [data-quantity]') });
                        if (issues.length) {
                            toast('warning', `Composition \u00e0 v\u00e9rifier - ${dateLabel(date)}`, issues.map(issue => `Composition ${issue.number} : ${issue.labels.join(', ')}`).join(' ; '));
                            issues[0].input?.focus();
                            return;
                        }
                        const product = { product_id: productId, name: card.dataset.productName, price: Number(card.dataset.price), currency: card.dataset.currency };
                        const dayCart = cartByDay.get(date) || [];
                        prepared.forEach(item => dayCart.push({ ...product, ...item }));
                        cartByDay.set(date, dayCart);
                        renderCart();
                        toast('success', 'Ajout au panier', `Formule ajout\u00e9e au panier - ${dateLabel(date)}`);
                    });
                });
                panel.querySelector('[data-copy-day]')?.addEventListener('click', () => {
                    const source = cartByDay.get(date) || [];
                    const targets = selectedDates().filter(target => target !== date);
                    if (!source.length || !targets.length) { toast('warning', 'Copie impossible', 'Ajoutez d\u2019abord des repas pour cette journ\u00e9e.'); return; }
                    const hasTargetOrders = targets.some(target => (cartByDay.get(target) || []).length > 0);
                    if (hasTargetOrders && !window.confirm('Cette action remplace les repas d\u00e9j\u00e0 pr\u00e9par\u00e9s pour les autres journ\u00e9es s\u00e9lectionn\u00e9es. Continuer ?')) return;
                    targets.forEach(target => cartByDay.set(target, source.map(line => ({ ...line, options: { ...line.options } }))));
                    renderCart();
                    toast('success', 'S\u00e9lection copi\u00e9e', `Les compositions du ${dateLabel(date)} ont \u00e9t\u00e9 copi\u00e9es vers les autres journ\u00e9es.`);
                });
            });

            initialDays.forEach(day => {
                const panel = panels.find(item => item.dataset.date === day.consumption_date);
                if (!panel) return;
                const restored = [];
                (day.items || []).forEach(item => {
                    const card = panel.querySelector(`[data-product-card][data-product-id="${Number(item.product_id)}"]`);
                    if (!card) return;
                    const multiple = card.dataset.multipleCompositions === '1';
                    let group = card;
                    if (multiple) {
                        const list = card.querySelector('[data-composition-list]');
                        if (list.children.length) addComposition(card);
                        else if (!list.children.length) addComposition(card);
                        group = [...list.querySelectorAll('[data-composition]')].at(-1);
                        group.querySelector('[data-composition-quantity]').value = item.quantity;
                        Object.entries(item.options || {}).forEach(([key, value]) => {
                            const choice = group.querySelector(`[data-choice="${key}"]`);
                            if (choice) choice.value = value;
                        });
                    } else {
                        const quantity = card.querySelector('[data-quantity]');
                        if (quantity) quantity.value = item.quantity;
                    }
                    restored.push({
                        product_id: Number(card.dataset.productId),
                        name: card.dataset.productName,
                        price: Number(card.dataset.price),
                        currency: card.dataset.currency,
                        quantity: Number(item.quantity),
                        options: item.options || {},
                    });
                });
                cartByDay.set(day.consumption_date, restored);
            });

            form.addEventListener('submit', event => {
                const days = selectedDates();
                if (!days.length) { event.preventDefault(); toast('warning', 'Journ\u00e9e requise', 'S\u00e9lectionnez au moins une journ\u00e9e de consommation.'); return; }
                const emptyDay = days.find(date => !(cartByDay.get(date) || []).length);
                if (emptyDay) { event.preventDefault(); toast('warning', 'Commande incompl\u00e8te', `Ajoutez au moins une formule pour le ${dateLabel(emptyDay)}.`); panels.find(panel => panel.dataset.date === emptyDay)?.scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
                const mode = pickupMode();
                if (mode === 'shared') {
                    const name = form.querySelector('[name="shared_pickup_name"]').value.trim();
                    const phone = form.querySelector('[name="shared_pickup_phone"]').value.trim();
                    if (!name || !phone) { event.preventDefault(); toast('warning', 'Contact de retrait requis', 'Renseignez le nom et le t\u00e9l\u00e9phone du contact commun.'); return; }
                }
                if (mode === 'per_day') {
                    const invalidContactDate = days.find(date => {
                        const contact = dayContacts.find(item => item.dataset.contactDate === date);
                        return !contact.querySelector('[data-day-pickup-name]').value.trim() || !contact.querySelector('[data-day-pickup-phone]').value.trim();
                    });
                    if (invalidContactDate) {
                        event.preventDefault();
                        toast('warning', 'Contact de retrait requis', `Renseignez le contact de retrait du ${dateLabel(invalidContactDate)}.`);
                        dayContacts.find(contact => contact.dataset.contactDate === invalidContactDate)?.querySelector('[data-day-pickup-name]')?.focus();
                        return;
                    }
                }
                hidden.replaceChildren();
                const append = (name, value) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; hidden.append(input); };
                days.forEach((date, dayIndex) => {
                    const panel = panels.find(item => item.dataset.date === date);
                    const contact = dayContacts.find(item => item.dataset.contactDate === date);
                    const pickupName = mode === 'shared' ? form.querySelector('[name="shared_pickup_name"]').value.trim() : contact.querySelector('[data-day-pickup-name]').value.trim();
                    const pickupPhone = mode === 'shared' ? form.querySelector('[name="shared_pickup_phone"]').value.trim() : contact.querySelector('[data-day-pickup-phone]').value.trim();
                    append(`days[${dayIndex}][consumption_date]`, date);
                    append(`days[${dayIndex}][pickup_name]`, pickupName);
                    append(`days[${dayIndex}][pickup_phone]`, pickupPhone);
                    (cartByDay.get(date) || []).forEach((line, lineIndex) => {
                        append(`days[${dayIndex}][items][${lineIndex}][product_id]`, line.product_id);
                        append(`days[${dayIndex}][items][${lineIndex}][quantity]`, line.quantity);
                        Object.entries(line.options).forEach(([key, value]) => append(`days[${dayIndex}][items][${lineIndex}][options][${key}]`, value));
                    });
                });
            });
            syncDays();
        })();
    </script>
</x-exhibitor.layout>
