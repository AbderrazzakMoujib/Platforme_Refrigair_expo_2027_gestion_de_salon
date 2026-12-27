<x-finance.layout :user="$user" title="Vue globale">
    @php
        $statusLabels = [
            'requested' => 'En attente d’examen',
            'approved' => 'En préparation',
            'issued' => 'Devis envoyé',
            'revision_requested' => 'Correction demandée',
            'accepted' => 'Accepté',
            'refused' => 'Refusé',
        ];
        $statusStyles = [
            'requested' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'approved' => 'bg-blue-50 text-blue-800 ring-blue-200',
            'issued' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'revision_requested' => 'bg-orange-50 text-orange-800 ring-orange-200',
            'accepted' => 'bg-violet-50 text-violet-800 ring-violet-200',
            'refused' => 'bg-rose-50 text-rose-800 ring-rose-200',
        ];
        $eventPresentation = [
            'requested' => ['Nouvelle demande reçue', 'inbox', 'bg-blue-50 text-blue-700'],
            'approved' => ['Demande prise en charge', 'clipboard-check', 'bg-emerald-50 text-emerald-700'],
            'refused' => ['Demande refusée', 'inbox', 'bg-rose-50 text-rose-700'],
            'document_uploaded' => ['PDF déposé', 'upload', 'bg-indigo-50 text-indigo-700'],
            'issued' => ['Devis envoyé à l’exposant', 'file-pdf', 'bg-emerald-50 text-emerald-700'],
            'revision_requested' => ['Correction demandée', 'clock', 'bg-amber-50 text-amber-700'],
            'accepted' => ['Devis accepté', 'clipboard-check', 'bg-violet-50 text-violet-700'],
            'finance_message' => ['Message ajouté à la conversation', 'inbox', 'bg-slate-100 text-slate-700'],
            'invoice_requested' => ['Nouvelle demande de facture', 'inbox', 'bg-blue-50 text-blue-700'],
            'invoice_approved' => ['Demande de facture prise en charge', 'clipboard-check', 'bg-indigo-50 text-indigo-700'],
            'invoice_refused' => ['Demande de facture refusée', 'inbox', 'bg-rose-50 text-rose-700'],
            'invoice_document_uploaded' => ['PDF de facture déposé', 'upload', 'bg-indigo-50 text-indigo-700'],
            'invoice_issued' => ['Facture envoyée à l’exposant', 'file-pdf', 'bg-emerald-50 text-emerald-700'],
            'payment_confirmed' => ['Paiement confirmé', 'clipboard-check', 'bg-emerald-50 text-emerald-700'],
            'payment_transfer_declared' => ['Virement déclaré par un Exposant', 'clock', 'bg-amber-50 text-amber-700'],
            'payment_transfer_not_found' => ['Virement non retrouvé', 'inbox', 'bg-rose-50 text-rose-700'],
        ];
        $metrics = [
            ['Total des demandes', $total, 'Tous les statuts', 'inbox', 'from-blue-50 to-white', 'text-blue-700'],
            ['En attente d’examen', $pending, 'À examiner par Finance', 'clock', 'from-amber-50 to-white', 'text-amber-700'],
            ['Devis en préparation', $approved, 'Prise en charge acceptée', 'clipboard-check', 'from-indigo-50 to-white', 'text-indigo-700'],
            ['Devis envoyés', $issued, 'Transmis aux exposants', 'file-pdf', 'from-emerald-50 to-white', 'text-emerald-700'],
        ];
    @endphp

    <div class="space-y-7 xl:space-y-8">
        <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#12345f] to-[#1e4f88] p-6 text-white shadow-lg shadow-blue-950/10 sm:p-8 xl:p-9">
            <div class="pointer-events-none absolute -right-12 -top-24 -z-10 size-72 rounded-full border-[36px] border-blue-300/[.08]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute bottom-0 right-1/4 -z-10 h-px w-1/3 bg-gradient-to-r from-transparent via-blue-300/40 to-transparent" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-extrabold uppercase tracking-[.2em] text-blue-200">Département Finance</p>
                    <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Vue globale</h1>
                    <p class="mt-2 text-lg font-semibold text-white">Bonjour, {{ $firstName }}</p>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100 sm:text-base">Suivez l’activité du département Finance et les demandes de devis des exposants.</p>
                    <a href="{{ route('finance.quotes.index') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-extrabold text-[#0F2347] shadow-sm transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-[#12345f]">
                        <x-admin.icon name="file-pdf" class="size-4"/> Ouvrir les demandes de devis
                    </a>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/[.07] p-4 text-sm backdrop-blur-sm sm:min-w-72 sm:p-5">
                    <p class="font-extrabold text-white">REFRIGAIR EXPO 2027</p>
                    <p class="mt-1 text-blue-100">Du 2 au 4 février 2027</p>
                    <p class="text-blue-100">Casablanca</p>
                </div>
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4" aria-label="Indicateurs Finance">
            @foreach ($metrics as [$label, $value, $description, $icon, $tint, $iconColor])
                <article class="rounded-2xl border border-slate-200/80 bg-gradient-to-br {{ $tint }} p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-slate-600">{{ $label }}</p>
                            <p class="mt-3 text-3xl font-black tracking-tight text-[#0F2347]">{{ number_format((int) $value, 0, ',', ' ') }}</p>
                        </div>
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white text-xl {{ $iconColor }} shadow-sm ring-1 ring-slate-200/70"><x-admin.icon :name="$icon" class="size-5"/></span>
                    </div>
                    <p class="mt-2 text-xs font-medium text-slate-500">{{ $description }}</p>
                </article>
            @endforeach
        </section>
        <section class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="invoice-dashboard-heading">
            <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-indigo-700">Suivi des factures</p><h2 id="invoice-dashboard-heading" class="mt-1 text-lg font-extrabold text-[#0F2347]">Demandes, émissions et règlements</h2></div><a href="{{ route('finance.invoices.index') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white hover:bg-indigo-700">Gérer les factures</a></div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">@foreach(['total' => 'Demandes de facture', 'requested' => 'À examiner', 'approved' => 'En préparation', 'unpaid' => 'À payer', 'paid' => 'Payées'] as $key => $label)<div class="rounded-xl bg-slate-50 p-4"><p class="text-xs font-bold text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-black text-[#0F2347]">{{ $invoiceCounts[$key] }}</p></div>@endforeach</div>
        </section>


<section class="grid gap-4 md:grid-cols-3">

    <a href="{{ route('finance.quotes.index', ['status' => 'requested']) }}"
       class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm font-semibold text-slate-600">
            Demandes à examiner
        </p>
        <p class="mt-2 text-3xl font-black text-amber-600">
            {{ $pending }}
        </p>
        <p class="mt-3 text-sm font-bold text-blue-700">
            Consulter →
        </p>
    </a>

    <a href="{{ route('finance.quotes.index', ['status' => 'approved']) }}"
       class="rounded-2xl border border-blue-200 bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm font-semibold text-slate-600">
            Devis en préparation
        </p>
        <p class="mt-2 text-3xl font-black text-blue-600">
            {{ $approved }}
        </p>
        <p class="mt-3 text-sm font-bold text-blue-700">
            Consulter →
        </p>
    </a>

    <a href="{{ route('finance.quotes.index', ['status' => 'revision_requested']) }}"
       class="rounded-2xl border border-orange-200 bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm font-semibold text-slate-600">
            Corrections demandées
        </p>
        <p class="mt-2 text-3xl font-black text-orange-600">
            {{ $statusBreakdown->firstWhere('key', 'revision_requested')['count'] ?? 0 }}
        </p>
        <p class="mt-3 text-sm font-bold text-blue-700">
            Consulter →
        </p>
    </a>

</section>


        <section class="grid gap-5 xl:grid-cols-2" aria-label="Analyse des demandes de devis">
            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700">Vue d’ensemble</p>
                        <h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Répartition par statut</h2>
                        <p class="mt-1 text-sm text-slate-500">Basée sur les demandes enregistrées</p>
                    </div>
                    <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="chart" class="size-5"/></span>
                </div>

                @if ($total > 0)
                    <div class="mt-6 grid items-center gap-6 sm:grid-cols-[minmax(150px,.8fr)_minmax(0,1.2fr)]">
                        <div class="mx-auto grid size-40 place-items-center rounded-full p-3 sm:size-44" style="{{ $donutStyle }}" role="img" aria-label="Diagramme en anneau répartissant {{ $total }} demandes par statut">
                            <div class="grid size-full place-items-center rounded-full bg-white text-center shadow-inner">
                                <div><p class="text-3xl font-black text-[#0F2347]">{{ number_format((int) $total, 0, ',', ' ') }}</p><p class="text-xs font-semibold text-slate-500">demandes</p></div>
                            </div>
                        </div>
                        <ul class="grid gap-2.5" aria-label="Légende des statuts">
                            @foreach ($statusBreakdown as $status)
                                <li class="flex items-center justify-between gap-3 text-sm">
                                    <span class="flex min-w-0 items-center gap-2.5 text-slate-600"><span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $status['color'] }}" aria-hidden="true"></span><span class="truncate">{{ $status['label'] }}</span></span>
                                    <span class="shrink-0 font-bold text-[#0F2347]">{{ $status['count'] }} <span class="font-medium text-slate-400">({{ number_format($status['percentage'], 1, ',', ' ') }} %)</span></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="mt-6 grid min-h-48 place-items-center rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center">
                        <div><span class="mx-auto grid size-11 place-items-center rounded-xl bg-white text-slate-400 shadow-sm"><x-admin.icon name="chart"/></span><p class="mt-3 font-bold text-slate-700">Aucune demande à analyser</p><p class="mt-1 text-sm text-slate-500">Le graphique apparaîtra dès la première demande.</p></div>
                    </div>
                @endif
            </article>

            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700">Tendance</p>
                        <h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Évolution des demandes</h2>
                        <p class="mt-1 text-sm text-slate-500">Demandes reçues par mois, sur les six derniers mois</p>
                    </div>
                    <span class="grid size-10 place-items-center rounded-xl bg-indigo-50 text-indigo-700"><x-admin.icon name="chart" class="size-5"/></span>
                </div>
                <div class="mt-6 grid grid-cols-3 gap-3 sm:grid-cols-6" role="img" aria-label="Histogramme du nombre de demandes créées chaque mois">
                    @foreach ($monthlyQuotes as $month)
                        <div class="flex min-w-0 flex-col items-center">
                            <span class="mb-2 text-xs font-extrabold text-slate-600">{{ $month['count'] }}</span>
                            <div class="flex h-36 w-full items-end justify-center rounded-t-lg bg-slate-50 px-2">
                                <div class="w-full max-w-9 rounded-t-md bg-gradient-to-t from-blue-700 to-blue-500 transition-all" style="height: {{ $month['height'] }}%" title="{{ $month['count'] }} demande(s) en {{ $month['label'] }}"></div>
                            </div>
                            <span class="mt-2 text-center text-[11px] font-semibold leading-4 text-slate-500">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                @if ((int) $monthlyQuotes->sum('count') === 0)
                    <p class="mt-3 text-center text-xs text-slate-500">Aucune demande reçue sur cette période.</p>
                @endif
            </article>
        </section>

        <section class="grid items-start gap-5 2xl:grid-cols-[minmax(0,1.65fr)_minmax(320px,.85fr)]">
            <div class="min-w-0 space-y-5">
            <article class="min-w-0 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700">Suivi opérationnel</p>
                        <h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Dernières demandes de devis</h2>
                    </div>
                    <a class="inline-flex w-fit items-center gap-2 rounded-lg px-3 py-2 text-sm font-bold text-blue-700 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500" href="{{ route('finance.quotes.index') }}">Voir toutes les demandes <span aria-hidden="true">→</span></a>
                </div>

                @if ($recentQuotes->isNotEmpty())
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[700px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-6 py-3.5 font-bold">Référence</th><th class="px-4 py-3.5 font-bold">Entreprise</th><th class="px-4 py-3.5 font-bold">Prestation</th><th class="px-4 py-3.5 font-bold">Date</th><th class="px-4 py-3.5 font-bold">Statut</th><th class="px-6 py-3.5 text-right font-bold">Action</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentQuotes as $quote)
                                    <tr class="transition hover:bg-slate-50/80">
                                        <td class="whitespace-nowrap px-6 py-4 font-bold text-[#0F2347]">{{ $quote->order->order_number }}</td>
                                        <td class="max-w-52 truncate px-4 py-4 font-semibold text-slate-700">{{ $quote->order->exhibitor->company_name }}</td>
                                        <td class="px-4 py-4 text-slate-600">{{ $quote->order->items->contains(fn ($item) => $item->slot_id !== null) ? 'Conférences & Lounge' : 'Équipements' }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $quote->created_at->format('d/m/Y') }}</td>
                                        <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $statusStyles[$quote->status->value] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">{{ $statusLabels[$quote->status->value] ?? $quote->status->value }}</span></td>
                                        <td class="px-6 py-4 text-right"><a class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-bold text-blue-700 hover:bg-blue-50" href="{{ route('finance.quotes.show', $quote) }}">Consulter <span aria-hidden="true">↗</span></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($recentQuotes as $quote)
                            <a href="{{ route('finance.quotes.show', $quote) }}" class="block space-y-3 p-5 transition hover:bg-slate-50">
                                <div class="flex items-start justify-between gap-3"><span class="font-extrabold text-[#0F2347]">{{ $quote->order->order_number }}</span><span class="inline-flex max-w-40 rounded-full px-2.5 py-1 text-right text-xs font-bold ring-1 ring-inset {{ $statusStyles[$quote->status->value] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">{{ $statusLabels[$quote->status->value] ?? $quote->status->value }}</span></div>
                                <p class="font-semibold text-slate-700">{{ $quote->order->exhibitor->company_name }}</p>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500"><span>{{ $quote->order->items->contains(fn ($item) => $item->slot_id !== null) ? 'Conférences & Lounge' : 'Équipements' }}</span><span aria-hidden="true">·</span><time datetime="{{ $quote->created_at->toIso8601String() }}">{{ $quote->created_at->format('d/m/Y') }}</time><span class="font-bold text-blue-700">Consulter →</span></div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="grid min-h-48 place-items-center p-7 text-center"><div><span class="mx-auto grid size-11 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="inbox"/></span><p class="mt-3 font-bold text-slate-700">Aucune demande de devis pour le moment</p><p class="mt-1 text-sm text-slate-500">Les nouvelles demandes apparaîtront ici.</p></div></div>
                @endif
            </article>

            <section aria-labelledby="finance-shortcuts-title">
                <div class="mb-3"><p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700">Navigation</p><h2 id="finance-shortcuts-title" class="mt-1 text-lg font-extrabold text-[#0F2347]">Accès rapides</h2></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('finance.quotes.index') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-blue-200 hover:shadow-md"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="file-pdf"/></span><span class="min-w-0"><span class="block text-sm font-bold text-[#0F2347]">Demandes de devis</span><span class="mt-0.5 block text-xs text-slate-500">Consulter la liste complète</span></span><span class="ml-auto text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-blue-700" aria-hidden="true">→</span></a>
                    <a href="{{ route('finance.quotes.index', ['status' => 'approved']) }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-700"><x-admin.icon name="clipboard-check"/></span><span class="min-w-0"><span class="block text-sm font-bold text-[#0F2347]">Devis en préparation</span><span class="mt-0.5 block text-xs text-slate-500">{{ $approved }} demande(s)</span></span><span class="ml-auto text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-indigo-700" aria-hidden="true">→</span></a>
                    <a href="{{ route('finance.quotes.index', ['status' => 'revision_requested']) }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-amber-200 hover:shadow-md"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-700"><x-admin.icon name="clock"/></span><span class="min-w-0"><span class="block text-sm font-bold text-[#0F2347]">Corrections demandées</span><span class="mt-0.5 block text-xs text-slate-500">{{ $statusBreakdown->firstWhere('key', 'revision_requested')['count'] }} demande(s)</span></span><span class="ml-auto text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-amber-700" aria-hidden="true">→</span></a>
                    <a href="{{ route('finance.notifications.index') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-emerald-200 hover:shadow-md"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><x-admin.icon name="bell"/></span><span class="min-w-0"><span class="block text-sm font-bold text-[#0F2347]">Notifications</span><span class="mt-0.5 block text-xs text-slate-500">Ouvrir le centre de notifications</span></span><span class="ml-auto text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-emerald-700" aria-hidden="true">→</span></a>
                </div>
            </section>
            </div>

            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700">Journal du module</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Activité récente</h2></div>
                    <span class="grid size-10 place-items-center rounded-xl bg-slate-100 text-slate-700"><x-admin.icon name="clock" class="size-5"/></span>
                </div>
                @if ($recentEvents->isNotEmpty())
                    <ol class="mt-5 space-y-0">
                        @foreach ($recentEvents as $event)
                            @php($presentation = $eventPresentation[$event['event']] ?? ['Activité enregistrée', 'inbox', 'bg-slate-100 text-slate-700'])
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                                @if (! $loop->last)<span class="absolute bottom-0 left-5 top-11 w-px bg-slate-200" aria-hidden="true"></span>@endif
                                <span class="relative z-10 grid size-10 shrink-0 place-items-center rounded-xl {{ $presentation[2] }}"><x-admin.icon :name="$presentation[1]" class="size-4"/></span>
                                <div class="min-w-0 flex-1 pt-0.5">
                                    <p class="text-sm font-bold leading-5 text-[#0F2347]">{{ $presentation[0] }}</p>
                                    <p class="mt-1 truncate text-xs text-slate-600">{{ $event['company'] ?? 'Entreprise indisponible' }} <span class="text-slate-300">·</span> {{ $event['reference'] ?? 'Demande indisponible' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $event['actor'] ?? 'Système' }} <span class="px-1 text-slate-300">·</span> <time datetime="{{ $event['created_at']?->toIso8601String() }}">{{ $event['created_at']?->format('d/m/Y à H:i') ?? 'Date indisponible' }}</time></p>
                                    @if ($event['reason'])<p class="mt-2 line-clamp-2 text-xs leading-5 text-slate-500">{{ $event['reason'] }}</p>@endif
                                    @if ($event['document_version'])<p class="mt-1 text-xs font-semibold text-indigo-700">Version {{ $event['document_version'] }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-5 text-center"><p class="text-sm font-semibold text-slate-600">Aucune activité enregistrée</p><p class="mt-1 text-xs text-slate-500">Les décisions et transmissions apparaîtront ici.</p></div>
                @endif
            </article>
        </section>

    </div>
</x-finance.layout>
