<x-commercial.layout :commercial="$commercial" :commercial-initials="$commercialInitials">
    @php
        $quoteLabels = [
            'requested' => 'En attente', 'approved' => 'En préparation', 'issued' => 'Envoyé',
            'accepted' => 'Accepté', 'revision_requested' => 'Correction demandée', 'refused' => 'Refusé',
        ];
        $invoiceLabels = ['requested' => 'À examiner', 'approved' => 'Montants validés', 'issued' => 'Émise', 'refused' => 'Refusée'];
        $documentAmount = $order->invoice?->amount_ttc ?? $order->quote?->amount_ttc;
        $currency = $order->invoice?->currency ?? $order->quote?->currency ?? $order->currency;
        $paid = $order->payment?->status?->value === 'paid' ? (float) $order->payment->amount : 0;
        $balance = $documentAmount === null ? null : max(0, (float) $documentAmount - $paid);
        $paymentLabel = match ($order->payment?->status?->value) {
            'paid' => 'Payé', 'failed' => 'Échec', 'refunded' => 'Remboursé',
            default => $order->invoice?->status?->value === 'issued' ? 'À payer' : 'Non émis',
        };
    @endphp

    <div class="min-w-0 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('commercial.finance.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <x-admin.icon name="arrow-left" class="size-4" /> Retour au suivi financier
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-800">
                <x-admin.icon name="lock" class="size-4" /> Consultation en lecture seule
            </span>
        </div>

        <header class="rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#143765] to-[#2563EB] p-6 text-white shadow-lg sm:p-8">
            <p class="text-xs font-extrabold uppercase tracking-[.18em] text-blue-200">Suivi financier · {{ $order->order_number }}</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $order->exhibitor->company_name }}</h1>
            <p class="mt-2 text-sm text-blue-100">Demande du {{ $order->created_at?->locale('fr')->isoFormat('D MMMM YYYY [à] HH:mm') }}</p>
        </header>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,.8fr)]">
            <div class="min-w-0 space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="building" class="size-5" /></span>
                        <div><h2 class="font-extrabold text-[#0F2347]">Informations de l’Exposant</h2><p class="mt-0.5 text-xs text-slate-500">Entreprise du portefeuille Commercial</p></div>
                    </div>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold text-slate-500">Entreprise</dt><dd class="mt-1 font-bold text-slate-800">{{ $order->exhibitor->company_name }}</dd></div>
                        <div><dt class="text-xs font-semibold text-slate-500">Contact</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order->exhibitor->contact_name ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-semibold text-slate-500">E-mail</dt><dd class="mt-1 break-all font-semibold text-slate-800">{{ $order->exhibitor->email ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-semibold text-slate-500">Téléphone</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order->exhibitor->phone ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-semibold text-slate-500">Pays</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order->exhibitor->country_code ?: 'Non renseigné' }}</dd></div>
                        <div><dt class="text-xs font-semibold text-slate-500">Numéro RC enregistré à la demande</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order->exhibitor_rc_snapshot ?: 'Non renseigné lors de la demande' }}</dd></div>
                    </dl>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                        <span class="grid size-10 place-items-center rounded-xl bg-indigo-50 text-indigo-700"><x-admin.icon name="layers" class="size-5" /></span>
                        <div><h2 class="font-extrabold text-[#0F2347]">Prestations demandées</h2><p class="mt-0.5 text-xs text-slate-500">Référence {{ $order->order_number }}</p></div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($order->items as $item)
                            <div class="flex items-start gap-4 p-5 sm:px-6">
                                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400">
                                    @if ($item->product_image_url)
                                        <img src="{{ $item->product_image_url }}" alt="Image de {{ $item->description }}" class="h-full w-full object-contain p-1" loading="lazy">
                                    @elseif ($item->slot)
                                        <x-admin.icon name="calendar" class="size-6" />
                                    @elseif ($item->visibilityOption)
                                        <x-admin.icon name="camera" class="size-6" />
                                    @else
                                        <x-admin.icon name="box" class="size-6" />
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-bold text-slate-800">{{ $item->description }}</h3>
                                    @if ($item->slot?->space)<p class="mt-1 text-xs text-slate-500">{{ $item->slot->space->name }} · {{ $item->slot->code }}</p>@endif
                                    <p class="mt-1 text-sm text-slate-600">Quantité : <span class="font-bold">{{ $item->quantity }}</span></p>
                                    @if ($item->unit_price_ht !== null)<p class="mt-1 text-xs text-slate-500">Prix unitaire enregistré : {{ number_format((float) $item->unit_price_ht, 2, ',', ' ') }} {{ $item->currency }}</p>@endif
                                    @php($referenceAmount = $item->source_snapshot['source_unit_amount'] ?? null)
                                    @if ($item->visibilityOption && is_numeric($referenceAmount))<p class="mt-1 text-xs font-semibold text-blue-700">Tarif HT de référence : {{ number_format((float) $referenceAmount, 2, ',', ' ') }} {{ $item->currency }} · montant non confirmé</p>@endif
                                </div>
                            </div>
                        @empty
                            <p class="p-6 text-sm text-slate-500">Aucune ligne de prestation enregistrée.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <span class="grid size-10 place-items-center rounded-xl bg-violet-50 text-violet-700"><x-admin.icon name="file-pdf" class="size-5" /></span>
                        <h2 class="font-extrabold text-[#0F2347]">État financier</h2>
                    </div>
                    <dl class="mt-4 space-y-4 text-sm">
                        <div class="flex items-start justify-between gap-3"><dt class="text-slate-500">Type de demande</dt><dd class="font-bold text-slate-800">{{ $order->invoice ? 'Facture' : 'Devis' }}</dd></div>
                        @if ($order->quote)<div class="flex items-start justify-between gap-3"><dt class="text-slate-500">Devis</dt><dd class="text-right font-bold text-slate-800">{{ $quoteLabels[$order->quote->status->value] ?? $order->quote->status->value }}</dd></div>@endif
                        @if ($order->invoice)<div class="flex items-start justify-between gap-3"><dt class="text-slate-500">Facture</dt><dd class="text-right font-bold text-slate-800">{{ $invoiceLabels[$order->invoice->status->value] ?? $order->invoice->status->value }}</dd></div>@if ($order->invoice->invoice_number)<div class="flex items-start justify-between gap-3"><dt class="text-slate-500">N° officiel</dt><dd class="text-right font-bold text-slate-800">{{ $order->invoice->invoice_number }}</dd></div>@endif<div class="flex items-start justify-between gap-3"><dt class="text-slate-500">Paiement</dt><dd @class(['text-right font-bold', $order->payment?->status?->value === 'paid' ? 'text-emerald-700' : ($order->payment?->status?->value === 'failed' ? 'text-rose-700' : 'text-amber-700')])>{{ $paymentLabel }}</dd></div>@endif
                        <div class="border-t border-slate-100 pt-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Montant officiel</dt>
                            @if ($documentAmount !== null)<dd class="mt-1 text-xl font-extrabold text-[#0F2347]">{{ number_format((float) $documentAmount, 2, ',', ' ') }} {{ $currency }} TTC</dd>@else<dd class="mt-1 font-semibold text-slate-500">À déterminer</dd>@endif
                            @if ($balance !== null && $order->invoice?->status?->value === 'issued')<p class="mt-2 text-sm font-bold {{ $balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Reste à payer : {{ number_format($balance, 2, ',', ' ') }} {{ $currency }}</p>@endif
                            @if ($order->invoice?->latestPaymentDeclaration?->status?->value === 'pending')<p class="mt-2 rounded-lg bg-amber-50 p-2 text-xs font-bold text-amber-800">Virement déclaré — en vérification Finance</p>@elseif($order->invoice?->latestPaymentDeclaration?->status?->value === 'not_found')<p class="mt-2 rounded-lg bg-rose-50 p-2 text-xs font-bold text-rose-800">Virement déclaré — informations à compléter</p>@endif
                        </div>
                    </dl>
                    <p class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-5 text-slate-600">Cette page est en lecture seule. Les documents PDF financiers restent privés et ne sont pas accessibles au Commercial.</p>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <span class="grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><x-admin.icon name="calendar" class="size-5" /></span>
                        <h2 class="font-extrabold text-[#0F2347]">Historique de suivi</h2>
                    </div>
                    <ol class="mt-4 space-y-4">
                        @forelse ($timeline as $event)
                            <li class="relative flex gap-3">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-blue-500 ring-4 ring-blue-50"></span>
                                <div class="min-w-0"><p class="text-sm font-semibold text-slate-800">{{ $event['label'] }}</p><p class="mt-1 text-xs text-slate-500">{{ $event['date']?->locale('fr')->isoFormat('D MMM YYYY [à] HH:mm') ?? 'Date non renseignée' }}@if ($event['actor']) · {{ $event['actor'] }}@endif</p></div>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Aucune activité de suivi enregistrée.</li>
                        @endforelse
                    </ol>
                </section>
            </aside>
        </div>
    </div>
</x-commercial.layout>
