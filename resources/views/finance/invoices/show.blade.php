<x-finance.layout :user="$user" title="Détail de la demande de facture">
    @php
        $statusLabels = ['requested' => 'À examiner', 'approved' => 'Prête à transmettre', 'issued' => 'Envoyée à l’Exposant', 'refused' => 'Refusée'];
        $draftDocuments = $invoice->documents->whereNull('sent_at');
        $sentDocuments = $invoice->documents->whereNotNull('sent_at');
        $referenceTotalCents = 0;
        $pricedLines = 0;
        foreach ($invoice->order->items as $referenceItem) {
            $referenceAmount = $referenceItem->source_snapshot['source_unit_amount'] ?? null;
            if (is_numeric($referenceAmount) && (float) $referenceAmount > 0) {
                $referenceTotalCents += (int) round((float) $referenceAmount * 100) * $referenceItem->quantity;
                $pricedLines++;
            }
        }
    @endphp

    <div class="space-y-6">
        <a href="{{ route('finance.invoices.index') }}" class="text-sm font-bold text-blue-700 hover:text-blue-900">← Retour aux factures</a>
        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-200">Demande de facture · {{ $invoice->order->order_number }}</p>
                    <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">{{ $invoice->order->exhibitor->company_name }}</h1>
                    <p class="mt-2 text-sm text-blue-100">Référence facture : {{ $invoice->invoice_number ?: 'à attribuer dans le logiciel externe' }}</p>
                </div>
                <span class="rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-bold">{{ $statusLabels[$invoice->status->value] ?? $invoice->status->value }}</span>
            </div>
        </header>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(300px,.8fr)]">
            <main class="min-w-0 space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div><h2 class="text-lg font-extrabold text-[#0F2347]">Informations de l’Exposant</h2><p class="mt-1 text-sm text-slate-500">Coordonnées actuelles et RC conservé au moment de la demande.</p></div>
                        <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-800">RC de la commande</span>
                    </div>
                    <dl class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Société</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->order->exhibitor->company_name ?: 'Non renseignée' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Numéro RC</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->order->exhibitor_rc_snapshot ?: 'Non renseigné à la demande' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Contact</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->order->exhibitor->contact_name ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">E-mail</dt><dd class="mt-1 break-all font-semibold text-slate-800">{{ $invoice->order->exhibitor->email ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Téléphone</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->order->exhibitor->phone ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Pays</dt><dd class="mt-1 font-semibold text-slate-800">{{ $countryName }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Commercial responsable</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->order->exhibitor->commercial?->name ?: 'Non attribué' }}</dd></div>
                    </dl>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                        <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-extrabold text-[#0F2347]">Prestations demandées</h2><p class="mt-1 text-sm text-slate-500">Type : facture · Devise : {{ $invoice->currency }} · Statut : {{ $statusLabels[$invoice->status->value] ?? $invoice->status->value }}</p></div><span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold text-slate-600">{{ $invoice->order->order_number }}</span></div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Produit / service</th><th class="px-5 py-3">Quantité</th><th class="px-5 py-3">Prix unitaire de référence</th><th class="px-5 py-3">Total de référence</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($invoice->order->items as $item)
                                    @php
                                        $source = $item->source_snapshot ?? [];
                                        $referenceUnit = $source['source_unit_amount'] ?? null;
                                        $referenceLine = is_numeric($referenceUnit) && (float) $referenceUnit > 0 ? (int) round((float) $referenceUnit * 100) * $item->quantity : null;
                                    @endphp
                                    <tr class="align-top"><td class="px-5 py-4"><p class="font-bold text-slate-800">{{ $item->description }}</p>@if($item->slot)<p class="mt-1 text-xs text-slate-500">{{ $item->slot->space?->name }} · {{ $item->slot->code }} · {{ $item->slot->date?->format('d/m/Y') }} · {{ substr($item->slot->start_time, 0, 5) }}–{{ substr($item->slot->end_time, 0, 5) }}</p>@elseif($item->equipmentRequestItem)<p class="mt-1 text-xs text-slate-500">Demande d’équipement #{{ $source['equipment_request_id'] ?? $item->equipmentRequestItem->equipment_request_id }}</p>@elseif($item->cateringOrderItem)<p class="mt-1 text-xs text-slate-500">Commande Catering {{ $source['catering_order_reference'] ?? '' }}</p>@if(!empty($source['options']))<p class="mt-2 text-xs text-slate-600">@foreach($source['options'] as $choice => $value)<span class="mr-2">{{ str($choice)->replace('_', ' ')->ucfirst() }} : {{ $value }}</span>@endforeach</p>@endif @elseif($item->visibilityOption)<p class="mt-1 text-xs font-semibold text-blue-700">Option de visibilité · tarif HT de référence</p>@endif</td><td class="whitespace-nowrap px-5 py-4">{{ $item->quantity }}</td><td class="whitespace-nowrap px-5 py-4">@if(is_numeric($referenceUnit) && (float) $referenceUnit > 0)<strong>{{ number_format((float) $referenceUnit, 2, ',', ' ') }} {{ $item->currency }}</strong><span class="mt-1 block text-xs text-slate-500">{{ filled($source['source_price_basis'] ?? null) ? strtoupper($source['source_price_basis']) : 'Base fiscale à confirmer' }}</span>@else<span class="font-semibold text-amber-800">Tarif à confirmer</span>@endif</td><td class="whitespace-nowrap px-5 py-4">@if($referenceLine !== null){{ number_format($referenceLine / 100, 2, ',', ' ') }} {{ $item->currency }}<span class="mt-1 block text-xs text-slate-500">référence uniquement</span>@else<span class="text-slate-500">Non disponible</span>@endif</td></tr>
                                @empty
                                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Aucune prestation détaillée.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-slate-50"><tr><th colspan="3" class="px-5 py-4 text-right text-sm font-bold text-slate-700">Total de référence disponible{{ $pricedLines < $invoice->order->items->count() ? ' (partiel)' : '' }}</th><td class="whitespace-nowrap px-5 py-4 font-extrabold text-[#0F2347]">{{ $pricedLines > 0 ? number_format($referenceTotalCents / 100, 2, ',', ' ').' '.$invoice->currency : 'Non disponible' }}</td></tr></tfoot>
                        </table>
                    </div>
                    <p class="border-t border-slate-100 px-5 py-3 text-xs leading-5 text-slate-500">Les prix affichés sont des références. Aucun montant MAD n’est interprété comme HT ou TTC sans validation Finance; ce récapitulatif n’est pas une facture officielle.</p>
                </section>

                <section class="rounded-2xl border border-blue-200 bg-blue-50/60 p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div><p class="text-xs font-bold uppercase tracking-wide text-blue-700">Document préparatoire</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Fiche de demande de facture</h2><p class="mt-1 text-sm text-slate-600">Téléchargez les informations vérifiées avant de préparer la facture dans votre logiciel externe.</p></div>
                        <a href="{{ route('finance.invoices.request-summary', $invoice) }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-700">Télécharger la demande (PDF)</a>
                    </div>
                </section>

                @if (in_array($invoice->status->value, ['requested', 'approved'], true))
                    <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6">
                        <div><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Étape principale · logiciel externe</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Importer la facture officielle</h2><p class="mt-1 text-sm leading-6 text-slate-600">Préparez la facture dans le logiciel externe, puis importez son PDF ici. Le fichier reste privé et n’est pas visible par l’Exposant avant l’envoi explicite.</p></div>
                        <form method="POST" enctype="multipart/form-data" action="{{ route('finance.invoices.upload', $invoice) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">@csrf<label class="min-w-0 flex-1 text-sm font-semibold text-slate-700">PDF officiel<input type="file" name="document" accept="application/pdf,.pdf" required class="mt-1.5 block w-full rounded-xl border border-slate-300 p-2 text-sm"></label><button class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">Importer le PDF</button></form>
                        @if ($draftDocuments->isNotEmpty())<ul class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200 px-4">@foreach($draftDocuments as $document)<li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"><span class="min-w-0 break-all font-semibold text-slate-700">{{ $document->original_name }} · version {{ $document->version }} · privé</span><span class="flex gap-4"><a class="font-bold text-blue-700" href="{{ route('finance.invoices.document.preview', [$invoice, $document->id]) }}" target="_blank" rel="noopener">Consulter</a><a class="font-bold text-blue-700" href="{{ route('finance.invoices.document', [$invoice, $document->id]) }}">Télécharger</a></span></li>@endforeach</ul>@endif

                        @if ($draftDocuments->isNotEmpty() && $invoice->status->value === 'requested')
                            <details class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <summary class="cursor-pointer font-bold text-[#0F2347]">Validation comptable secondaire · relever les montants du PDF officiel</summary>
                                <p class="mt-2 text-sm leading-6 text-slate-600">Saisissez les montants tels qu’ils apparaissent sur la facture externe et confirmez la base fiscale et le taux réellement appliqué. Le prix de référence n’est pas converti ni utilisé comme HT/TTC automatiquement.</p>
                                <form method="POST" action="{{ route('finance.invoices.approve', $invoice) }}" class="mt-4 grid gap-3 sm:grid-cols-2">@csrf
                                    <label class="text-sm font-semibold text-slate-700">Montant HT<input name="amount_ht" type="number" min="0.01" step="0.01" required value="{{ old('amount_ht', $invoice->amount_ht) }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
                                    <label class="text-sm font-semibold text-slate-700">Taux TVA confirmé (%)<input name="tax_rate" type="number" min="0" max="100" step="0.01" required value="{{ old('tax_rate', $invoice->tax_rate) }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
                                    <label class="text-sm font-semibold text-slate-700">Taxe / TVA officielle<input name="tax_amount" type="number" min="0" step="0.01" required value="{{ old('tax_amount', $invoice->tax_amount) }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
                                    <label class="text-sm font-semibold text-slate-700">Total TTC<input name="amount_ttc" type="number" min="0.01" step="0.01" required value="{{ old('amount_ttc', $invoice->amount_ttc) }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
                                    <label class="text-sm font-semibold text-slate-700">Devise<select name="currency" required class="mt-1 w-full rounded-lg border-slate-300"><option value="MAD" @selected($invoice->currency === 'MAD')>MAD</option><option value="EUR" @selected($invoice->currency === 'EUR')>EUR</option></select></label>
                                    <div class="flex items-end"><button class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700">Confirmer les montants de la facture</button></div>
                                </form>
                            </details>
                        @endif
                        @if ($draftDocuments->isNotEmpty() && $invoice->status->value === 'approved')
                            <form method="POST" action="{{ route('finance.invoices.send', $invoice) }}" class="mt-5 grid gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 sm:grid-cols-2">@csrf<label class="text-sm font-semibold text-slate-700">Numéro officiel de facture<input name="invoice_number" required maxlength="100" class="mt-1 w-full rounded-lg border-slate-300"></label><label class="text-sm font-semibold text-slate-700">Échéance · facultative<input type="date" name="due_at" class="mt-1 w-full rounded-lg border-slate-300"></label><button class="rounded-lg bg-emerald-700 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800 sm:col-span-2">Confirmer et envoyer à l’Exposant</button></form>
                        @endif
                        @if ($invoice->status->value === 'requested')<form method="POST" action="{{ route('finance.invoices.refuse', $invoice) }}" class="mt-4 flex flex-col gap-2 sm:flex-row">@csrf<input name="reason" maxlength="2000" placeholder="Motif facultatif si la demande est refusée" class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm"><button class="rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-bold text-rose-700 hover:bg-rose-50">Refuser la demande</button></form>@endif
                    </section>
                @endif

                @if ($sentDocuments->isNotEmpty())
                    <section class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5"><h2 class="font-extrabold text-emerald-950">Facture(s) officielle(s) envoyée(s)</h2><ul class="mt-3 divide-y divide-emerald-100">@foreach($sentDocuments as $document)<li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"><span class="break-all font-semibold text-emerald-950">{{ $document->original_name }} · v{{ $document->version }} · envoyée le {{ $document->sent_at?->format('d/m/Y à H:i') }}</span><span class="flex gap-4"><a class="font-bold text-emerald-800" href="{{ route('finance.invoices.document.preview', [$invoice, $document->id]) }}" target="_blank" rel="noopener">Consulter</a><a class="font-bold text-emerald-800" href="{{ route('finance.invoices.document', [$invoice, $document->id]) }}">Télécharger</a></span></li>@endforeach</ul></section>
                @endif
            </main>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-extrabold text-[#0F2347]">Références de la demande</h2><dl class="mt-4 space-y-3 text-sm"><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Référence commande</dt><dd class="mt-1 font-semibold">{{ $invoice->order->order_number }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Référence facture</dt><dd class="mt-1 font-semibold">{{ $invoice->invoice_number ?: 'Pas encore attribuée' }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Date de demande</dt><dd class="mt-1 font-semibold">{{ $invoice->created_at?->format('d/m/Y à H:i') ?: 'Non disponible' }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Type</dt><dd class="mt-1 font-semibold">Facture</dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Statut</dt><dd class="mt-1 font-semibold">{{ $statusLabels[$invoice->status->value] ?? $invoice->status->value }}</dd></div></dl></section>
                @if ($invoice->status->value === 'approved')<section class="rounded-2xl border border-blue-100 bg-blue-50 p-5"><h2 class="font-extrabold text-[#0F2347]">Validation comptable confirmée</h2><dl class="mt-3 space-y-2 text-sm text-slate-700"><div class="flex justify-between gap-3"><dt>HT</dt><dd class="font-bold">{{ number_format((float)$invoice->amount_ht, 2, ',', ' ') }} {{ $invoice->currency }}</dd></div><div class="flex justify-between gap-3"><dt>TVA · {{ number_format((float)$invoice->tax_rate, 2, ',', ' ') }} %</dt><dd class="font-bold">{{ number_format((float)$invoice->tax_amount, 2, ',', ' ') }} {{ $invoice->currency }}</dd></div><div class="flex justify-between gap-3 border-t border-blue-200 pt-2"><dt>TTC</dt><dd class="font-extrabold">{{ number_format((float)$invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }}</dd></div></dl></section>@endif
                @if ($invoice->status->value === 'issued' && $invoice->order->payment?->status?->value !== 'paid')
                    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5"><h2 class="font-extrabold text-amber-950">Paiement à confirmer</h2><p class="mt-1 text-sm text-amber-900">L’envoi de la facture ne confirme pas le paiement. Confirmez uniquement un virement effectivement reçu.</p><form method="POST" action="{{ route('finance.invoices.payment.confirm', $invoice) }}" class="mt-4 space-y-3">@csrf<label class="block text-sm font-semibold text-amber-950">Référence de virement · facultative<input name="provider_reference" maxlength="191" class="mt-1 w-full rounded-lg border-amber-300 bg-white"></label><label class="flex items-start gap-2 text-sm font-semibold text-amber-950"><input type="checkbox" name="confirmation" value="1" required class="mt-1 rounded border-amber-400">Je confirme avoir vérifié la réception du virement sur le relevé bancaire.</label><button class="w-full rounded-lg bg-amber-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-amber-800">Confirmer le paiement reçu</button></form></section>
                @elseif ($invoice->order->payment?->status?->value === 'paid')
                    <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5"><h2 class="font-extrabold text-emerald-900">Paiement confirmé</h2><p class="mt-1 text-sm text-emerald-800">{{ number_format((float) $invoice->order->payment->amount, 2, ',', ' ') }} {{ $invoice->order->payment->currency }} · {{ $invoice->order->payment->confirmed_at?->format('d/m/Y H:i') }}</p><p class="mt-1 text-xs text-emerald-800">Par {{ $invoice->order->payment->confirmer?->name ?: 'Finance' }}</p></section>
                @endif
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-extrabold text-[#0F2347]">Historique fiable</h2><ol class="mt-4 space-y-3 border-l-2 border-blue-100 pl-4 text-sm text-slate-600">@forelse($invoice->events as $event)<li><p class="font-semibold text-slate-800">{{ ['invoice_requested' => 'Demande reçue', 'invoice_requested_from_quote' => 'Demande depuis devis accepté', 'invoice_approved' => 'Informations comptables confirmées', 'invoice_refused' => 'Demande refusée', 'invoice_document_uploaded' => 'Facture PDF déposée', 'invoice_issued' => 'Facture transmise', 'payment_confirmed' => 'Paiement confirmé'][$event->event] ?? $event->event }}</p><p class="text-xs">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->actor?->name ?: 'Système' }}</p>@if($event->reason)<p class="mt-1">{{ $event->reason }}</p>@endif</li>@empty<li>Aucun événement enregistré.</li>@endforelse</ol></section>
            </aside>
        </div>
    </div>
</x-finance.layout>
