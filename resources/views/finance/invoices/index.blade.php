<x-finance.layout :user="$user" title="Gestion des factures">
    @php
        $statLabels = [
            'requested' => 'À examiner',
            'approved' => 'En préparation',
            'issued' => 'Émises',
            'unpaid' => 'À payer',
            'paid' => 'Payées',
        ];
        $statIcons = [
            'requested' => 'info',
            'approved' => 'clipboard-check',
            'issued' => 'file-pdf',
            'unpaid' => 'badge',
            'paid' => 'check-circle',
        ];
        $statColors = [
            'requested' => 'bg-blue-50 text-blue-700',
            'approved' => 'bg-orange-50 text-orange-700',
            'issued' => 'bg-violet-50 text-violet-700',
            'unpaid' => 'bg-orange-50 text-orange-700',
            'paid' => 'bg-emerald-50 text-emerald-700',
        ];
        $invoiceLabels = [
            'requested' => 'À examiner',
            'approved' => 'En préparation',
            'issued' => 'Émise',
            'refused' => 'Refusée',
        ];
        $invoiceBadgeClasses = [
            'requested' => 'bg-blue-50 text-blue-800 ring-blue-200',
            'approved' => 'bg-orange-50 text-orange-800 ring-orange-200',
            'issued' => 'bg-violet-50 text-violet-800 ring-violet-200',
            'refused' => 'bg-rose-50 text-rose-800 ring-rose-200',
        ];
    @endphp

    <div class="min-w-0 space-y-6 lg:space-y-7">
        <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#143765] to-[#2563EB] px-5 py-7 text-white shadow-lg sm:px-8 sm:py-9">
            <div class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full border-[38px] border-white/5"></div>
            <div class="pointer-events-none absolute -bottom-24 right-24 size-56 rounded-full bg-cyan-300/10 blur-2xl"></div>
            <div class="relative flex items-center gap-4 sm:gap-5">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl border border-white/15 bg-white/10 text-blue-100 shadow-inner sm:size-16">
                    <x-admin.icon name="file-pdf" class="size-7 sm:size-8" />
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-blue-200">Département Finance</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Gestion des factures</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100 sm:text-base">Examinez les demandes, confirmez les montants issus du document officiel, puis déposez et transmettez le PDF.</p>
                </div>
            </div>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        <section aria-label="Indicateurs de facturation" class="grid grid-cols-2 gap-3 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($statLabels as $key => $label)
                <a href="{{ route('finance.invoices.index', array_filter(['status' => $key, 'search' => $filters['search'] ?? null, 'period' => $filters['period'] ?? null], fn ($value) => $value !== null && $value !== '' && $value !== 'all')) }}"
                   @class([
                       'group flex min-h-24 min-w-0 items-center gap-3 rounded-2xl border bg-white p-3 shadow-sm transition duration-150 hover:-translate-y-0.5 hover:shadow-md sm:p-4',
                       'border-blue-300 ring-2 ring-blue-100' => ($filters['status'] ?? '') === $key,
                       'border-slate-200' => ($filters['status'] ?? '') !== $key,
                   ])>
                    <span @class(['grid size-10 shrink-0 place-items-center rounded-xl sm:size-11', $statColors[$key]])>
                        <x-admin.icon :name="$statIcons[$key]" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-bold leading-5 text-slate-500">{{ $label }}</span>
                        <span class="mt-0.5 block text-2xl font-extrabold leading-none text-[#0F2347]">{{ number_format((int) ($counts[$key] ?? 0), 0, ',', ' ') }}</span>
                    </span>
                    <x-admin.icon name="arrow-right" class="size-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600" />
                </a>
            @endforeach
        </section>

        <form method="GET" action="{{ route('finance.invoices.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(10rem,13rem)_minmax(10rem,13rem)_auto_auto] xl:items-end">
                <label class="block min-w-0">
                    <span class="mb-1.5 block text-xs font-bold text-slate-600">Recherche</span>
                    <span class="relative block">
                        <x-admin.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="invoice-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise, référence de commande ou facture..." class="w-full rounded-xl border-slate-300 py-2.5 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500">
                    </span>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold text-slate-600">Statut</span>
                    <select name="status" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Tous les statuts</option>
                        @foreach (['requested' => 'À examiner', 'approved' => 'En préparation', 'issued' => 'Émises', 'refused' => 'Refusées', 'unpaid' => 'À payer', 'paid' => 'Payées'] as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold text-slate-600">Période</span>
                    <select name="period" class="w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="all" @selected(($filters['period'] ?? 'all') === 'all')>Toutes les périodes</option>
                        <option value="7d" @selected(($filters['period'] ?? '') === '7d')>7 derniers jours</option>
                        <option value="30d" @selected(($filters['period'] ?? '') === '30d')>30 derniers jours</option>
                        <option value="90d" @selected(($filters['period'] ?? '') === '90d')>90 derniers jours</option>
                    </select>
                </label>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <x-admin.icon name="filter" class="size-4" /> Filtrer
                </button>
                <a href="{{ route('finance.invoices.index') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    <x-admin.icon name="refresh" class="size-4" /> Réinitialiser
                </a>
            </div>
        </form>

        <a href="{{ route('finance.payment-declarations.index', ['status' => 'pending']) }}" class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 transition hover:border-amber-300 hover:bg-amber-100/70 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <span class="flex items-center gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-800"><x-admin.icon name="badge" class="size-5" /></span>
                <span><span class="block font-extrabold text-amber-950">Paiements à vérifier</span><span class="mt-0.5 block text-sm text-amber-800">Déclarations de virement à rapprocher avec les relevés bancaires.</span></span>
            </span>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white px-3 py-1.5 text-sm font-extrabold text-amber-900 ring-1 ring-inset ring-amber-200">{{ number_format($paymentDeclarationsPendingCount, 0, ',', ' ') }} en attente <x-admin.icon name="arrow-right" class="size-4" /></span>
        </a>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="file-pdf" class="size-5" /></span>
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-[#0F2347]">Liste des factures</h2>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Suivi et traitement des factures des exposants.</p>
                    </div>
                </div>
                <p class="text-xs font-semibold text-slate-500">{{ number_format($invoices->total(), 0, ',', ' ') }} facture(s)</p>
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5">Référence / date</th>
                            <th class="px-4 py-3.5">Exposant</th>
                            <th class="px-4 py-3.5">Prestation</th>
                            <th class="px-4 py-3.5">Montant TTC</th>
                            <th class="px-4 py-3.5">Document / paiement</th>
                            <th class="px-4 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($invoices as $invoice)
                            @php
                                $firstItem = $invoice->order->items->first();
                                $paymentStatus = match ($invoice->order->payment?->status?->value) {
                                    'paid' => 'Payée',
                                    'failed' => 'Échec',
                                    'refunded' => 'Remboursée',
                                    default => $invoice->status->value === 'issued' ? 'À payer' : 'Non émise',
                                };
                                $paymentBadge = match ($invoice->order->payment?->status?->value) {
                                    'paid' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                    'failed' => 'bg-rose-50 text-rose-800 ring-rose-200',
                                    'refunded' => 'bg-slate-100 text-slate-700 ring-slate-200',
                                    default => $invoice->status->value === 'issued' ? 'bg-orange-50 text-orange-800 ring-orange-200' : 'bg-slate-50 text-slate-600 ring-slate-200',
                                };
                            @endphp
                            <tr class="align-top transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-4">
                                    <div class="flex items-start gap-2"><x-admin.icon name="calendar" class="mt-0.5 size-4 text-slate-400" /><div><p class="font-extrabold text-[#0F2347]">{{ $invoice->invoice_number ?: $invoice->order->order_number }}</p><p class="mt-1 text-xs text-slate-500">{{ $invoice->created_at?->format('d/m/Y H:i') }}</p></div></div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-blue-50 text-xs font-extrabold text-blue-800">
                                            @if ($invoice->order->exhibitor->validated_logo_url)
                                                <img src="{{ $invoice->order->exhibitor->validated_logo_url }}" alt="Logo de {{ $invoice->order->exhibitor->company_name }}" class="h-full w-full object-contain p-1" loading="lazy">
                                            @else
                                                {{ $invoice->order->exhibitor->initials }}
                                            @endif
                                        </span>
                                        <div class="min-w-36"><p class="font-bold text-slate-800">{{ $invoice->order->exhibitor->company_name }}</p><p class="mt-1 break-all text-xs text-slate-500">{{ $invoice->order->exhibitor->email }}</p></div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex min-w-52 items-center gap-3">
                                        <span @if (! $firstItem?->product_image_url) role="img" aria-label="Image de prestation indisponible" @endif class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400">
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
                                            @if ($firstItem)<p class="max-w-56 truncate font-bold text-slate-800">{{ $firstItem->description }}</p><p class="mt-1 text-xs text-slate-500">Quantité : {{ $firstItem->quantity }}@if ($invoice->order->items->count() > 1) <span class="font-bold text-blue-700">+ {{ $invoice->order->items->count() - 1 }} autre(s)</span>@endif</p>@else<p class="text-slate-500">Prestation non disponible</p>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if ($invoice->amount_ttc !== null)<p class="font-extrabold text-[#0F2347]">{{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }} <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">TTC</span></p>@else<p class="font-semibold text-slate-500">À déterminer</p>@endif
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-col items-start gap-2">
                                        <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $invoiceBadgeClasses[$invoice->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>Facture · {{ $invoiceLabels[$invoice->status->value] ?? $invoice->status->value }}</span>
                                        <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $paymentBadge])>Paiement · {{ $paymentStatus }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right">
                                    <a href="{{ route('finance.invoices.show', $invoice) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700 transition hover:border-blue-200 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                                        <x-admin.icon name="eye" class="size-4" /> Examiner <x-admin.icon name="arrow-right" class="size-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-14 text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-admin.icon name="inbox" class="size-6" /></span><p class="mt-3 font-bold text-slate-700">Aucune demande de facture</p><p class="mt-1 text-sm text-slate-500">Aucune facture ne correspond à ces critères.</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 lg:hidden">
                @forelse ($invoices as $invoice)
                    @php
                        $firstItem = $invoice->order->items->first();
                        $paymentStatus = match ($invoice->order->payment?->status?->value) {
                            'paid' => 'Payée', 'failed' => 'Échec', 'refunded' => 'Remboursée',
                            default => $invoice->status->value === 'issued' ? 'À payer' : 'Non émise',
                        };
                        $paymentBadge = match ($invoice->order->payment?->status?->value) {
                            'paid' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                            'failed' => 'bg-rose-50 text-rose-800 ring-rose-200',
                            'refunded' => 'bg-slate-100 text-slate-700 ring-slate-200',
                            default => $invoice->status->value === 'issued' ? 'bg-orange-50 text-orange-800 ring-orange-200' : 'bg-slate-50 text-slate-600 ring-slate-200',
                        };
                    @endphp
                    <article class="p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <span @if (! $firstItem?->product_image_url) role="img" aria-label="Image de prestation indisponible" @endif class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400">
                                @if ($firstItem?->product_image_url)<img src="{{ $firstItem->product_image_url }}" alt="Image de {{ $firstItem->description }}" class="h-full w-full object-contain p-1" loading="lazy">@elseif ($firstItem?->visibilityOption)<x-admin.icon name="camera" class="size-5" />@elseif ($firstItem?->slot)<x-admin.icon name="calendar" class="size-5" />@else<x-admin.icon name="box" class="size-5" />@endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-md border border-slate-200 bg-blue-50 text-[9px] font-extrabold text-blue-800">
                                        @if ($invoice->order->exhibitor->validated_logo_url)
                                            <img src="{{ $invoice->order->exhibitor->validated_logo_url }}" alt="Logo de {{ $invoice->order->exhibitor->company_name }}" class="h-full w-full object-contain p-0.5" loading="lazy">
                                        @else
                                            {{ $invoice->order->exhibitor->initials }}
                                        @endif
                                    </span>
                                    <p class="font-extrabold text-[#0F2347]">{{ $invoice->order->exhibitor->company_name }}</p>
                                </div>
                                <p class="mt-1 break-all text-xs text-slate-500">{{ $invoice->order->exhibitor->email }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $invoice->invoice_number ?: $invoice->order->order_number }} · {{ $invoice->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>
                        <div class="mt-4 rounded-xl bg-slate-50 p-3">
                            @foreach ($invoice->order->items as $item)
                                <p @class(['text-sm text-slate-700', 'mt-1.5' => ! $loop->first])>{{ $item->description }} <span class="font-bold">× {{ $item->quantity }}</span></p>
                            @endforeach
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $invoiceBadgeClasses[$invoice->status->value] ?? 'bg-slate-50 text-slate-700 ring-slate-200'])>Facture · {{ $invoiceLabels[$invoice->status->value] ?? $invoice->status->value }}</span>
                            <span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset', $paymentBadge])>Paiement · {{ $paymentStatus }}</span>
                        </div>
                        <div class="mt-4 flex flex-wrap items-end justify-between gap-3 border-t border-slate-100 pt-3">
                            <div><p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Montant TTC</p>@if ($invoice->amount_ttc !== null)<p class="mt-0.5 font-extrabold text-[#0F2347]">{{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }}</p>@else<p class="mt-0.5 text-sm font-semibold text-slate-500">À déterminer</p>@endif</div>
                            <a href="{{ route('finance.invoices.show', $invoice) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-3 py-2 text-xs font-bold text-white transition hover:bg-blue-700"><x-admin.icon name="eye" class="size-4" /> Examiner <x-admin.icon name="arrow-right" class="size-3.5" /></a>
                        </div>
                    </article>
                @empty
                    <div class="px-5 py-12 text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-admin.icon name="inbox" class="size-6" /></span><p class="mt-3 font-bold text-slate-700">Aucune demande de facture</p><p class="mt-1 text-sm text-slate-500">Aucune facture ne correspond à ces critères.</p></div>
                @endforelse
            </div>

            @if ($invoices->hasPages())<div class="border-t border-slate-100 p-4 sm:p-5">{{ $invoices->links() }}</div>@endif
        </section>
    </div>
</x-finance.layout>
