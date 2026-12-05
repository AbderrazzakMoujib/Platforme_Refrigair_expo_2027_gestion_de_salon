<x-admin.layout :admin="$admin" :admin-initials="$adminInitials">
    <div class="space-y-6">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[.16em] text-blue-200">Commandes & prestations</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Gestion des devis</h1>
            <p class="mt-2 text-sm text-blue-100">Examinez les demandes, prenez une décision, puis préparez et transmettez manuellement le PDF.</p>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        @php
            $statusLabels = ['requested' => 'À examiner', 'approved' => 'Approuvée · à préparer', 'issued' => 'Transmise', 'revision_requested' => 'Correction demandée', 'accepted' => 'Acceptée', 'refused' => 'Refusée'];
        @endphp
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
            @foreach ($statusLabels as $status => $label)
                <a href="{{ route('admin.quotes.index', ['status' => $status]) }}" class="rounded-xl border {{ ($filters['status'] ?? null) === $status ? 'border-blue-400 bg-blue-50' : 'border-slate-200 bg-white' }} p-4 shadow-sm">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#0F2347]">{{ $statusCounts[$status] ?? 0 }}</p>
                </a>
            @endforeach
        </section>

        <form method="GET" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row">
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise ou référence" class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            <select name="status" class="rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">Tous les statuts</option>
                @foreach ($statusLabels as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach
            </select>
            <button class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700">Filtrer</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Référence / date</th><th class="px-5 py-4">Exposant</th><th class="px-5 py-4">Prestation</th><th class="px-5 py-4">Montant de référence</th><th class="px-5 py-4">État du devis</th><th class="px-5 py-4"></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($quotes as $quote)
                        @php $order = $quote->order; $state = $quote->status->value; @endphp
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4"><p class="font-extrabold text-[#0F2347]">{{ $order->order_number }}</p><p class="mt-1 text-xs text-slate-500">{{ $quote->created_at->format('d/m/Y H:i') }}</p></td>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $order->exhibitor->company_name }}</p><p class="mt-1 text-xs text-slate-500">{{ $order->exhibitor->email }}</p></td>
                            <td class="max-w-sm px-5 py-4"><ul class="space-y-1 text-slate-700">@foreach ($order->items as $item)<li>{{ $item->quantity }} × {{ $item->description }}</li>@endforeach</ul></td>
                            <td class="whitespace-nowrap px-5 py-4"><p class="font-bold text-slate-800">{{ $order->currency }}</p><p class="text-xs text-slate-500">{{ $order->subtotal_ht !== null ? number_format((float) $order->subtotal_ht, 2, ',', ' ').' HT' : 'Base HT/TTC à confirmer' }}</p><p class="text-xs text-slate-500">{{ $order->total_ttc !== null ? number_format((float) $order->total_ttc, 2, ',', ' ').' TTC' : 'TTC non calculé' }}</p></td>
                            <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $state === 'requested' ? 'bg-amber-50 text-amber-800' : ($state === 'refused' ? 'bg-rose-50 text-rose-800' : 'bg-blue-50 text-blue-800') }}">{{ $statusLabels[$state] ?? $state }}</span></td>
                            <td class="whitespace-nowrap px-5 py-4"><a href="{{ route('admin.quotes.show', $quote) }}" class="font-bold text-blue-700 hover:text-blue-900">Examiner →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Aucune demande de devis ne correspond à ces critères.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-4">{{ $quotes->links() }}</div>
        </section>
    </div>
</x-admin.layout>
