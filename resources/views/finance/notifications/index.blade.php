
<x-finance.layout :user="$user" title="Notifications">
    @php
        $tabs = [
            ['all', 'Toutes', 'layers'],
            ['unread', 'Non lues', 'bell'],
            ['demandes', 'Demandes', 'inbox'],
            ['devis', 'Devis', 'file-pdf'],
            ['factures', 'Factures', 'file-pdf'],
            ['messages', 'Messages', 'message-square'],
        ];

        $types = [
            'quote_requested' => [
                'Nouvelle demande de devis',
                'file-pdf',
                'bg-blue-50 text-blue-700',
            ],
            'quote_approved' => [
                'Demande prise en charge',
                'clipboard-check',
                'bg-blue-50 text-blue-700',
            ],
            'quote_refused' => [
                'Demande refusée',
                'x-circle',
                'bg-rose-50 text-rose-700',
            ],
            'quote_issued' => [
                'Devis envoyé',
                'file-pdf',
                'bg-indigo-50 text-indigo-700',
            ],
            'quote_accepted' => [
                'Devis accepté',
                'check-circle',
                'bg-emerald-50 text-emerald-700',
            ],
            'quote_revision_requested' => [
                'Correction demandée',
                'edit',
                'bg-orange-50 text-orange-700',
            ],
            'quote_message' => [
                'Nouveau message',
                'message-square',
                'bg-blue-50 text-blue-700',
            ],
            'invoice_requested' => ['Demande de facture', 'file-pdf', 'bg-indigo-50 text-indigo-700'],
            'invoice_approved' => ['Montants de facture validés', 'check-circle', 'bg-blue-50 text-blue-700'],
            'invoice_refused' => ['Demande de facture refusée', 'x-circle', 'bg-rose-50 text-rose-700'],
            'invoice_issued' => ['Facture officielle envoyée', 'file-pdf', 'bg-emerald-50 text-emerald-700'],
            'invoice_payment_confirmed' => ['Paiement de facture confirmé', 'check-circle', 'bg-emerald-50 text-emerald-700'],
        ];

        $groups = $notifications->getCollection()
            ->groupBy(function ($notification) {
                $date = $notification->created_at;

                if ($date->isToday()) {
                    return "Aujourd'hui";
                }

                if ($date->isYesterday()) {
                    return 'Hier';
                }

                return 'Plus anciennes';
            });
    @endphp

    <div class="space-y-6">

        {{-- EN-TÊTE --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="flex items-center gap-4">
                <div class="grid size-14 shrink-0 place-items-center rounded-2xl bg-blue-100 text-blue-700">
                    <x-admin.icon name="bell" class="size-7"/>
                </div>

                <div>
                    <h1 class="text-2xl font-black tracking-tight text-[#0F2347] sm:text-3xl">
                        Notifications – Finance
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Suivez les dernières activités liées aux demandes de devis.
                    </p>
                </div>
            </div>

        </header>

        {{-- FILTRES --}}
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">

            <nav class="flex flex-wrap items-center gap-2" aria-label="Filtres des notifications">

                @foreach ($tabs as [$key, $label, $icon])
                    @php
                        $active = $filter === $key;
                    @endphp

                    <a
                        href="{{ route('finance.notifications.index', ['filter' => $key]) }}"
                        @class([
                            'inline-flex items-center gap-2 rounded-xl border px-4 py-3 text-sm font-bold transition',
                            'border-blue-200 bg-blue-50 text-blue-800 shadow-sm' => $active,
                            'border-slate-200 bg-white text-slate-700 hover:border-blue-200 hover:bg-blue-50/50' => ! $active,
                        ])
                        @if ($active) aria-current="page" @endif
                    >
                        <x-admin.icon :name="$icon" class="size-4"/>

                        {{ $label }}

                        <span
                            @class([
                                'rounded-full px-2 py-0.5 text-xs font-extrabold',
                                'bg-blue-100 text-blue-800' => $active,
                                'bg-slate-100 text-slate-600' => ! $active,
                            ])
                        >
                            {{ $counts[$key] ?? 0 }}
                        </span>
                    </a>
                @endforeach

            </nav>

            {{-- TOUT MARQUER COMME LU --}}
            @if (($counts['unread'] ?? 0) > 0)
                <form
                    method="POST"
                    action="{{ route('finance.notifications.read-all') }}"
                    class="shrink-0"
                >
                    @csrf

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-blue-200 bg-white px-4 py-3 text-sm font-bold text-blue-700 transition hover:bg-blue-50 sm:w-auto"
                    >
                        <x-admin.icon name="check" class="size-4"/>
                        Tout marquer comme lu
                    </button>
                </form>
            @endif

        </div>

        {{-- MESSAGE DE CONFIRMATION --}}
        @if (session('status'))
            <div
                role="status"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800"
            >
                {{ session('status') }}
            </div>
        @endif

        {{-- LISTE --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">

            @forelse ($groups as $groupTitle => $items)

                <div class="{{ ! $loop->first ? 'mt-7' : '' }}">

                    {{-- TITRE DU GROUPE --}}
                    <h2 class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-extrabold text-[#0F2347]">
                        {{ $groupTitle }}
                    </h2>

                    {{-- NOTIFICATIONS --}}
                    <div class="mt-2 divide-y divide-slate-100">

                        @foreach ($items as $notification)
                            @php
                                $data = $notification->data ?? [];

                                $type = $data['type'] ?? '';

                                $presentation = $types[$type] ?? [
                                    'Notification',
                                    'bell',
                                    'bg-slate-100 text-slate-600',
                                ];

                                $unread = is_null($notification->read_at);

                                $date = $notification->created_at;
                            @endphp

                            <form
                                method="POST"
                                action="{{ route('finance.notifications.open', $notification->id) }}"
                            >
                                @csrf

                                <div
                                    @class([
                                        'flex flex-col gap-4 rounded-xl px-4 py-4 transition sm:flex-row sm:items-center',
                                        'bg-blue-50/60' => $unread,
                                        'bg-white' => ! $unread,
                                    ])
                                >
                                    {{-- INDICATEUR --}}
                                    <div class="flex min-w-0 flex-1 items-start gap-3 sm:items-center">

                                        @if ($unread)
                                            <span
                                                class="mt-5 size-2.5 shrink-0 rounded-full bg-blue-600 sm:mt-0"
                                                title="Non lue"
                                                aria-label="Non lue"
                                            ></span>
                                        @else
                                            <span
                                                class="mt-5 size-2.5 shrink-0 rounded-full bg-transparent sm:mt-0"
                                                aria-hidden="true"
                                            ></span>
                                        @endif

                                        {{-- ICÔNE --}}
                                        <span
                                            class="grid size-12 shrink-0 place-items-center rounded-xl {{ $presentation[2] }}"
                                        >
                                            <x-admin.icon
                                                :name="$presentation[1]"
                                                class="size-5"
                                            />
                                        </span>

                                        {{-- CONTENU --}}
                                        <div class="min-w-0 flex-1">

                                            <h3 class="text-sm font-extrabold text-[#0F2347] sm:text-base">
                                                {{ $presentation[0] }}
                                            </h3>

                                            <p class="mt-1 break-words text-sm leading-6 text-slate-600">
                                                {{ $data['message'] ?? '' }}
                                            </p>

                                            @if (! $unread)
                                                <span class="mt-1 inline-block text-xs font-medium text-slate-400">
                                                    Lue
                                                </span>
                                            @endif

                                        </div>
                                    </div>

                                    {{-- DATE ET ACTION --}}
                                    <div class="flex shrink-0 items-center justify-between gap-3 pl-8 sm:justify-end sm:pl-0">

                                        <time
                                            datetime="{{ $date->toIso8601String() }}"
                                            class="whitespace-nowrap text-xs font-medium text-slate-500"
                                        >
                                            @if ($date->isToday())
                                                {{ $date->diffForHumans() }}
                                            @elseif ($date->isYesterday())
                                                Hier à {{ $date->format('H:i') }}
                                            @else
                                                {{ $date->format('d/m/Y à H:i') }}
                                            @endif
                                        </time>

                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-[#0F2347] shadow-sm transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        >
                                            <x-admin.icon
                                                name="external-link"
                                                class="size-4"
                                            />
                                            Consulter
                                        </button>

                                    </div>
                                </div>
                            </form>

                        @endforeach

                    </div>
                </div>

            @empty

                {{-- AUCUNE NOTIFICATION --}}
                <div class="flex min-h-64 flex-col items-center justify-center p-6 text-center">

                    <span class="grid size-16 place-items-center rounded-2xl bg-blue-50 text-blue-600">
                        <x-admin.icon name="bell" class="size-8"/>
                    </span>

                    <h2 class="mt-4 text-lg font-extrabold text-[#0F2347]">
                        Aucune notification
                    </h2>

                    <p class="mt-2 max-w-sm text-sm text-slate-500">
                        @if ($filter === 'unread')
                            Vous n'avez aucune notification non lue.
                        @else
                            Aucune notification ne correspond à ce filtre.
                        @endif
                    </p>

                    @if ($filter !== 'all')
                        <a
                            href="{{ route('finance.notifications.index') }}"
                            class="mt-4 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700"
                        >
                            Voir toutes les notifications
                        </a>
                    @endif

                </div>

            @endforelse

            {{-- PAGINATION --}}
            @if ($notifications->hasPages())
                <div class="mt-6 border-t border-slate-100 pt-5">
                    {{ $notifications->onEachSide(1)->links() }}
                </div>
            @endif

        </section>

    </div>
</x-finance.layout>
