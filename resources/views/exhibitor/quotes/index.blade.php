<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    <div class="space-y-7">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[.16em] text-blue-200">Commandes & prestations</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Mes devis & factures</h1>
            <p class="mt-2 max-w-2xl text-sm text-blue-100">Demandez un devis pour une réservation confirmée ou une demande d’équipement validée. Le Département Finance assure le suivi après examen.</p>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif
        @error('request_type')
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ $message }}</div>
        @enderror

        <form method="POST" action="#" class="space-y-5">
            @csrf
            <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="company-quote-details">
                <div class="mb-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Avant votre demande</p>
                    <h2 id="company-quote-details" class="mt-1 text-lg font-extrabold text-[#0F2347]">Informations de l’entreprise</h2>
                    <p class="mt-1 text-sm text-slate-500">Vérifiez le numéro RC. Il sera enregistré sur chaque demande pour garder une trace des informations transmises.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Entreprise</p>
                        <p class="mt-1 font-bold text-slate-800">{{ $exhibitor->company_name ?: 'Entreprise' }}</p>
                    </div>
                    <div>
                        <label for="rc-number" class="block text-sm font-bold text-slate-700">Numéro RC (Registre de Commerce) <span class="text-rose-600" aria-hidden="true">*</span></label>
                        <input id="rc-number" name="rc_number" value="{{ old('rc_number', $exhibitor->rc_number) }}" maxlength="100" required autocomplete="off" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" placeholder="Saisissez le numéro RC">
                        @error('rc_number')
                            <p class="mt-1.5 text-sm font-semibold text-rose-700" role="alert">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-xs text-slate-500">Ce numéro est obligatoire pour transmettre une demande de devis.</p>
                    </div>
                </div>
            </section>

            <section class="grid gap-5 xl:grid-cols-2" aria-label="Prestations pouvant faire l’objet d’un devis">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="calendar"/></span>
                        <div>
                            <h2 class="font-extrabold text-[#0F2347]">Conférences & Lounge</h2>
                            <p class="text-xs text-slate-500">Réservations confirmées sans devis existant</p>
                        </div>
                    </div>
                    @forelse ($eligibleSlots as $slot)
                        @php
                            $slotCurrency = $slot->price_currency ?: 'EUR';
                            $slotBasis = config('orders.price_basis.'.$slotCurrency);
                            $slotHasDisplayedPrice = is_numeric($slot->price_excl_tax) && (float) $slot->price_excl_tax > 0;
                        @endphp
                        <div class="flex flex-col gap-4 border-t border-slate-100 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-800">{{ $slot->space?->name }} <span class="text-slate-400">·</span> {{ $slot->code }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $slot->date->format('d/m/Y') }} <span class="text-slate-400">·</span> {{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($slotHasDisplayedPrice)
                                        {{ number_format((float) $slot->price_excl_tax, 2, ',', ' ') }} {{ $slotCurrency }} <span class="text-slate-400">· {{ in_array($slotBasis, ['ht', 'ttc'], true) ? strtoupper($slotBasis).' · ' : 'base fiscale à confirmer · ' }}montant de référence</span>
                                    @else
                                        <span class="font-semibold text-amber-800">Tarif à confirmer</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap gap-2">
                                @if ($slotHasDisplayedPrice)
                                    <button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.slot', $slot) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">Demander une facture</button>
                                @else
                                    <button type="submit" name="request_type" value="quote" formaction="{{ route('exhibitor.quotes.request.slot', $slot) }}" class="inline-flex items-center justify-center rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-bold text-blue-800 transition hover:bg-blue-50">Demander un devis</button>
                                    <button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.slot', $slot) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">Demander une facture</button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl bg-slate-50 p-4 text-sm leading-6 text-slate-600">Aucune réservation confirmée ne peut actuellement faire l’objet d’une demande de devis.</p>
                    @endforelse
                </article>

                @if ($exhibitor->canAccessStandEquipmentModules())
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700"><x-admin.icon name="box"/></span>
                        <div>
                            <h2 class="font-extrabold text-[#0F2347]">Options du stand</h2>
                            <p class="text-xs text-slate-500">Demandes d’équipement validées sans devis existant</p>
                        </div>
                    </div>
                    @forelse ($eligibleEquipmentRequests as $equipmentRequest)
                        <div class="border-t border-slate-100 py-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="font-bold text-slate-800">Demande #{{ $equipmentRequest->id }}</p>
                                    <p class="mt-1 text-sm text-slate-600">{{ $equipmentRequest->items->sum('quantity') }} article(s) <span class="text-slate-400">·</span> tarifs de référence en {{ $equipmentRequest->currency ?: 'MAD' }}</p>
                                    <p class="mt-1 text-xs leading-5 text-amber-800">Le prix affiché reste une référence. Finance confirmera sa base fiscale, la TVA et les montants définitifs avant l’émission de toute facture.</p>
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    @php
                                        $equipmentCurrency = $equipmentRequest->currency ?: 'MAD';
                                        $equipmentBasis = config('orders.price_basis.'.$equipmentCurrency);
                                        $equipmentHasDisplayedPrice = $equipmentRequest->items->isNotEmpty()
                                            && $equipmentRequest->items->every(fn ($item) => is_numeric($item->unit_price) && (float) $item->unit_price > 0);
                                    @endphp
                                    @if ($equipmentHasDisplayedPrice)
                                        <button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.equipment', $equipmentRequest) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">Demander une facture</button>
                                    @else
                                        <button type="submit" name="request_type" value="quote" formaction="{{ route('exhibitor.quotes.request.equipment', $equipmentRequest) }}" class="inline-flex items-center justify-center rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-bold text-blue-800 transition hover:bg-blue-50">Demander un devis</button>
                                        <button type="submit" name="request_type" value="invoice" formaction="{{ route('exhibitor.quotes.request.equipment', $equipmentRequest) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">Demander une facture</button>
                                    @endif
                                </div>
                            </div>
                            <ul class="mt-4 space-y-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                                @foreach ($equipmentRequest->items as $item)
                                    <li class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 border-b border-slate-200/70 pb-2 last:border-0 last:pb-0">
                                        <span>{{ $item->quantity }} × {{ $item->equipment_name }}</span>
                                        <span class="text-xs font-semibold text-slate-500">
                                            @if (is_numeric($item->unit_price) && (float) $item->unit_price > 0)
                                                {{ number_format((float) $item->unit_price, 2, ',', ' ') }} {{ $equipmentRequest->currency ?: 'MAD' }} <span class="font-normal">(référence{{ in_array($equipmentBasis, ['ht', 'ttc'], true) ? ' · '.strtoupper($equipmentBasis) : ' · base fiscale à confirmer' }})</span>
                                            @else
                                                <span class="text-amber-800">Tarif à confirmer</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <p class="rounded-xl bg-slate-50 p-4 text-sm leading-6 text-slate-600">Aucune demande d’équipement validée ne peut actuellement faire l’objet d’une demande de devis.</p>
                    @endforelse
                </article>
                @endif
            </section>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="quote-history-heading">
            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                <h2 id="quote-history-heading" class="text-lg font-extrabold text-[#0F2347]">Suivi de mes demandes</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Consultez ici les décisions du Département Finance. Les PDF restent privés jusqu’à leur envoi explicite.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    @php
                        $quote = $order->quote;
                        $invoice = $order->invoice;
                        $state = $quote?->status?->value ?? 'requested';
                        $labels = ['requested' => 'En attente d’examen', 'approved' => 'Prise en charge · préparation du devis', 'issued' => 'Devis envoyé', 'accepted' => 'Devis accepté', 'revision_requested' => 'Correction demandée', 'refused' => 'Refusée'];
                        $styles = ['requested' => 'bg-amber-50 text-amber-800', 'approved' => 'bg-blue-50 text-blue-800', 'issued' => 'bg-emerald-50 text-emerald-800', 'accepted' => 'bg-violet-50 text-violet-800', 'revision_requested' => 'bg-orange-50 text-orange-800', 'refused' => 'bg-rose-50 text-rose-800'];
                        $sentDocuments = $quote?->documents?->whereNotNull('sent_at') ?? collect();
                        $latestSentDocument = $sentDocuments->sortByDesc('sent_at')->first();
                        $invoiceDocuments = $invoice?->documents?->whereNotNull('sent_at') ?? collect();
                        $latestSentInvoiceDocument = $invoiceDocuments->sortByDesc('sent_at')->first();
                    @endphp
                    <article id="{{ $invoice ? 'invoice-'.$invoice->id : 'order-'.$order->id }}" class="p-5 sm:px-6 sm:py-6">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-extrabold text-slate-800">{{ $invoice && ! $quote ? 'Demande de facture' : 'Demande de devis' }} · {{ $order->order_number }}</h3>
                                    @if ($quote)<span class="rounded-full px-3 py-1 text-xs font-bold {{ $styles[$state] ?? 'bg-slate-100 text-slate-700' }}">{{ $labels[$state] ?? $state }}</span>@endif
                                    @if ($invoice)<span class="rounded-full px-3 py-1 text-xs font-bold {{ $invoice->status->value === 'issued' ? 'bg-emerald-50 text-emerald-800' : ($invoice->status->value === 'refused' ? 'bg-rose-50 text-rose-800' : 'bg-blue-50 text-blue-800') }}">Facture : {{ ['requested' => 'en attente', 'approved' => 'montants validés', 'issued' => 'émise', 'refused' => 'refusée'][$invoice->status->value] ?? $invoice->status->value }}</span>@endif
                                </div>
                                <p class="mt-1 text-xs text-slate-500">Envoyée le {{ ($quote?->created_at ?? $invoice?->created_at ?? $order->created_at)?->format('d/m/Y à H:i') }} <span class="text-slate-300">·</span> devise {{ $order->currency }}</p>
                                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                                    @foreach ($order->items as $item)
                                        <li class="rounded-lg bg-slate-50 px-3 py-2">
                                            <span class="font-medium">{{ $item->quantity }} × {{ $item->description }}</span>
                                            @php($referenceAmount = $item->source_snapshot['source_unit_amount'] ?? null)
                                            <span class="mt-1 block text-xs text-slate-500">
                                                @if (is_numeric($referenceAmount) && (float) $referenceAmount > 0)
                                                    {{ number_format((float) $referenceAmount, 2, ',', ' ') }} {{ $order->currency }} / unité <span class="text-slate-400">(référence)</span>
                                                @else
                                                    <span class="font-semibold text-amber-800">Tarif à confirmer</span>
                                                @endif
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($quote?->decision_reason)
                                    <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm leading-6 text-slate-700"><strong class="text-[#0F2347]">Commentaire du Département Finance :</strong> {{ $quote->decision_reason }}</p>
                                @endif
                            </div>
                        </div>
                        @if (in_array($state, ['issued', 'revision_requested', 'accepted'], true) && $latestSentDocument)
                            <section class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 sm:p-5" aria-label="Devis PDF disponible">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="font-extrabold text-emerald-900">Votre devis est disponible</p>
                                        <p class="mt-1 break-words text-sm text-emerald-800">{{ $latestSentDocument->original_name }} · envoyé le {{ $latestSentDocument->sent_at?->format('d/m/Y à H:i') }}</p>
                                    </div>
                                    <div class="flex shrink-0 flex-wrap gap-2">
                                        <a href="{{ route('exhibitor.quotes.document.preview', [$quote, $latestSentDocument->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-xl border border-emerald-300 bg-white px-4 py-2.5 text-sm font-bold text-emerald-900 transition hover:bg-emerald-100">Voir le devis PDF</a>
                                        <a href="{{ route('exhibitor.quotes.document', [$quote, $latestSentDocument->id]) }}" class="inline-flex items-center justify-center rounded-xl bg-[#0F2347] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900">Télécharger le devis PDF</a>
                                    </div>
                                </div>
                            </section>
                        @endif
                        @if ($state === 'issued')
                            <div class="mt-4 flex flex-col gap-4 rounded-xl border border-blue-100 bg-blue-50/70 p-4 sm:flex-row sm:items-start sm:justify-between">
                                <form method="POST" action="{{ route('exhibitor.quotes.accept', $quote) }}">@csrf<button class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">Accepter le devis</button></form>
                                <form method="POST" action="{{ route('exhibitor.quotes.correction', $quote) }}" class="w-full space-y-2">
                                    @csrf
                                    <label class="block text-sm font-semibold text-slate-700">Signaler un problème<textarea name="body" required maxlength="5000" rows="2" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" placeholder="Décrivez les corrections souhaitées"></textarea></label>
                                    <button class="rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-bold text-blue-800 transition hover:bg-blue-100">Envoyer au Département Finance</button>
                                </form>
                            </div>
                        @endif
                        @if ($invoice)
                            <section class="mt-5 rounded-2xl border border-indigo-100 bg-indigo-50/50 p-4 sm:p-5" aria-label="Suivi de la facture">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h4 class="font-extrabold text-[#0F2347]">Suivi de la facture</h4>
                                        @if ($invoice->invoice_number)<p class="mt-1 text-sm text-slate-700">Référence : <strong>{{ $invoice->invoice_number }}</strong></p>@endif
                                        @if ($invoice->amount_ttc !== null)<p class="mt-1 text-sm text-slate-700">Montant officiel : <strong>{{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }} TTC</strong></p>@else<p class="mt-1 text-sm text-slate-600">Montant à déterminer par le Département Finance. Aucun prix ou taxe ne sera estimé automatiquement.</p>@endif
                                        <p class="mt-1 text-xs text-slate-500">Paiement : {{ $order->payment?->status?->value === 'paid' ? 'confirmé' : ($invoice->status->value === 'issued' ? 'en attente' : 'non émis') }}</p>
                                    </div>
                                    @if ($latestSentInvoiceDocument)
                                        <div class="flex shrink-0 flex-wrap gap-2">
                                            <a href="{{ route('exhibitor.invoices.document.preview', [$invoice, $latestSentInvoiceDocument->id]) }}" target="_blank" rel="noopener" class="rounded-xl border border-indigo-200 bg-white px-4 py-2.5 text-sm font-bold text-indigo-900 hover:bg-indigo-100">Voir la facture PDF</a>
                                            <a href="{{ route('exhibitor.invoices.document', [$invoice, $latestSentInvoiceDocument->id]) }}" class="rounded-xl bg-[#0F2347] px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900">Télécharger la facture PDF</a>
                                        </div>
                                    @endif
                                </div>
                                @if ($invoice->events->isNotEmpty())
                                    <details class="mt-4 text-sm text-slate-600"><summary class="cursor-pointer font-semibold text-[#0F2347]">Historique de la facture</summary><ol class="mt-2 space-y-1">@foreach ($invoice->events as $event)<li>{{ $event->created_at?->format('d/m/Y H:i') }} · {{ ['invoice_requested' => 'Demande enregistrée', 'invoice_requested_from_quote' => 'Demande liée au devis accepté', 'invoice_approved' => 'Montants validés par Finance', 'invoice_refused' => 'Demande refusée', 'invoice_document_uploaded' => 'PDF déposé en brouillon', 'invoice_issued' => 'Facture émise et transmise', 'payment_confirmed' => 'Paiement confirmé'][$event->event] ?? $event->event }}</li>@endforeach</ol></details>
                                @endif
                            </section>
                        @elseif ($quote?->status?->value === 'accepted')
                            <form method="POST" action="{{ route('exhibitor.quotes.request.invoice', $quote) }}" class="mt-4">@csrf<button type="submit" class="rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 hover:bg-emerald-50">Demander une facture pour ce devis accepté</button></form>
                        @endif
                        @if ($quote?->messages?->isNotEmpty())
                            <details class="mt-4 rounded-xl bg-slate-50 p-4">
                                <summary class="cursor-pointer text-sm font-bold text-[#0F2347]">Conversation avec le Département Finance ({{ $quote->messages->count() }})</summary>
                                <div class="mt-3 space-y-3">
                                    @foreach ($quote->messages as $message)
                                        <div class="rounded-lg border border-slate-200 bg-white p-3">
                                            <p class="text-xs font-bold text-slate-500">{{ $message->sender->name }} <span class="text-slate-300">·</span> {{ $message->created_at->format('d/m/Y H:i') }}</p>
                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $message->body }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                        @if ($sentDocuments->isNotEmpty())
                            <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                                <h4 class="text-sm font-bold text-[#0F2347]">Versions du devis transmises</h4>
                                <ul class="mt-2 space-y-2">
                                    @foreach ($sentDocuments as $sentDocument)
                                        <li class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                            <span class="min-w-0">Version {{ $sentDocument->version }} · {{ $sentDocument->original_name }} · envoyée le {{ $sentDocument->sent_at->format('d/m/Y H:i') }} @if($quote->accepted_document_id === $sentDocument->id)<strong class="text-emerald-700">· version acceptée</strong>@endif</span>
                                            <span class="flex shrink-0 flex-wrap gap-3"><a class="font-bold text-blue-700 hover:text-blue-900" href="{{ route('exhibitor.quotes.document.preview', [$quote, $sentDocument->id]) }}" target="_blank" rel="noopener">Voir</a><a class="font-bold text-blue-700 hover:text-blue-900" href="{{ route('exhibitor.quotes.document', [$quote, $sentDocument->id]) }}">Télécharger</a></span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($quote?->events?->isNotEmpty())
                            <details class="mt-4 text-sm text-slate-500">
                                <summary class="cursor-pointer font-semibold text-slate-700">Historique du suivi</summary>
                                <ol class="mt-2 space-y-2 border-l-2 border-slate-200 pl-4">
                                    @foreach ($quote->events as $event)
                                        <li>{{ $event->created_at?->format('d/m/Y H:i') }} <span class="text-slate-300">·</span> {{ ['requested' => 'Demande envoyée', 'approved' => 'Demande approuvée', 'refused' => 'Demande refusée', 'document_uploaded' => 'Document préparé', 'issued' => 'Devis transmis', 'pricing_prepared' => 'Montants préparés'][$event->event] ?? $event->event }}</li>
                                    @endforeach
                                </ol>
                            </details>
                        @endif
                    </article>
                @empty
                    <p class="p-6 text-sm text-slate-600">Vous n’avez pas encore demandé de devis.</p>
                @endforelse
            </div>
            <div class="border-t border-slate-100 p-4">{{ $orders->links() }}</div>
        </section>
    </div>
</x-exhibitor.layout>
