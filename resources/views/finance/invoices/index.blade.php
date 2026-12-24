<x-finance.layout :user="$user" title="Gestion des factures">
    <div class="space-y-6">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-200">Département Finance</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Gestion des factures</h1>
            <p class="mt-2 text-sm text-blue-100">Examinez les demandes, confirmez les montants issus du document officiel, puis déposez et transmettez le PDF.</p>
        </header>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Indicateurs de facturation">
            @foreach (['requested' => 'À examiner', 'approved' => 'En préparation', 'issued' => 'Émises', 'unpaid' => 'À payer', 'paid' => 'Payées'] as $key => $label)
                <a href="{{ route('finance.invoices.index', ['status' => $key]) }}" @class(['rounded-xl border bg-white p-4 shadow-sm', 'border-blue-400 ring-2 ring-blue-100' => ($filters['status'] ?? '') === $key, 'border-slate-200' => ($filters['status'] ?? '') !== $key])><p class="text-xs font-bold text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-extrabold text-[#0F2347]">{{ $counts[$key] ?? 0 }}</p></a>
            @endforeach
        </section>

        <form method="GET" action="{{ route('finance.invoices.index') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_auto_auto_auto]">
            <label class="sr-only" for="invoice-search">Entreprise, référence de commande ou facture</label>
            <input id="invoice-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise, référence de commande ou facture" class="min-w-0 rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <select name="status" class="rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"><option value="">Tous les statuts</option>@foreach (['requested' => 'À examiner', 'approved' => 'En préparation', 'issued' => 'Émises', 'refused' => 'Refusées', 'unpaid' => 'À payer', 'paid' => 'Payées'] as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
            <select name="period" class="rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"><option value="all">Toutes les périodes</option><option value="7d" @selected(($filters['period'] ?? '') === '7d')>7 jours</option><option value="30d" @selected(($filters['period'] ?? '') === '30d')>30 jours</option><option value="90d" @selected(($filters['period'] ?? '') === '90d')>90 jours</option></select>
            <button class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700">Filtrer</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Référence / date</th><th class="px-5 py-4">Exposant</th><th class="px-5 py-4">Prestation</th><th class="px-5 py-4">Montant</th><th class="px-5 py-4">Document / paiement</th><th class="px-5 py-4"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $invoice)
                        <tr class="align-top hover:bg-slate-50/70"><td class="whitespace-nowrap px-5 py-4"><p class="font-bold text-[#0F2347]">{{ $invoice->invoice_number ?: $invoice->order->order_number }}</p><p class="mt-1 text-xs text-slate-500">{{ $invoice->created_at?->format('d/m/Y H:i') }}</p></td><td class="px-5 py-4"><p class="font-semibold">{{ $invoice->order->exhibitor->company_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $invoice->order->exhibitor->email }}</p></td><td class="px-5 py-4"><ul class="space-y-1">@foreach ($invoice->order->items as $item)<li>{{ $item->quantity }} × {{ $item->description }}</li>@endforeach</ul></td><td class="whitespace-nowrap px-5 py-4">@if($invoice->amount_ttc !== null)<strong>{{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }} TTC</strong>@else<span class="text-slate-500">À déterminer</span>@endif</td><td class="px-5 py-4"><p class="font-semibold">{{ ['requested' => 'Demande reçue', 'approved' => 'En préparation', 'issued' => 'Facture émise', 'refused' => 'Refusée'][$invoice->status->value] ?? $invoice->status->value }}</p><p class="mt-1 text-xs text-slate-500">Paiement : {{ $invoice->order->payment?->status?->value === 'paid' ? 'payé' : ($invoice->status->value === 'issued' ? 'à payer' : 'non émis') }}</p></td><td class="whitespace-nowrap px-5 py-4"><a href="{{ route('finance.invoices.show', $invoice) }}" class="font-bold text-blue-700 hover:text-blue-900">Examiner →</a></td></tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Aucune demande de facture pour ces filtres.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-slate-100 p-4">{{ $invoices->links() }}</div>
        </section>
    </div>
</x-finance.layout>
