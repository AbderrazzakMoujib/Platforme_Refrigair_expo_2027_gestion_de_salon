<x-commercial.layout :commercial="$commercial" :commercial-initials="$commercialInitials">
    @php
        $icons = [
            'all' => 'layers',
            'quote_requested' => 'calendar',
            'quote_issued' => 'file-pdf',
            'quote_accepted' => 'check-circle',
            'quote_revision_requested' => 'info',
            'invoice_requested' => 'inbox',
            'invoice_issued' => 'file-pdf',
            'invoice_unpaid' => 'badge',
            'invoice_paid' => 'check-circle',
        ];
        $iconStyles = [
            'all' => 'bg-blue-50 text-blue-700',
            'quote_requested' => 'bg-amber-50 text-amber-700',
            'quote_issued' => 'bg-violet-50 text-violet-700',
            'quote_accepted' => 'bg-emerald-50 text-emerald-700',
            'quote_revision_requested' => 'bg-orange-50 text-orange-700',
            'invoice_requested' => 'bg-blue-50 text-blue-700',
            'invoice_issued' => 'bg-violet-50 text-violet-700',
            'invoice_unpaid' => 'bg-rose-50 text-rose-700',
            'invoice_paid' => 'bg-emerald-50 text-emerald-700',
        ];
        $quoteLabels = [
            'requested' => 'En attente', 'approved' => 'En préparation', 'issued' => 'Envoyé',
            'accepted' => 'Accepté', 'revision_requested' => 'Correction demandée', 'refused' => 'Refusé',
        ];
        $invoiceLabels = ['requested' => 'À examiner', 'approved' => 'Montants validés', 'issued' => 'Émise', 'refused' => 'Refusée'];
        $statusClasses = [
            'requested' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'approved' => 'bg-blue-50 text-blue-800 ring-blue-200',
            'issued' => 'bg-indigo-50 text-indigo-800 ring-indigo-200',
            'accepted' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'revision_requested' => 'bg-orange-50 text-orange-800 ring-orange-200',
            'refused' => 'bg-rose-50 text-rose-800 ring-rose-200',
        ];
    @endphp

    <div class="min-w-0 space-y-6 lg:space-y-7">
        <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#143765] to-[#2563EB] px-5 py-7 text-white shadow-lg sm:px-8 sm:py-9">
            <div class="pointer-events-none absolute -right-12 -top-20 size-64 rounded-full border-[34px] border-white/5"></div>
            <div class="pointer-events-none absolute -bottom-24 right-24 size-56 rounded-full bg-cyan-300/10 blur-2xl"></div>
            <div class="relative flex items-center gap-4 sm:gap-5">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl border border-white/15 bg-white/10 text-blue-100 shadow-inner sm:size-16">
                    <x-admin.icon name="file-pdf" class="size-7 sm:size-8" />
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-blue-200">Portefeuille exposants</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Suivi financier</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100 sm:text-base">Consultez l’avancement des demandes de devis, factures et paiements de vos exposants. Les opérations financières restent réservées au Département Finance.</p>
                </div>
            </div>
        </header>

        <section aria-label="Indicateurs financiers" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($statusLabels as $key => $label)
                <a href="{{ route('commercial.finance.index', array_filter(['status' => $key, 'search' => $filters['search'] ?? null, 'exhibitor_id' => $filters['exhibitor_id'] ?? null], fn ($value) => $value !== null && $value !== '')) }}"
                   @class([
                       'group flex min-h-24 items-center gap-3 rounded-2xl border bg-white p-4 shadow-sm transition duration-150 hover:-translate-y-0.5 hover:shadow-md sm:p-5',
                       'border-blue-300 ring-2 ring-blue-100' => ($filters['status'] ?? 'all') === $key,
                       'border-slate-200' => ($filters['status'] ?? 'all') !== $key,
                   ])>
                    <span @class(['grid size-11 shrink-0 place-items-center rounded-xl', $iconStyles[$key] ?? 'bg-slate-100 text-slate-700'])>
                        <x-admin.icon :name="$icons[$key] ?? 'file-pdf'" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-bold leading-5 text-slate-500">{{ $label }}</span>
                        <span class="mt-0.5 block text-2xl font-extrabold leading-none text-[#0F2347]">{{ number_format($counts[$key] ?? 0, 0, ',', ' ') }}</span>
                    </span>
                    <x-admin.icon name="arrow-right" class="size-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600" />
                </a>
            @endforeach
        </section>

        <form method="GET" action="{{ route('commercial.finance.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(12rem,14rem)_minmax(12rem,14rem)_auto_auto] xl:items-end">
                <label class="block min-w-0">
                    <span class="mb-1.5 block text-xs font-bold text-slate-600">Rechercher</span>
                    <span class="relative block">
                        <x-admin.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="finance-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise, référence de demande, devis ou facture..." class="w-full rounded-xl border-slate-300 py-2.5 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500">
                    </span>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold text-slate-600">Statut</span>
                    <select name="status" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($statusLabels as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? 'all') === $key)>{{ $key === 'all' ? 'Tous les statuts' : $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold text-slate-600">Exposant</span>
                    <select name="exhibitor_id" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Tous les exposants</option>
                        @foreach ($exhibitors as $exhibitor)
                            <option value="{{ $exhibitor->id }}" @selected((string) ($filters['exhibitor_id'] ?? '') === (string) $exhibitor->id)>{{ $exhibitor->company_name }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <x-admin.icon name="filter" class="size-4" /> Filtrer
                </button>
                <a href="{{ route('commercial.finance.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"><x-admin.icon name="refresh" class="size-4" /> Réinitialiser</a>
            </div>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="file-pdf" class="size-5" /></span>
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-[#0F2347]">Demandes et règlements</h2>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Consultation limitée aux exposants actuellement attribués à votre portefeuille.</p>
                    </div>
                </div>
                <p class="text-xs font-semibold text-slate-500">{{ number_format($orders->total(), 0, ',', ' ') }} résultat(s)</p>
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr><th class="px-5 py-3.5">Exposant / référence</th><th class="px-5 py-3.5">Prestation</th><th class="px-5 py-3.5">Type et statut</th><th class="px-5 py-3.5">Montant</th><th class="px-5 py-3.5">Dernière mise à jour</th><th class="px-5 py-3.5 text-right">Actions</th></tr>
                    </thead>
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
                                $paymentStatus = match ($payment?->status?->value) {
                                    'paid' => 'Payé', 'failed' => 'Échec', 'refunded' => 'Remboursé',
                                    default => $invoice?->status?->value === 'issued' ? 'À payer' : 'Non émis',
                                };
                                $paymentBadge = match ($payment?->status?->value) {
                                    'paid' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                    'failed' => 'bg-rose-50 text-rose-800 ring-rose-200',
                                    'refunded' => 'bg-slate-100 text-slate-700 ring-slate-200',
                                    default => $invoice?->status?->value === 'issued' ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-slate-50 text-slate-600 ring-slate-200',
                                };
                                $firstItem = $order->items->first();
                            @endphp
                            <tr class="align-top transition hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-white text-blue-700 shadow-sm">
                                            @if ($order->exhibitor->validated_logo_url)
                                                <img src="{{ $order->exhibitor->validated_logo_url }}" alt="Logo de {{ $order->exhibitor->company_name }}" class="h-full w-full object-contain p-1" loading="lazy">
                                            @else
                                                <x-admin.icon name="building" class="size-4" />
                                            @endif
                                        </span>
                                        <p class="min-w-0 truncate font-extrabold text-[#0F2347]">{{ $order->exhibitor->company_name }}</p>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">{{ $order->order_number }} <span class="px-1 text-slate-300">·</span> {{ $order->created_at?->format('d/m/Y') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex min-w-48 items-center gap-3">
                                        <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400">
                                            @if ($firstItem?->product_image_url)
                                                <img src="{{ $firstItem->product_image_url }}" alt="Image de {{ $firstItem->description }}" class="h-full w-full object-contain p-1" loading="lazy">
                                            @elseif ($firstItem?->visibilityOption)
                                                <x-admin.icon name="camera" class="size-5" />
                                            @elseif ($firstItem?->slot)
                                                <x-admin.icon name="calendar" class="size-5" />
                                            @else
                                                <x-admin.icon name="box" class="size-5" />
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            @if ($firstItem)
                                                <p class="max-w-64 truncate font-bold text-slate-800">{{ $firstItem->description }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $firstItem->quantity }} × {{ $firstItem->description }}@if ($order->items->count() > 1) <span class="font-semibold text-blue-700">+ {{ $order->items->count() - 1 }} autre(s)</span>@endif</p>
                                            @else
                                                <p class="text-slate-500">Prestation non disponible</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex max-w-56 flex-wrap gap-1.5">
                                        @if ($quote)
                                            <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $statusClasses[$quote->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>Devis : {{ $quoteLabels[$quote->status->value] ?? $quote->status->value }}</span>
                                        @endif
                                        @if ($invoice)
                                            <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $statusClasses[$invoice->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>Facture : {{ $invoiceLabels[$invoice->status->value] ?? $invoice->status->value }}</span>
                                            <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $paymentBadge])>Paiement : {{ $paymentStatus }}</span>
                                        @endif
                                        @if ($invoice?->invoice_number)<span class="w-full pt-0.5 text-xs text-slate-500">Réf. facture : {{ $invoice->invoice_number }}</span>@endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                    @if ($documentAmount !== null)
                                        <p class="font-extrabold text-[#0F2347]">{{ number_format((float) $documentAmount, 2, ',', ' ') }} {{ $currency }} <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">TTC</span></p>
                                    @else
                                        <p class="text-sm font-semibold text-slate-500">À déterminer</p>
                                    @endif
                                    @if ($balance !== null && $invoice?->status?->value === 'issued')<p class="mt-1 text-xs font-semibold {{ $balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Reste à payer : {{ number_format($balance, 2, ',', ' ') }} {{ $currency }}</p>@endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">
                                    @php $lastUpdatedAt = collect([$order->updated_at, $quote?->updated_at, $invoice?->updated_at, $payment?->updated_at])->filter()->max(); @endphp
                                    @if ($lastUpdatedAt)<p class="font-semibold">{{ $lastUpdatedAt->locale('fr')->isoFormat('D MMM YYYY') }}</p><p class="mt-0.5 text-slate-400">{{ $lastUpdatedAt->format('H:i') }}</p>@else<span class="text-slate-400">Non renseignée</span>@endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('commercial.finance.show', $order) }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700 transition hover:border-blue-200 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                                        <x-admin.icon name="eye" class="size-4" /> Voir
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-14 text-center">
                                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-admin.icon name="inbox" class="size-6" /></span>
                                <p class="mt-3 font-bold text-slate-700">Aucun suivi financier trouvé</p>
                                <p class="mt-1 text-sm text-slate-500">Essayez de modifier vos critères de recherche.</p>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 lg:hidden">
                @forelse ($orders as $order)
                    @php
                        $quote = $order->quote;
                        $invoice = $order->invoice;
                        $payment = $order->payment;
                        $documentAmount = $invoice?->amount_ttc ?? $quote?->amount_ttc;
                        $currency = $invoice?->currency ?? $quote?->currency ?? $order->currency;
                        $paidAmount = $payment?->status?->value === 'paid' ? (float) $payment->amount : 0;
                        $balance = $documentAmount === null ? null : max(0, (float) $documentAmount - $paidAmount);
                        $paymentStatus = match ($payment?->status?->value) {
                            'paid' => 'Payé', 'failed' => 'Échec', 'refunded' => 'Remboursé',
                            default => $invoice?->status?->value === 'issued' ? 'À payer' : 'Non émis',
                        };
                        $paymentBadge = match ($payment?->status?->value) {
                            'paid' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                            'failed' => 'bg-rose-50 text-rose-800 ring-rose-200',
                            'refunded' => 'bg-slate-100 text-slate-700 ring-slate-200',
                            default => $invoice?->status?->value === 'issued' ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-slate-50 text-slate-600 ring-slate-200',
                        };
                        $firstItem = $order->items->first();
                    @endphp
                    <article class="p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400">
                                @if ($firstItem?->product_image_url)<img src="{{ $firstItem->product_image_url }}" alt="Image de {{ $firstItem->description }}" class="h-full w-full object-contain p-1" loading="lazy">@elseif ($firstItem?->visibilityOption)<x-admin.icon name="camera" class="size-5" />@elseif ($firstItem?->slot)<x-admin.icon name="calendar" class="size-5" />@else<x-admin.icon name="box" class="size-5" />@endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-lg border border-slate-200 bg-white text-blue-700 shadow-sm">
                                        @if ($order->exhibitor->validated_logo_url)
                                            <img src="{{ $order->exhibitor->validated_logo_url }}" alt="Logo de {{ $order->exhibitor->company_name }}" class="h-full w-full object-contain p-1" loading="lazy">
                                        @else
                                            <x-admin.icon name="building" class="size-4" />
                                        @endif
                                    </span>
                                    <p class="min-w-0 truncate font-extrabold text-[#0F2347]">{{ $order->exhibitor->company_name }}</p>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $order->order_number }} · {{ $order->created_at?->format('d/m/Y') }}</p>
                            </div>
                        </div>
                        <div class="mt-4 rounded-xl bg-slate-50 p-3">
                            @foreach ($order->items as $item)
                                <p @class(['text-sm text-slate-700', 'mt-1.5' => ! $loop->first])><span class="font-bold">{{ $item->quantity }} ×</span> {{ $item->description }}</p>
                            @endforeach
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @if ($quote)<span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $statusClasses[$quote->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>Devis : {{ $quoteLabels[$quote->status->value] ?? $quote->status->value }}</span>@endif
                            @if ($invoice)
                                <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $statusClasses[$invoice->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>Facture : {{ $invoiceLabels[$invoice->status->value] ?? $invoice->status->value }}</span>
                                <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $paymentBadge])>Paiement : {{ $paymentStatus }}</span>
                                @if ($invoice->latestPaymentDeclaration?->status?->value === 'pending')
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800 ring-1 ring-inset ring-amber-200">Virement déclaré · en vérification</span>
                                @elseif ($invoice->latestPaymentDeclaration?->status?->value === 'not_found')
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-800 ring-1 ring-inset ring-rose-200">Virement à compléter</span>
                                @endif
                            @endif
                        </div>
                        <div class="mt-4 flex flex-wrap items-end justify-between gap-3 border-t border-slate-100 pt-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Montant</p>
                                @if ($documentAmount !== null)<p class="mt-0.5 font-extrabold text-[#0F2347]">{{ number_format((float) $documentAmount, 2, ',', ' ') }} {{ $currency }} TTC</p>@else<p class="mt-0.5 text-sm font-semibold text-slate-500">À déterminer</p>@endif
                                @if ($balance !== null && $invoice?->status?->value === 'issued')<p class="mt-1 text-xs font-semibold {{ $balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Reste à payer : {{ number_format($balance, 2, ',', ' ') }} {{ $currency }}</p>@endif
                            </div>
                            <div class="text-right">
                                @php $lastUpdatedAt = collect([$order->updated_at, $quote?->updated_at, $invoice?->updated_at, $payment?->updated_at])->filter()->max(); @endphp
                                @if ($lastUpdatedAt)<p class="mb-2 text-[11px] text-slate-500">Mis à jour le {{ $lastUpdatedAt->locale('fr')->isoFormat('D MMM YYYY [à] HH:mm') }}</p>@endif
                                <a href="{{ route('commercial.finance.show', $order) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-3 py-2 text-xs font-bold text-white transition hover:bg-blue-700"><x-admin.icon name="eye" class="size-4" /> Voir</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="px-5 py-12 text-center">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-admin.icon name="inbox" class="size-6" /></span>
                        <p class="mt-3 font-bold text-slate-700">Aucun suivi financier trouvé</p>
                        <p class="mt-1 text-sm text-slate-500">Essayez de modifier vos critères de recherche.</p>
                    </div>
                @endforelse
            </div>

            @if ($orders->hasPages())<div class="border-t border-slate-100 p-4 sm:p-5">{{ $orders->links() }}</div>@endif
        </section>
    </div>
</x-commercial.layout>
