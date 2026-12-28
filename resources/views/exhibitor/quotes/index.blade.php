<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    <div class="min-w-0 space-y-6">
        <header class="flex flex-col gap-4 rounded-3xl bg-[#0F2347] p-6 text-white shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div class="flex min-w-0 items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/10 text-blue-100"><x-admin.icon name="file-pdf" class="size-6"/></span>
                <div><p class="text-xs font-bold uppercase tracking-[.16em] text-blue-200">Espace Exposant · Suivi financier</p><h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Devis &amp; Factures</h1><p class="mt-2 text-sm text-blue-100 sm:text-base">Retrouvez vos demandes, devis et factures au même endroit.</p></div>
            </div>
            <a href="{{ route('exhibitor.quotes.index', ['create' => 1]) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-extrabold text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300"><x-admin.icon name="plus" class="size-4"/>Nouvelle demande</a>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif
        @foreach (['request_type', 'rc_number'] as $field)
            @error($field)<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ $message }}</div>@enderror
        @endforeach

        <section class="grid gap-4 sm:grid-cols-2" aria-label="Synthèse financière">
            <article class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="file-pdf" class="size-6"/></span><div><p class="text-sm font-semibold text-slate-600">Demandes en cours</p><p class="mt-1 text-3xl font-black tabular-nums text-[#0F2347]">{{ number_format($statistics['in_progress'], 0, ',', ' ') }}</p><p class="mt-1 text-xs text-slate-500">Demandes en traitement ou à régler</p></div></article>
            <article class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="grid size-12 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><x-admin.icon name="check-circle" class="size-6"/></span><div><p class="text-sm font-semibold text-slate-600">Documents disponibles</p><p class="mt-1 text-3xl font-black tabular-nums text-emerald-800">{{ number_format($statistics['available_documents'], 0, ',', ' ') }}</p><p class="mt-1 text-xs text-slate-500">Devis et factures envoyés par Finance</p></div></article>
        </section>

        @if ($showRequestForm)
            <section id="eligible-services" class="scroll-mt-6 space-y-4" aria-labelledby="new-request-heading">
                <header class="flex flex-col gap-3 rounded-2xl border border-blue-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5"><div class="flex items-center gap-3"><span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="plus"/></span><div><h2 id="new-request-heading" class="text-xl font-extrabold text-[#0F2347]">Nouvelle demande</h2><p class="text-sm text-slate-500">Sélectionnez la prestation souhaitée et renseignez les informations nécessaires.</p></div></div><a href="{{ route('exhibitor.quotes.index') }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"><x-admin.icon name="arrow-left" class="size-4"/>Retour à la liste</a></header>
                <form method="POST" action="#" class="space-y-4">
                    @csrf
                    <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="company-quote-details">
                        <h3 id="company-quote-details" class="flex items-center gap-2 font-extrabold text-[#0F2347]"><x-admin.icon name="building" class="size-5 text-blue-700"/>Informations de l’entreprise</h3>
                        <p class="mt-1 text-sm text-slate-500">Le numéro RC sera enregistré sur chaque demande pour assurer sa traçabilité.</p>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-xl bg-slate-50 px-4 py-3"><p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500"><x-admin.icon name="building" class="size-4"/>Entreprise</p><p class="mt-1 font-bold text-slate-800">{{ $exhibitor->company_name ?: 'Entreprise' }}</p></div>
                            <div><label for="rc-number" class="flex items-center gap-2 text-sm font-bold text-slate-700"><x-admin.icon name="file-pdf" class="size-4 text-blue-700"/>Numéro RC (Registre de Commerce) <span class="text-rose-600" aria-hidden="true">*</span></label><input id="rc-number" name="rc_number" value="{{ old('rc_number', $exhibitor->rc_number) }}" maxlength="100" required autocomplete="off" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" placeholder="Saisissez le numéro RC"><p class="mt-1.5 text-xs text-slate-500">Ce numéro est obligatoire pour transmettre une demande.</p></div>
                        </div>
                    </section>

                    <section class="grid gap-4 xl:grid-cols-2" aria-label="Prestations éligibles">
                        @if($eligibleSlots->isEmpty() && $eligibleEquipmentRequests->isEmpty())
                            <article class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm xl:col-span-2"><span class="mx-auto grid size-12 place-items-center rounded-full bg-blue-50 text-blue-700"><x-admin.icon name="inbox"/></span><h3 class="mt-3 font-extrabold text-[#0F2347]">Aucune demande éligible actuellement</h3><p class="mx-auto mt-1 max-w-xl text-sm leading-6 text-slate-600">Les réservations confirmées et les demandes d’équipement validées apparaîtront ici lorsqu’elles pourront faire l’objet d’une demande financière.</p></article>
                        @else
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-2 flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="calendar"/></span><div><h3 class="font-extrabold text-[#0F2347]">Conférences &amp; Lounge</h3><p class="text-xs text-slate-500">Réservations confirmées</p></div></div>
                            @forelse ($eligibleSlots as $slot)
                                @php
                                    $slotHasDisplayedPrice = is_numeric($slot->price_excl_tax) && (float) $slot->price_excl_tax > 0;
                                @endphp
                                <div class="flex flex-col gap-3 border-t border-slate-100 py-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div><p class="font-bold text-slate-800">{{ $slot->space?->name }} · {{ $slot->code }}</p><p class="mt-1 text-sm text-slate-600">{{ $slot->date->format('d/m/Y') }} · {{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}</p><p class="mt-1 text-xs text-slate-500">@if($slotHasDisplayedPrice){{ number_format((float) $slot->price_excl_tax, 2, ',', ' ') }} {{ $slot->price_currency ?: 'EUR' }} · montant de référence @else<span class="font-semibold text-amber-800">Tarif à confirmer</span>@endif</p></div>
                                    <div class="flex shrink-0 flex-wrap gap-2">@if($slotHasDisplayedPrice)<button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.slot', $slot) }}" class="rounded-xl bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700">Demander une facture</button>@else<button type="submit" name="request_type" value="quote" formaction="{{ route('exhibitor.quotes.request.slot', $slot) }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-bold text-blue-800 hover:bg-blue-50">Demander un devis</button><button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.slot', $slot) }}" class="rounded-xl bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700">Demander une facture</button>@endif</div>
                                </div>
                            @empty<p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">Aucune réservation confirmée n’est actuellement éligible.</p>@endforelse
                        </article>

                        @if ($exhibitor->canAccessStandEquipmentModules())
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="mb-2 flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-violet-50 text-violet-700"><x-admin.icon name="box"/></span><div><h3 class="font-extrabold text-[#0F2347]">Options du stand</h3><p class="text-xs text-slate-500">Demandes d’équipement validées</p></div></div>
                                @forelse ($eligibleEquipmentRequests as $equipmentRequest)
                                    @php
                                        $equipmentHasDisplayedPrice = $equipmentRequest->items->isNotEmpty()
                                            && $equipmentRequest->items->every(fn ($item) => is_numeric($item->unit_price) && (float) $item->unit_price > 0);
                                    @endphp
                                    <div class="border-t border-slate-100 py-4"><div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div><p class="font-bold text-slate-800">Demande #{{ $equipmentRequest->id }}</p><p class="mt-1 text-sm text-slate-600">{{ $equipmentRequest->items->sum('quantity') }} article(s) · tarifs de référence en {{ $equipmentRequest->currency ?: 'MAD' }}</p></div><div class="flex flex-wrap gap-2">@if($equipmentHasDisplayedPrice)<button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.equipment', $equipmentRequest) }}" class="rounded-xl bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700">Demander une facture</button>@else<button type="submit" name="request_type" value="quote" formaction="{{ route('exhibitor.quotes.request.equipment', $equipmentRequest) }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-bold text-blue-800 hover:bg-blue-50">Demander un devis</button><button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.equipment', $equipmentRequest) }}" class="rounded-xl bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700">Demander une facture</button>@endif</div></div>
                                        <ul class="mt-3 space-y-2">@foreach($equipmentRequest->items as $item)<li class="flex items-center gap-3 text-sm"><span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-lg border border-slate-200 bg-white">@if($item->product_image_url)<img src="{{ $item->product_image_url }}" alt="{{ $item->equipment_name }}" class="size-full object-contain p-1" loading="lazy">@else<span role="img" aria-label="Image non disponible pour {{ $item->equipment_name }}" class="text-slate-300">□</span>@endif</span><span class="min-w-0 flex-1">{{ $item->quantity }} × {{ $item->equipment_name }}</span><span class="text-right text-xs font-semibold text-slate-500">@if(is_numeric($item->unit_price) && (float)$item->unit_price > 0){{ number_format((float)$item->unit_price, 2, ',', ' ') }} {{ $equipmentRequest->currency ?: 'MAD' }} / unité · référence @else<span class="text-amber-800">Tarif à confirmer</span>@endif</span></li>@endforeach</ul>
                                    </div>
                                @empty<p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">Aucune demande d’équipement validée n’est actuellement éligible.</p>@endforelse
                            </article>
                        @endif
                        @endif
                    </section>
                    <aside class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-sm text-blue-950"><x-admin.icon name="info" class="mt-0.5 size-5 shrink-0 text-blue-700"/><p>Les demandes de devis ou de facture sont proposées uniquement pour les prestations éligibles à votre participation.</p></aside>
                </form>
            </section>
        @endif

        @unless($showRequestForm)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="finance-requests-heading">
            <div class="border-b border-slate-100 px-4 py-5 sm:px-6">
                <h2 id="finance-requests-heading" class="text-xl font-extrabold text-[#0F2347]">Suivi de mes demandes</h2>
                <nav class="mt-4 flex flex-wrap gap-2" aria-label="Mes demandes et factures"><a href="{{ route('exhibitor.quotes.index', ['tab' => 'requests']) }}" @class(['inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200', 'bg-[#0F2347] text-white' => $filters['tab'] === 'requests', 'border border-slate-200 text-slate-600 hover:bg-slate-50' => $filters['tab'] !== 'requests'])><x-admin.icon name="clipboard-check" class="size-4"/>Mes demandes</a><a href="{{ route('exhibitor.quotes.index', ['tab' => 'invoices']) }}" @class(['inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200', 'bg-[#0F2347] text-white' => $filters['tab'] === 'invoices', 'border border-slate-200 text-slate-600 hover:bg-slate-50' => $filters['tab'] !== 'invoices'])><x-admin.icon name="file-pdf" class="size-4"/>Mes factures</a></nav>
                <form method="GET" action="{{ route('exhibitor.quotes.index') }}" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_12rem_12rem_auto_auto]"><input type="hidden" name="tab" value="{{ $filters['tab'] }}"><label class="sr-only" for="finance-search">Rechercher une référence ou une prestation</label><div class="relative"><x-admin.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"/><input id="finance-search" name="search" value="{{ $filters['search'] }}" placeholder="Référence, prestation ou facture…" class="min-h-11 min-w-0 w-full rounded-xl border-slate-300 pl-9 text-sm focus:border-blue-600 focus:ring-blue-600"></div><label class="sr-only" for="finance-type">Type de demande</label><select id="finance-type" name="type" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="all">Tous les types</option><option value="quote" @selected($filters['type'] === 'quote')>Devis</option><option value="invoice" @selected($filters['type'] === 'invoice')>Facture</option></select><label class="sr-only" for="finance-status">Statut</label><select id="finance-status" name="status" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="all">Tous les statuts</option><option value="requested" @selected($filters['status'] === 'requested')>En attente</option><option value="approved" @selected($filters['status'] === 'approved')>En traitement</option><option value="issued" @selected($filters['status'] === 'issued')>Document envoyé</option><option value="accepted" @selected($filters['status'] === 'accepted')>Devis accepté</option><option value="revision_requested" @selected($filters['status'] === 'revision_requested')>Correction demandée</option><option value="refused" @selected($filters['status'] === 'refused')>Refusée</option><option value="paid" @selected($filters['status'] === 'paid')>Payée</option><option value="unpaid" @selected($filters['status'] === 'unpaid')>À payer</option></select><button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-4 text-sm font-bold text-white hover:bg-blue-700"><x-admin.icon name="filter" class="size-4"/>Filtrer</button><a href="{{ route('exhibitor.quotes.index', ['tab' => $filters['tab']]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-600 hover:bg-slate-50">Réinitialiser</a></form>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($orders as $order)
                    @php
                        $firstItem = $order->items->first();
                        $additionalItems = max(0, $order->items->count() - 1);
                        $quote = $order->quote;
                        $invoice = $order->invoice;
                        $isInvoiceRequest = $order->request_type === 'invoice' || $invoice !== null;
                        $state = $invoice?->status?->value ?? $quote?->status?->value ?? 'requested';
                        if ($invoice && $state === 'issued') {
                            $state = $order->payment?->status?->value === 'paid' ? 'paid' : 'unpaid';
                        }
                        $statusLabels = ['requested' => 'En attente', 'approved' => 'En traitement', 'issued' => 'Document envoyé', 'paid' => 'Payée', 'unpaid' => 'À payer', 'accepted' => 'Devis accepté', 'revision_requested' => 'Correction demandée', 'refused' => 'Refusée'];
                        $statusStyles = ['requested' => 'bg-amber-50 text-amber-800', 'approved' => 'bg-blue-50 text-blue-800', 'issued' => 'bg-emerald-50 text-emerald-800', 'paid' => 'bg-emerald-50 text-emerald-800', 'unpaid' => 'bg-amber-50 text-amber-800', 'accepted' => 'bg-violet-50 text-violet-800', 'revision_requested' => 'bg-orange-50 text-orange-800', 'refused' => 'bg-rose-50 text-rose-800'];
                        $referenceTotal = 0; $hasCompleteReference = $order->items->isNotEmpty();
                        foreach ($order->items as $line) { $unit = $line->source_snapshot['source_unit_amount'] ?? null; if (!is_numeric($unit) || (float) $unit <= 0) { $hasCompleteReference = false; break; } $referenceTotal += (float) $unit * $line->quantity; }
                    @endphp
                    <article class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:px-6">
                        <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">@if($firstItem?->product_image_url)<img src="{{ $firstItem->product_image_url }}" alt="{{ $firstItem->description }}" class="size-full object-contain p-1" loading="lazy">@elseif($firstItem?->visibilityOption)<x-admin.icon name="camera" class="size-6 text-blue-600" />@else<span role="img" aria-label="Image non disponible pour {{ $firstItem?->description ?? 'la prestation' }}" class="text-2xl text-slate-300">□</span>@endif</div>
                        <div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h3 class="truncate font-extrabold text-[#0F2347]">{{ $firstItem?->description ?? 'Prestation' }}</h3>@if($additionalItems)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-600">+{{ $additionalItems }} produit(s)</span>@endif</div><p class="mt-1 text-sm text-slate-600">Quantité : {{ $order->items->sum('quantity') }} @if($hasCompleteReference)<span class="text-slate-300">·</span> Prix réf. : {{ number_format($referenceTotal, 2, ',', ' ') }} {{ $order->currency }}@else<span class="text-slate-300">·</span> Tarif à confirmer @endif</p><p class="mt-1 text-xs text-slate-500">{{ $order->order_number }} · {{ $order->created_at?->format('d/m/Y') }}</p></div>
                        <div class="flex flex-wrap items-center gap-2 sm:justify-end"><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800">{{ $isInvoiceRequest ? 'Facture' : 'Devis' }}</span><span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusStyles[$state] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$state] ?? $state }}</span><a href="{{ route('exhibitor.orders.show', $order) }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-4 py-2 text-sm font-bold text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"><x-admin.icon name="eye" class="size-4"/>Voir les détails</a></div>
                    </article>
                @empty
                    <div class="p-8 text-center"><p class="font-semibold text-slate-700">Aucune demande ne correspond à votre recherche.</p><p class="mt-1 text-sm text-slate-500">Essayez d’ajuster les filtres ou créez une nouvelle demande.</p></div>
                @endforelse
            </div>
            @if($orders->hasPages())<div class="border-t border-slate-100 p-4">{{ $orders->links() }}</div>@endif
        </section>
        @endunless
    </div>
</x-exhibitor.layout>
