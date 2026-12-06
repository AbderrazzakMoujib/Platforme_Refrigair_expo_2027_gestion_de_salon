
<x-finance.layout :user="$user" title="Messagerie">

    @php
        $statusLabels = [
            'requested' => 'En attente',
            'approved' => 'En préparation',
            'issued' => 'Devis envoyé',
            'revision_requested' => 'Correction demandée',
            'accepted' => 'Devis accepté',
            'refused' => 'Demande refusée',
        ];

        $statusColors = [
            'requested' => 'bg-amber-100 text-amber-800',
            'approved' => 'bg-blue-100 text-blue-800',
            'issued' => 'bg-emerald-100 text-emerald-800',
            'revision_requested' => 'bg-orange-100 text-orange-800',
            'accepted' => 'bg-violet-100 text-violet-800',
            'refused' => 'bg-rose-100 text-rose-800',
        ];
    @endphp

    <div class="space-y-5">

        {{-- HEADER --}}
        <header class="flex items-center gap-4">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-blue-100 text-blue-700">
                <x-admin.icon name="inbox" class="size-7"/>
            </span>

            <div>
                <h1 class="text-2xl font-black text-[#0F2347] sm:text-3xl">
                    Messagerie – Finance
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Échangez avec les exposants concernant leurs devis.
                </p>
            </div>
        </header>

        @if (session('status'))
            <div role="status"
                 class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert"
                 class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid min-h-[680px] gap-4 xl:grid-cols-[370px_minmax(0,1fr)]">

            {{-- LEFT: CONVERSATIONS --}}
            <aside class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="space-y-4 border-b border-slate-100 p-4">

                    <form method="GET"
                          action="{{ route('finance.messages.index') }}"
                          class="flex gap-2">

                        <input type="hidden" name="filter" value="{{ $filter }}">

                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Rechercher une entreprise ou un devis..."
                            aria-label="Rechercher une conversation"
                            class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"
                        >

                        <button
                            type="submit"
                            class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-700"
                            aria-label="Lancer la recherche"
                        >
                            <x-admin.icon name="search" class="size-5"/>
                        </button>

                    </form>

                    <div class="grid grid-cols-2 gap-2">

                        <a href="{{ route('finance.messages.index', ['search' => $search]) }}"
                           @class([
                               'rounded-xl px-3 py-2.5 text-center text-sm font-bold transition',
                               'bg-blue-600 text-white' => $filter === 'all',
                               'bg-slate-100 text-slate-700 hover:bg-blue-50' => $filter !== 'all',
                           ])>
                            Toutes
                        </a>

                        <a href="{{ route('finance.messages.index', ['filter' => 'unread', 'search' => $search]) }}"
                           @class([
                               'rounded-xl px-3 py-2.5 text-center text-sm font-bold transition',
                               'bg-blue-600 text-white' => $filter === 'unread',
                               'bg-slate-100 text-slate-700 hover:bg-blue-50' => $filter !== 'unread',
                           ])>
                            Non lues ({{ $unreadTotal }})
                        </a>
                    </div>

                </div>

                {{-- CONVERSATION LIST --}}
                <div class="max-h-[650px] flex-1 overflow-y-auto">

                    @forelse ($conversations as $conversation)

                        @php
                            $company = $conversation->order?->exhibitor;
                            $companyName = $company?->company_name ?? 'Entreprise';
                            $logo = $company?->logo_url;
                            $initials = $company?->initials ?? 'EX';
                            $lastMessage = $conversation->messages->first();
                            $unread = (int) ($unreadByQuote[$conversation->id] ?? 0);
                            $active = $selectedQuote?->id === $conversation->id;
                        @endphp

                        <a href="{{ route('finance.messages.show', $conversation) }}"
                           @class([
                               'flex gap-3 border-b border-slate-100 px-4 py-4 transition hover:bg-blue-50',
                               'border-l-4 border-l-blue-600 bg-blue-50' => $active,
                               'border-l-4 border-l-transparent' => ! $active,
                           ])>

                            <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-full border border-slate-200 bg-white shadow-sm">

                                @if ($logo)
                                    <img
                                        src="{{ $logo }}"
                                        alt="Logo {{ $companyName }}"
                                        class="size-full object-contain p-1.5"
                                        loading="lazy"
                                    >
                                @else
                                    <span class="text-base font-black text-blue-700">
                                        {{ $initials }}
                                    </span>
                                @endif

                            </div>

                            <div class="min-w-0 flex-1">

                                <div class="flex items-start justify-between gap-2">

                                    <h3 class="truncate text-sm font-extrabold text-[#0F2347]">
                                        {{ $companyName }}
                                    </h3>

                                    <span class="shrink-0 text-[11px] text-slate-500">
                                        {{ $lastMessage?->created_at?->format('d/m H:i') }}
                                    </span>

                                </div>

                                <p class="mt-1 truncate text-xs font-semibold text-slate-600">
                                    Devis N° {{ $conversation->order?->order_number ?? $conversation->id }}
                                </p>

                                <div class="mt-2 flex items-center gap-2">

                                    <p class="min-w-0 flex-1 truncate text-xs text-slate-500">
                                        {{ $lastMessage?->body ?? 'Conversation' }}
                                    </p>

                                    @if ($unread > 0)
                                        <span class="grid min-w-6 shrink-0 place-items-center rounded-full bg-blue-600 px-1.5 py-1 text-xs font-bold text-white">
                                            {{ $unread }}
                                        </span>
                                    @endif

                                </div>

                            </div>

                        </a>

                    @empty

                        <div class="px-6 py-16 text-center">

                            <span class="mx-auto grid size-14 place-items-center rounded-full bg-blue-50 text-blue-600">
                                <x-admin.icon name="inbox" class="size-6"/>
                            </span>

                            <h3 class="mt-4 font-bold text-[#0F2347]">
                                Aucune conversation
                            </h3>

                            <p class="mt-2 text-sm text-slate-500">
                                Aucun échange ne correspond à votre recherche.
                            </p>

                            <a href="{{ route('finance.messages.index') }}"
                               class="mt-4 inline-block text-sm font-bold text-blue-700 hover:underline">
                                Réinitialiser
                            </a>

                        </div>

                    @endforelse

                </div>

                @if ($conversations->hasPages())
                    <div class="border-t border-slate-100 p-4">
                        {{ $conversations->links() }}
                    </div>
                @endif

            </aside>

            {{-- RIGHT: CHAT --}}
            <section class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                @if ($selectedQuote)

                    @php
                        $selectedCompany = $selectedQuote->order?->exhibitor;
                        $selectedName = $selectedCompany?->company_name ?? 'Entreprise';
                        $selectedLogo = $selectedCompany?->logo_url;
                        $selectedInitials = $selectedCompany?->initials ?? 'EX';
                        $status = $selectedQuote->status->value;
                        $unreadSelected = (int) ($unreadByQuote[$selectedQuote->id] ?? 0);
                    @endphp

                    {{-- CHAT HEADER --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">

                        <div class="flex min-w-0 items-center gap-3">

                            <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-white">

                                @if ($selectedLogo)
                                    <img
                                        src="{{ $selectedLogo }}"
                                        alt="Logo {{ $selectedName }}"
                                        class="size-full object-contain p-1"
                                    >
                                @else
                                    <span class="font-black text-blue-700">
                                        {{ $selectedInitials }}
                                    </span>
                                @endif

                            </div>

                            <div class="min-w-0">

                                <h2 class="truncate text-lg font-black text-[#0F2347]">
                                    {{ $selectedName }}
                                </h2>

                                <p class="mt-1 text-xs font-semibold text-slate-600">
                                    Devis N° {{ $selectedQuote->order?->order_number ?? $selectedQuote->id }}
                                </p>

                            </div>

                        </div>

                        <span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $statusColors[$status] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $statusLabels[$status] ?? $status }}
                        </span>

                    </div>

                    {{-- DEVIS DETAILS --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-3">

                        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">

                            <span>
                                Réf. :
                                <strong>{{ $selectedQuote->order?->order_number }}</strong>
                            </span>

                            <span>
                                Créé le :
                                <strong>{{ $selectedQuote->created_at->format('d/m/Y') }}</strong>
                            </span>

                            @if ($selectedQuote->amount_ht !== null)
                                <span>
                                    Montant :
                                    <strong>
                                        {{ number_format((float) $selectedQuote->amount_ht, 2, ',', ' ') }}
                                        {{ $selectedQuote->currency ?? 'EUR' }} HT
                                    </strong>
                                </span>
                            @endif

                        </div>

                        <a href="{{ route('finance.quotes.show', $selectedQuote) }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50">

                            <x-admin.icon name="external-link" class="size-4"/>
                            Voir le devis
                        </a>

                    </div>

                    @if ($unreadSelected > 0)
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-blue-100 bg-blue-50 px-5 py-2.5">

                            <p class="text-xs font-semibold text-blue-800">
                                {{ $unreadSelected }} notification(s) non lue(s)
                            </p>

                            <form method="POST"
                                  action="{{ route('finance.messages.read', $selectedQuote) }}">
                                @csrf

                                <button type="submit"
                                        class="text-xs font-bold text-blue-700 hover:underline">
                                    Marquer comme lue
                                </button>
                            </form>

                        </div>
                    @endif

                    {{-- MESSAGES --}}
                    <div id="chat-messages"
                         class="max-h-[600px] min-h-[380px] flex-1 space-y-5 overflow-y-auto bg-[#FAFBFE] p-5 sm:p-6">

                        @forelse ($selectedQuote->messages as $message)

                            @php
                                $mine = $message->sender_id !== $selectedCompany?->user_id;
                            @endphp

                            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">

                                <div class="flex max-w-[90%] items-end gap-2 sm:max-w-[80%] {{ $mine ? 'flex-row-reverse' : '' }}">

                                    @if ($mine)
                                        <x-profile-avatar
                                            :user="$user"
                                            class="size-9 shrink-0 border border-slate-200 text-xs"
                                        />
                                    @else
                                        <div class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-full border border-slate-200 bg-white">

                                            @if ($selectedLogo)
                                                <img src="{{ $selectedLogo }}"
                                                     alt=""
                                                     class="size-full object-contain p-1">
                                            @else
                                                <span class="text-xs font-black text-blue-700">
                                                    {{ $selectedInitials }}
                                                </span>
                                            @endif

                                        </div>
                                    @endif

                                    <div @class([
                                        'rounded-2xl px-4 py-3 shadow-sm',
                                        'rounded-br-md bg-blue-100 text-[#0F2347]' => $mine,
                                        'rounded-bl-md border border-slate-200 bg-white text-slate-800' => ! $mine,
                                    ])>

                                        <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">

                                            <span class="font-extrabold">
                                                {{ $mine ? 'Finance' : $selectedName }}
                                            </span>

                                            <time datetime="{{ $message->created_at->toIso8601String() }}"
                                                  class="text-slate-500">
                                                {{ $message->created_at->format('d/m/Y H:i') }}
                                            </time>

                                        </div>

                                        <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->body }}</p>

                                    </div>

                                </div>

                            </div>

                        @empty

                            <div class="flex h-full flex-col items-center justify-center py-16 text-center">

                                <span class="grid size-14 place-items-center rounded-full bg-blue-100 text-blue-700">
                                    <x-admin.icon name="inbox" class="size-6"/>
                                </span>

                                <h3 class="mt-4 font-bold text-[#0F2347]">
                                    Commencez la conversation
                                </h3>

                                <p class="mt-2 text-sm text-slate-500">
                                    Envoyez votre premier message à l'exposant.
                                </p>

                            </div>

                        @endforelse

                    </div>

                    {{-- COMPOSER --}}
                    <form method="POST"
                          action="{{ route('finance.messages.send', $selectedQuote) }}"
                          class="border-t border-slate-200 bg-white p-4 sm:p-5">

                        @csrf

                        <label for="message-body"
                               class="sr-only">
                            Écrire un message
                        </label>

                        <div class="flex items-end gap-3">

                            <textarea
                                id="message-body"
                                name="body"
                                rows="2"
                                required
                                maxlength="5000"
                                placeholder="Écrivez votre message..."
                                class="min-w-0 flex-1 resize-y rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"
                            >{{ old('body') }}</textarea>

                            <button
                                type="submit"
                                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white hover:bg-blue-700"
                            >
                                <x-admin.icon name="send" class="size-4"/>
                                <span class="hidden sm:inline">Envoyer</span>
                            </button>

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Votre message sera transmis à l'exposant associé à ce devis.
                        </p>

                    </form>

                @else

                    <div class="flex min-h-[600px] flex-1 flex-col items-center justify-center p-8 text-center">

                        <span class="grid size-20 place-items-center rounded-3xl bg-blue-50 text-blue-700">
                            <x-admin.icon name="inbox" class="size-10"/>
                        </span>

                        <h2 class="mt-5 text-xl font-black text-[#0F2347]">
                            Bienvenue dans la messagerie
                        </h2>

                        <p class="mt-2 max-w-sm text-sm leading-6 text-slate-500">
                            Sélectionnez une conversation pour consulter les messages échangés avec un exposant.
                        </p>

                    </div>

                @endif

            </section>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chat = document.getElementById('chat-messages');

            if (chat) {
                chat.scrollTop = chat.scrollHeight;
            }
        });
    </script>

</x-finance.layout>
