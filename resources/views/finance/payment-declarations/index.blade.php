<x-finance.layout :user="$user" title="Paiements à vérifier">
    @php
        $labels = ['pending' => 'En attente de vérification', 'confirmed' => 'Confirmée', 'not_found' => 'Virement non retrouvé'];
        $badges = ['pending' => 'bg-amber-50 text-amber-800 ring-amber-200', 'confirmed' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'not_found' => 'bg-rose-50 text-rose-800 ring-rose-200'];
    @endphp
    <div class="space-y-6">
        <header class="rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#143765] to-[#2563EB] px-5 py-7 text-white shadow-lg sm:px-8">
            <p class="text-xs font-extrabold uppercase tracking-[.18em] text-blue-200">Département Finance</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Paiements à vérifier</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100">Rapprochez les déclarations des Exposants avec les relevés bancaires. Une déclaration n’enregistre jamais un paiement à elle seule.</p>
            <div class="mt-5 inline-flex rounded-xl border border-white/15 bg-white/10 px-4 py-2 text-sm font-bold">{{ $pendingCount }} déclaration(s) en attente</div>
        </header>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif

        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <label class="min-w-48 text-sm font-bold text-slate-700">Statut
                <select name="status" class="mt-1 block w-full rounded-xl border-slate-300 text-sm">
                    @foreach (['all' => 'Tous', 'pending' => 'En attente', 'confirmed' => 'Confirmées', 'not_found' => 'Virement non retrouvé'] as $key => $label)
                        <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white">Filtrer</button>
            <a href="{{ route('finance.payment-declarations.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700">Réinitialiser</a>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-extrabold text-[#0F2347]">Déclarations de virement</h2><p class="mt-1 text-sm text-slate-500">Les justificatifs sont consultables uniquement par l’Exposant concerné et Finance.</p></div>
            <div class="divide-y divide-slate-100">
                @forelse ($declarations as $declaration)
                    <a href="{{ route('finance.payment-declarations.show', $declaration) }}" class="grid gap-3 p-4 transition hover:bg-slate-50 sm:grid-cols-[minmax(0,1.4fr)_minmax(8rem,.7fr)_minmax(8rem,.7fr)_auto] sm:items-center sm:px-5">
                        <span class="min-w-0"><span class="block truncate font-extrabold text-[#0F2347]">{{ $declaration->order->exhibitor->company_name }}</span><span class="mt-1 block text-xs text-slate-500">Facture {{ $declaration->invoice->invoice_number ?: 'en attente de numéro' }} · {{ $declaration->order->order_number }}</span></span>
                        <span><span class="block text-[11px] font-bold uppercase tracking-wide text-slate-500">Montant officiel</span><span class="font-bold text-slate-800">{{ number_format((float) $declaration->invoice->amount_ttc, 2, ',', ' ') }} {{ $declaration->invoice->currency }}</span></span>
                        <span><span class="block text-[11px] font-bold uppercase tracking-wide text-slate-500">Virement déclaré</span><span class="font-semibold text-slate-700">{{ $declaration->transfer_date?->format('d/m/Y') }}</span></span>
                        <span class="flex flex-wrap items-center gap-2 sm:justify-end"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset', $badges[$declaration->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>{{ $labels[$declaration->status->value] ?? $declaration->status->value }}</span><span class="rounded-lg bg-[#2563EB] px-3 py-2 text-xs font-bold text-white">Vérifier</span></span>
                    </a>
                @empty
                    <div class="px-5 py-12 text-center"><p class="font-bold text-slate-700">Aucune déclaration de virement</p><p class="mt-1 text-sm text-slate-500">Les nouvelles déclarations apparaîtront ici.</p></div>
                @endforelse
            </div>
            @if ($declarations->hasPages())<div class="border-t border-slate-100 px-4 py-3">{{ $declarations->links() }}</div>@endif
        </section>
    </div>
</x-finance.layout>
