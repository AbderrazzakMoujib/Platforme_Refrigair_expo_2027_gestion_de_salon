<x-commercial.layout :commercial="$commercial" :commercial-initials="$commercialInitials">
    <div class="min-w-0 space-y-6">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-200">Portefeuille exposants</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Suivi financier</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">Consultez l’avancement des demandes de devis, factures et paiements de vos exposants. Les opérations financières restent réservées au Département Finance.</p>
        </header>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Filtres financiers">
            @foreach ($statusLabels as $key => $label)
                <a href="{{ route('commercial.finance.index', ['status' => $key]) }}" @class(['rounded-xl border bg-white p-4 shadow-sm transition hover:border-blue-300', 'border-blue-400 ring-2 ring-blue-100' => ($filters['status'] ?? 'all') === $key, 'border-slate-200' => ($filters['status'] ?? 'all') !== $key])>
                    <span class="block text-xs font-bold text-slate-500">{{ $label }}</span>
                    <span class="mt-1 block text-2xl font-extrabold text-[#0F2347]">{{ number_format($counts[$key] ?? 0, 0, ',', ' ') }}</span>
                </a>
            @endforeach
        </section>

        <form method="GET" action="{{ route('commercial.finance.index') }}" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row">
            <label class="sr-only" for="finance-search">Rechercher une entreprise ou une référence</label>
            <input id="finance-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise, référence de demande ou facture" class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            @if (filled($filters['status'] ?? null))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <button class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700">Rechercher</button>
            <a href="{{ route('commercial.finance.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-bold text-slate-600 hover:bg-slate-50">Réinitialiser</a>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-extrabold text-[#0F2347]">Demandes et règlements</h2>
                <p class="mt-1 text-xs text-slate-500">Consultation limitée aux exposants actuellement attribués à votre portefeuille.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Entreprise / référence</th><th class="px-5 py-3">Prestation</th><th class="px-5 py-3">Type et statuts</th><th class="px-5 py-3">Montants</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $order)
                            @php
                                $quote = $order->quote;
                                $invoice = $order->invoice;
                                $payment = $order->payment;
                                $documentAmount = $invoice?->amount_ttc ?? $quote?->amount_ttc;
                                $currency = $invoice?->currency ?? $quote?->currency ?? $order->currency;
                                $paidAmount = $payment?->status?->value === 'paid' ? (float) $payment->amount : 0;
                                $balance = $documentAmount === null ? null : max(0, (float) $documentAmount - $paidAmount);
                            @endphp
                            <tr class="align-top hover:bg-slate-50/70">
                                <td class="px-5 py-4"><p class="font-bold text-[#0F2347]">{{ $order->exhibitor->company_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $order->order_number }} · {{ $order->created_at?->format('d/m/Y') }}</p></td>
                                <td class="px-5 py-4"><ul class="space-y-1 text-slate-700">@foreach ($order->items as $item)<li>{{ $item->quantity }} × {{ $item->description }}</li>@endforeach</ul></td>
                                <td class="px-5 py-4"><div class="space-y-1.5">
                                    @if ($quote)<p><span class="font-semibold">Devis :</span> {{ ['requested' => 'en attente', 'approved' => 'en préparation', 'issued' => 'envoyé', 'accepted' => 'accepté', 'revision_requested' => 'correction demandée', 'refused' => 'refusé'][$quote->status->value] ?? $quote->status->value }}</p>@endif
                                    @if ($invoice)<p><span class="font-semibold">Facture :</span> {{ ['requested' => 'à examiner', 'approved' => 'montants validés', 'issued' => 'émise'][ $invoice->status->value] ?? $invoice->status->value }}</p>@if ($invoice->invoice_number)<p class="text-xs text-slate-500">Référence : {{ $invoice->invoice_number }}</p>@endif<p><span class="font-semibold">Paiement :</span> {{ $payment?->status?->value === 'paid' ? 'payé' : ($invoice->status->value === 'issued' ? 'à payer' : 'non émis') }}</p>@endif
                                </div></td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                    @if ($documentAmount !== null)<p class="font-bold">{{ number_format((float) $documentAmount, 2, ',', ' ') }} {{ $currency }} TTC</p>@elseif($order->subtotal_ht !== null)<p>{{ number_format((float) $order->subtotal_ht, 2, ',', ' ') }} {{ $currency }} HT</p>@else<p class="text-slate-500">À déterminer</p>@endif
                                    @if ($balance !== null && $invoice?->status?->value === 'issued')<p class="mt-1 text-xs {{ $balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Reste à payer : {{ number_format($balance, 2, ',', ' ') }} {{ $currency }}</p>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-12 text-center text-slate-500">Aucun suivi financier ne correspond à ces filtres.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-4">{{ $orders->links() }}</div>
        </section>
    </div>
</x-commercial.layout>
