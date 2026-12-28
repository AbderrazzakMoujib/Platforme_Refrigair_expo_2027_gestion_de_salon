<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    @php
        $quote = $order->quote;
        $invoice = $order->invoice;
        $quoteStatus = $quote?->status?->value;
        $invoiceStatus = $invoice?->status?->value;
        $quoteLabels = ['requested' => 'En attente d’examen', 'approved' => 'Prise en charge par Finance', 'issued' => 'Devis envoyé', 'accepted' => 'Devis accepté', 'revision_requested' => 'Correction demandée', 'refused' => 'Demande refusée'];
        $invoiceLabels = ['requested' => 'En attente d’examen', 'approved' => 'Prise en charge par Finance', 'issued' => 'Facture envoyée', 'refused' => 'Demande refusée'];
        $quoteSentDocuments = $quote?->documents?->whereNotNull('sent_at') ?? collect();
        $invoiceSentDocuments = $invoice?->documents?->whereNotNull('sent_at') ?? collect();
        $paymentDeclaration = $invoice?->latestPaymentDeclaration;
    @endphp

    <div class="min-w-0 space-y-5">
        <a href="{{ route('exhibitor.quotes.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"><x-admin.icon name="arrow-left" class="size-4"/>Retour à Devis &amp; Factures</a>
        @if(session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif

        <header class="rounded-3xl bg-[#0F2347] p-6 text-white shadow-sm sm:p-8">
            <div class="flex items-start gap-4"><span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/10 text-blue-100"><x-admin.icon name="file-pdf"/></span><div><p class="text-xs font-bold uppercase tracking-[.16em] text-blue-200">Détail de la demande</p><h1 class="mt-1 text-2xl font-black sm:text-3xl">{{ $order->order_number }}</h1><p class="mt-2 text-sm text-blue-100">Créée le {{ $order->created_at?->format('d/m/Y à H:i') }} · {{ $order->request_type === 'invoice' || $invoice ? 'Demande de facture' : 'Demande de devis' }}</p></div><span class="ml-auto w-fit rounded-full bg-white/10 px-3 py-1.5 text-sm font-bold">{{ $order->currency }}</span></div>
        </header>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,.8fr)]">
            <main class="min-w-0 space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="order-lines-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="order-lines-heading" class="flex items-center gap-2 text-lg font-extrabold text-[#0F2347]"><x-admin.icon name="box" class="size-5 text-blue-700"/>Prestations demandées</h2><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800">{{ $order->request_type === 'invoice' || $invoice ? 'Facture' : 'Devis' }}</span></div>
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach($order->items as $item)
                            @php($referenceAmount = $item->source_snapshot['source_unit_amount'] ?? null)
                            <article class="flex gap-3 py-4 first:pt-0 last:pb-0"><div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">@if($item->product_image_url)<img src="{{ $item->product_image_url }}" alt="{{ $item->description }}" class="size-full object-contain p-1" loading="lazy">@elseif($item->visibilityOption)<x-admin.icon name="camera" class="size-6 text-blue-600" />@else<span role="img" aria-label="Image non disponible pour {{ $item->description }}" class="text-2xl text-slate-300">□</span>@endif</div><div class="min-w-0 flex-1"><h3 class="font-bold text-slate-800">{{ $item->description }}</h3><p class="mt-1 text-sm text-slate-600">Quantité : {{ $item->quantity }}</p>@if(is_numeric($referenceAmount) && (float)$referenceAmount > 0)<p class="mt-1 text-sm text-slate-600">Prix unitaire de référence : {{ number_format((float)$referenceAmount, 2, ',', ' ') }} {{ $item->currency }}</p><p class="text-xs text-slate-500">Total de référence : {{ number_format((float)$referenceAmount * $item->quantity, 2, ',', ' ') }} {{ $item->currency }} · base fiscale à confirmer si non précisée</p>@else<p class="mt-1 text-sm font-semibold text-amber-800">Tarif à confirmer</p>@endif</div></article>
                        @endforeach
                    </div>
                    @if($order->exhibitor_rc_snapshot)<div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm"><span class="font-semibold text-slate-500">RC enregistré au moment de la demande</span><p class="mt-1 font-bold text-[#0F2347]">{{ $order->exhibitor_rc_snapshot }}</p></div>@endif
                </section>

                @if($quote)
                    <section class="rounded-2xl border border-violet-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="quote-status-heading">
                        <h2 id="quote-status-heading" class="text-lg font-extrabold text-[#0F2347]">Suivi du devis</h2>
                        <p class="mt-2"><span class="rounded-full bg-violet-50 px-3 py-1 text-sm font-bold text-violet-800">{{ $quoteLabels[$quoteStatus] ?? $quoteStatus }}</span></p>
                        @if($quote->decision_reason)<p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><strong>Commentaire Finance :</strong> {{ $quote->decision_reason }}</p>@endif
                        @if($quote->amount_ttc !== null)<p class="mt-3 text-sm text-slate-700">Montant confirmé : <strong>{{ number_format((float)$quote->amount_ttc, 2, ',', ' ') }} {{ $quote->currency }} TTC</strong></p>@elseif($quote->amount_ht !== null)<p class="mt-3 text-sm text-slate-700">Montant HT communiqué par Finance : <strong>{{ number_format((float)$quote->amount_ht, 2, ',', ' ') }} {{ $quote->currency }}</strong></p>@endif
                        @if($quoteSentDocuments->isNotEmpty())
                            <div class="mt-4 space-y-2">@foreach($quoteSentDocuments as $document)<div class="flex flex-col gap-2 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><p class="font-bold text-emerald-950">Devis PDF · version {{ $document->version }}</p><p class="truncate text-xs text-slate-600">{{ $document->original_name }} · envoyé le {{ $document->sent_at?->format('d/m/Y à H:i') }}</p></div><div class="flex shrink-0 gap-2"><a href="{{ route('exhibitor.quotes.document.preview', [$quote, $document->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-2 text-sm font-bold text-emerald-900"><x-admin.icon name="eye" class="size-4"/>Visualiser PDF</a><a href="{{ route('exhibitor.quotes.document', [$quote, $document->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#0F2347] px-3 py-2 text-sm font-bold text-white"><x-admin.icon name="download" class="size-4"/>Télécharger</a></div></div>@endforeach</div>
                        @endif
                        @if($quoteStatus === 'issued')
                            <div class="mt-4 grid gap-4 rounded-xl bg-blue-50/70 p-4 md:grid-cols-2"><form method="POST" action="{{ route('exhibitor.quotes.accept', $quote) }}">@csrf<button class="min-h-10 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Accepter le devis</button></form><form method="POST" action="{{ route('exhibitor.quotes.correction', $quote) }}" class="space-y-2">@csrf<label class="block text-sm font-semibold text-slate-700">Signaler un problème<textarea name="body" required maxlength="5000" rows="3" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" placeholder="Décrivez les corrections souhaitées"></textarea></label><button class="rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-bold text-blue-800 hover:bg-blue-100">Envoyer au Département Finance</button></form></div>
                        @elseif($quoteStatus === 'accepted' && !$invoice)
                            <form method="POST" action="{{ route('exhibitor.quotes.request.invoice', $quote) }}" class="mt-4">@csrf<button class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Demander une facture</button></form>
                        @endif
                        @if($quote->messages->isNotEmpty())<details class="mt-5 rounded-xl border border-slate-200 p-4"><summary id="finance-conversation-heading" class="cursor-pointer font-bold text-[#0F2347]">Conversation avec le Département Finance ({{ $quote->messages->count() }})</summary><div class="mt-3 space-y-3">@foreach($quote->messages as $message)<article class="rounded-xl border border-slate-200 bg-slate-50 p-3"><p class="text-xs font-bold text-slate-500">{{ $message->sender?->name ?? 'Département Finance' }} · {{ $message->created_at?->format('d/m/Y à H:i') }}</p><p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $message->body }}</p></article>@endforeach</div></details>@endif
                    </section>
                @endif

                @if($invoice)
                    <section class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="invoice-status-heading">
                        <h2 id="invoice-status-heading" class="text-lg font-extrabold text-[#0F2347]">Suivi de la facture</h2>
                        <p class="mt-2"><span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-bold text-indigo-800">{{ $invoiceLabels[$invoiceStatus] ?? $invoiceStatus }}</span></p>
                        @if($invoice->invoice_number)
                            <p class="mt-3 text-sm text-slate-700">Référence facture : <strong>{{ $invoice->invoice_number }}</strong></p>
                        @endif
                        @if($invoice->amount_ttc !== null)
                            <p class="mt-2 text-sm text-slate-700">Montant officiel : <strong>{{ number_format((float)$invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }} TTC</strong></p>
                        @else
                            <p class="mt-2 text-sm text-slate-600">Le montant définitif sera communiqué par Finance après vérification.</p>
                        @endif
                        <p class="mt-2 text-sm text-slate-600">Paiement : <strong>{{ $order->payment?->status?->value === 'paid' ? 'Payé' : ($invoiceStatus === 'issued' ? 'À payer' : 'En attente de facture') }}</strong></p>
                        @if($invoiceSentDocuments->isNotEmpty())<div class="mt-4 space-y-2">@foreach($invoiceSentDocuments as $document)<div class="flex flex-col gap-2 rounded-xl border border-indigo-100 bg-indigo-50/50 p-3 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><p class="font-bold text-indigo-950">Facture PDF · version {{ $document->version }}</p><p class="truncate text-xs text-slate-600">{{ $document->original_name }} · envoyée le {{ $document->sent_at?->format('d/m/Y à H:i') }}</p></div><div class="flex shrink-0 gap-2"><a href="{{ route('exhibitor.invoices.document.preview', [$invoice, $document->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm font-bold text-indigo-900"><x-admin.icon name="eye" class="size-4"/>Visualiser PDF</a><a href="{{ route('exhibitor.invoices.document', [$invoice, $document->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#0F2347] px-3 py-2 text-sm font-bold text-white"><x-admin.icon name="download" class="size-4"/>Télécharger</a></div></div>@endforeach</div>@endif
                        @if ($invoiceStatus === 'issued' && $order->payment?->status?->value !== 'paid')
                            <section class="mt-5 rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-50 to-white p-4 sm:p-5" aria-labelledby="transfer-declaration-heading">
                                <div class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#0F2347] text-white"><x-admin.icon name="badge" class="size-5" /></span><div class="min-w-0"><h3 id="transfer-declaration-heading" class="font-extrabold text-[#0F2347]">Déclaration de virement</h3><p class="mt-1 text-sm leading-6 text-slate-600">Si vous avez effectué le virement bancaire correspondant à cette facture, signalez-le au Département Finance afin qu’il puisse vérifier sa réception.</p></div></div>
                                @if ($paymentDeclaration?->status?->value === 'pending')
                                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                                        <p class="font-extrabold text-amber-950">Virement déclaré — En attente de vérification</p>
                                        <p class="mt-1 text-sm text-amber-900">Déclaré le {{ $paymentDeclaration->created_at?->format('d/m/Y à H:i') }} · Date du virement : {{ $paymentDeclaration->transfer_date?->format('d/m/Y') }}</p>
                                        @if ($paymentDeclaration->bank_reference)
                                            <p class="mt-1 text-sm text-amber-900">Référence : <span class="font-semibold">{{ $paymentDeclaration->bank_reference }}</span></p>
                                        @endif
                                        @if ($paymentDeclaration->proof_path)
                                            <a class="mt-2 inline-block text-sm font-bold text-amber-900 underline" href="{{ route('exhibitor.payment-declarations.proof', $paymentDeclaration) }}">Consulter mon justificatif privé</a>
                                        @endif
                                    </div>
                                @elseif ($paymentDeclaration?->status?->value === 'confirmed')
                                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                        <p class="font-extrabold text-emerald-950">Paiement confirmé par Finance</p>
                                        <p class="mt-1 text-sm text-emerald-800">{{ $paymentDeclaration->reviewed_at?->format('d/m/Y à H:i') }}</p>
                                    </div>
                                @else
                                    @if ($paymentDeclaration?->status?->value === 'not_found')
                                        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4">
                                            <p class="font-extrabold text-rose-950">Finance n’a pas retrouvé ce virement</p>
                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-rose-900">{{ $paymentDeclaration->finance_comment }}</p>
                                            <p class="mt-2 text-xs text-rose-800">Vous pouvez transmettre une nouvelle déclaration avec les informations corrigées. L’historique précédent est conservé.</p>
                                        </div>
                                    @endif
                                    <details class="mt-4 rounded-xl border border-blue-100 bg-white p-4">
                                        <summary class="cursor-pointer list-none rounded-lg bg-[#2563EB] px-4 py-3 text-center text-sm font-extrabold text-white">J’ai effectué le virement</summary>
                                        <div class="mt-4"><dl class="grid gap-3 rounded-xl bg-slate-50 p-3 text-sm sm:grid-cols-2"><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Facture</dt><dd class="mt-1 font-bold text-slate-800">{{ $invoice->invoice_number }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Entreprise</dt><dd class="mt-1 font-bold text-slate-800">{{ $exhibitor->company_name }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Montant TTC officiel</dt><dd class="mt-1 font-extrabold text-[#0F2347]">{{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Paiement actuel</dt><dd class="mt-1 font-bold text-amber-800">À payer</dd></div></dl>
                                            <form method="POST" enctype="multipart/form-data" action="{{ route('exhibitor.payment-declarations.store', $invoice) }}" class="mt-4 space-y-3">@csrf
                                                <label class="block text-sm font-semibold text-slate-700">Date du virement <input type="date" name="transfer_date" required max="{{ now()->toDateString() }}" value="{{ old('transfer_date', now()->toDateString()) }}" class="mt-1 w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-500">@error('transfer_date')<span class="mt-1 block text-xs font-semibold text-rose-700">{{ $message }}</span>@enderror</label>
                                                <label class="block text-sm font-semibold text-slate-700">Référence du virement · facultative <input type="text" name="bank_reference" maxlength="191" value="{{ old('bank_reference') }}" class="mt-1 w-full rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-500"></label>
                                                <label class="block text-sm font-semibold text-slate-700">Justificatif · facultatif (PDF, JPG ou PNG, 10 Mo maximum) <input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white p-2 text-sm">@error('proof')<span class="mt-1 block text-xs font-semibold text-rose-700">{{ $message }}</span>@enderror</label>
                                                <label class="flex items-start gap-2 rounded-xl bg-blue-50 p-3 text-sm font-semibold text-[#0F2347]"><input type="checkbox" name="confirmation" value="1" required @checked(old('confirmation')) class="mt-1 rounded border-blue-300 text-blue-600 focus:ring-blue-500">Je confirme avoir effectué un virement correspondant à cette facture.</label>@error('confirmation')<span class="block text-xs font-semibold text-rose-700">{{ $message }}</span>@enderror
                                                <button class="w-full rounded-xl bg-[#0F2347] px-4 py-3 text-sm font-extrabold text-white hover:bg-[#173566]">Envoyer ma déclaration</button>
                                            </form>
                                        </div>
                                    </details>
                                @endif
                            </section>
                        @endif
                    </section>
                @endif
            </main>

            <aside class="min-w-0 space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="company-summary-heading"><h2 id="company-summary-heading" class="font-extrabold text-[#0F2347]">Entreprise</h2><dl class="mt-3 space-y-3 text-sm"><div><dt class="text-slate-500">Société</dt><dd class="font-semibold text-slate-800">{{ $exhibitor->company_name ?: '—' }}</dd></div><div><dt class="text-slate-500">Contact</dt><dd class="font-semibold text-slate-800">{{ $exhibitor->contact_name ?: '—' }}</dd></div><div><dt class="text-slate-500">E-mail</dt><dd class="break-all font-semibold text-slate-800">{{ $exhibitor->email ?: '—' }}</dd></div><div><dt class="text-slate-500">Téléphone</dt><dd class="font-semibold text-slate-800">{{ $exhibitor->phone ?: '—' }}</dd></div><div><dt class="text-slate-500">Pays</dt><dd class="font-semibold text-slate-800">{{ $exhibitor->country_code ?: '—' }}</dd></div><div><dt class="text-slate-500">RC capturé</dt><dd class="font-semibold text-slate-800">{{ $order->exhibitor_rc_snapshot ?: '—' }}</dd></div></dl></section>

                @if($invoice?->events?->isNotEmpty())<details class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><summary class="cursor-pointer font-extrabold text-[#0F2347]">Historique de la facture</summary><ol class="mt-3 space-y-3 border-l-2 border-slate-200 pl-4 text-sm">@foreach($invoice->events as $event)<li><p class="font-semibold text-slate-700">{{ ['invoice_requested' => 'Demande enregistrée', 'invoice_requested_from_quote' => 'Demande liée au devis accepté', 'invoice_approved' => 'Prise en charge par Finance', 'invoice_refused' => 'Demande refusée', 'invoice_document_uploaded' => 'Document préparé', 'invoice_issued' => 'Facture envoyée', 'payment_confirmed' => 'Paiement confirmé'][$event->event] ?? $event->event }}</p><p class="text-xs text-slate-500">{{ $event->created_at?->format('d/m/Y à H:i') }} @if($event->actor)· {{ $event->actor->name }}@endif</p></li>@endforeach</ol></details>@endif
                @if($quote?->events?->isNotEmpty())<details class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><summary class="cursor-pointer font-extrabold text-[#0F2347]">Historique du devis</summary><ol class="mt-3 space-y-3 border-l-2 border-slate-200 pl-4 text-sm">@foreach($quote->events as $event)<li><p class="font-semibold text-slate-700">{{ ['requested' => 'Demande envoyée', 'approved' => 'Demande approuvée', 'refused' => 'Demande refusée', 'document_uploaded' => 'Document préparé', 'issued' => 'Devis transmis', 'pricing_prepared' => 'Montants préparés'][$event->event] ?? $event->event }}</p><p class="text-xs text-slate-500">{{ $event->created_at?->format('d/m/Y à H:i') }} @if($event->actor)· {{ $event->actor->name }}@endif</p></li>@endforeach</ol></details>@endif
            </aside>
        </div>
    </div>
</x-exhibitor.layout>
