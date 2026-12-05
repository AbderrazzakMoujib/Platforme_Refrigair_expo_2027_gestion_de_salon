<x-finance.layout :user="$user" title="Vue globale">
    @php
        $statusLabels = [
            'requested' => 'En attente d’examen',
            'approved' => 'À préparer',
            'issued' => 'Transmis à l’exposant',
            'revision_requested' => 'Correction demandée',
            'accepted' => 'Accepté',
            'refused' => 'Refusé',
        ];
        $statusStyles = [
            'requested' => 'bg-amber-50 text-amber-800',
            'approved' => 'bg-blue-50 text-blue-800',
            'issued' => 'bg-emerald-50 text-emerald-800',
            'revision_requested' => 'bg-orange-50 text-orange-800',
            'accepted' => 'bg-violet-50 text-violet-800',
            'refused' => 'bg-rose-50 text-rose-800',
        ];
        $metrics = [
            ['Demandes reçues', $total, 'Tous statuts confondus'],
            ['À examiner', $pending, 'Action Finance requise'],
            ['À préparer', $approved, 'Prises en charge'],
            ['Transmises', $issued, 'PDF envoyé à l’exposant'],
            ['Corrections', $corrections, 'Réponse à traiter'],
            ['Acceptées', $accepted, 'Par les exposants'],
        ];
    @endphp

    <div class="space-y-7">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-blue-200">Espace Finance</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Vue globale</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100">Suivez les demandes et transmettez les devis PDF officiels préparés dans le logiciel externe de l’entreprise.</p>
            <a href="{{ route('finance.quotes.index') }}" class="mt-5 inline-flex rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#0F2347] transition hover:bg-blue-50">Ouvrir les demandes de devis</a>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Indicateurs des demandes de devis">
            @foreach ($metrics as [$label, $value, $description])
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-sm font-bold text-slate-600">{{ $label }}</p>
                    <p class="mt-3 text-3xl font-black tracking-tight text-[#0F2347]">{{ $value }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $description }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-lg font-extrabold text-[#0F2347]">Demandes récentes</h2>
                    <p class="mt-1 text-sm text-slate-500">Les montants de référence ne constituent pas une offre commerciale.</p>
                </div>
                <a class="inline-flex w-fit rounded-lg px-3 py-2 text-sm font-bold text-blue-700 transition hover:bg-blue-50" href="{{ route('finance.quotes.index') }}">Toutes les demandes →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recentQuotes as $quote)
                    @php($state = $quote->status->value)
                    <a href="{{ route('finance.quotes.show', $quote) }}" class="flex flex-col gap-3 p-5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <p class="font-extrabold text-[#0F2347]">{{ $quote->order->exhibitor->company_name }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $quote->order->order_number }} <span class="px-1 text-slate-300">·</span> {{ $quote->created_at->format('d/m/Y à H:i') }}</p>
                        </div>
                        <span class="w-fit rounded-full px-3 py-1.5 text-xs font-bold {{ $statusStyles[$state] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$state] ?? $state }}</span>
                    </a>
                @empty
                    <p class="p-8 text-center text-sm text-slate-600">Aucune demande de devis pour le moment.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-finance.layout>
