
<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">

    @php
        $statusLabels = [
            'requested' => 'En attente',
            'approved' => 'En préparation',
            'issued' => 'Devis envoyé',
            'revision_requested' => 'Correction demandée',
            'accepted' => 'Devis accepté',
            'refused' => 'Refusé',
        ];

        $statusColors = [
            'requested' => 'bg-amber-100 text-amber-800',
            'approved' => 'bg-blue-100 text-blue-800',
            'issued' => 'bg-emerald-100 text-emerald-800',
            'revision_requested' => 'bg-orange-100 text-orange-800',
            'accepted' => 'bg-violet-100 text-violet-800',
            'refused' => 'bg-rose-100 text-rose-800',
        ];

        $companyLogo = $exhibitor->logo_url;
    @endphp

    <div class="space-y-5">

        {{-- HEADER --}}
        <header class="flex items-center gap-4">

            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-blue-100 text-blue-700">
                <svg class="size-7" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-8.5A8.5 8.5 0 1 1 21 11.5Z"/>
                    <path d="M7 10h10M7 14h7"/>
                </svg>
            </span>

            <div>
                <h1 class="text-2xl font-black text-[#0F2347] sm:text-3xl">
                    Messagerie
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Échangez avec nos équipes Commerciale et Finance.
                </p>
            </div>

        </header>

        @if (session('status'))
            <div role="status"
                 class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert"
                 class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- CHOIX DU SERVICE --}}
        <div class="grid gap-3 sm:grid-cols-2">

            <a href="{{ route('exhibitor.support.index') }}"
               class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-blue-300 hover:bg-blue-50">

                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700">
                    <svg class="size-8" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 14v-3a8 8 0 0 1 16 0v3"/>
                        <rect x="2" y="12" width="4" height="7" rx="2"/>
                        <rect x="18" y="12" width="4" height="7" rx="2"/>
                        <path d="M20 19c0 2-2 3-5 3h-3"/>
                    </svg>
                </span>

                <span>
                    <strong class="block text-base text-[#0F2347]">
                        Commercial
                    </strong>

                    <span class="mt-1 block text-xs text-slate-500">
                        Support commercial & accompagnement
                    </span>
                </span>

            </a>

            <div class="flex items-center gap-4 rounded-2xl border-2 border-blue-600 bg-blue-50 p-4">

                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-white text-blue-700">
                    <svg class="size-8" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="1.8">
                        <ellipse cx="12" cy="6" rx="8" ry="3"/>
                        <path d="M4 6v5c0 1.7 3.6 3 8 3s8-1.3 8-3V6"/>
                        <path d="M4 11v5c0 1.7 3.6 3 8 3s8-1.3 8-3v-5"/>
                    </svg>
                </span>

                <span>
                    <strong class="block text-base text-blue-900">
                        Finance
                    </strong>

                    <span class="mt-1 block text-xs text-slate-600">
                        Devis, facturation & aspects financiers
                    </span>
                </span>

            </div>

        </div>

        {{-- CHAT --}}
        <div class="grid min-h-[660px] gap-4 xl:grid-cols-[340px_minmax(0,1fr)]">

            {{-- LISTE DEVIS --}}
            <aside class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 p-4">

                    <h2 class="mb-4 text-base font-extrabold text-[#0F2347]">
                        Conversations – Finance
                    </h2>

                    <form method="GET"
                          action="{{ route('exhibitor.messages.index') }}"
                          class="flex gap-2">

                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Rechercher un devis..."
                            aria-label="Rechercher un devis"
                            class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"
                        >

                        <button type="submit"
                                aria-label="Rechercher"
                                class="rounded-xl bg-blue-600 px-4 text-white hover:bg-blue-700">

                            <svg class="size-5" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-4-4"/>
                            </svg>

                        </button>

                    </form>

                </div>

                <div class="max-h-[610px] flex-1 overflow-y-auto">

                    @forelse ($quotes as $conversation)

                        @php
                            $active = $selectedQuote?->id === $conversation->id;
                            $lastMessage = $conversation->messages->first();
                            $ref = $conversation->order?->order_number ?? ('#' . $conversation->id);
                        @endphp

                        <a href="{{ route('exhibitor.messages.index', ['quote' => $conversation->id, 'search' => $search]) }}"
                           @class([
                               'flex gap-3 border-b border-slate-100 px-4 py-4 transition hover:bg-blue-50',
                               'border-l-4 border-l-blue-600 bg-blue-50' => $active,
                               'border-l-4 border-l-transparent' => ! $active,
                           ])>

                            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-700">
                                <x-admin.icon name="file-pdf" class="size-6"/>
                            </span>

                            <span class="min-w-0 flex-1">

                                <strong class="block truncate text-sm text-[#0F2347]">
                                    Devis {{ $ref }}
                                </strong>

                                <span class="mt-1 block truncate text-xs text-slate-500">
                                    {{ $lastMessage?->body ?? 'Écrire au service Finance' }}
                                </span>

                                <span class="mt-2 block text-[11px] text-slate-400">
                                    {{ $lastMessage?->created_at?->format('d/m/Y H:i') ?? $conversation->created_at->format('d/m/Y') }}
                                </span>

                            </span>

                        </a>

                    @empty

                        <div class="p-8 text-center">
                            <p class="text-sm font-bold text-slate-700">
                                Aucun devis trouvé
                            </p>

                            <p class="mt-2 text-xs text-slate-500">
                                Créez une demande de devis pour contacter Finance.
                            </p>

                            <a href="{{ route('exhibitor.quotes.index') }}"
                               class="mt-4 inline-block text-sm font-bold text-blue-700 hover:underline">
                                Mes devis
                            </a>
                        </div>

                    @endforelse

                </div>

                @if ($quotes->hasPages())
                    <div class="border-t border-slate-100 p-4">
                        {{ $quotes->links() }}
                    </div>
                @endif

            </aside>

            {{-- CONVERSATION --}}
            <section class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                @if ($selectedQuote)

                    @php
                        $quoteStatus = $selectedQuote->status->value;
                        $quoteRef = $selectedQuote->order?->order_number ?? ('#' . $selectedQuote->id);
                    @endphp

                    {{-- CONVERSATION HEADER --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">

                        <div class="flex min-w-0 items-center gap-3">

                            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-700">
                                <x-admin.icon name="file-pdf" class="size-6"/>
                            </span>

                            <div class="min-w-0">

                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-extrabold text-[#0F2347]">
                                        Devis {{ $quoteRef }}
                                    </h2>

                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $statusColors[$quoteStatus] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $statusLabels[$quoteStatus] ?? $quoteStatus }}
                                    </span>
                                </div>

                                <p class="mt-1 text-xs text-slate-500">
                                    Échange avec le service Finance
                                </p>

                            </div>
                        </div>

                        <a href="{{ route('exhibitor.quotes.index') }}"
                           class="rounded-xl border border-blue-200 px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50">
                            Voir mes devis
                        </a>

                    </div>

                    {{-- MESSAGES --}}
                    <div id="finance-chat-scroll"
                         class="max-h-[600px] min-h-[380px] flex-1 space-y-5 overflow-y-auto bg-[#FAFBFE] p-5">

                        @forelse ($selectedQuote->messages as $message)

                            @php
                                $isMine = (int) $message->sender_id === (int) $user->id;
                            @endphp

                            <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">

                                <div class="flex max-w-[90%] items-end gap-2 sm:max-w-[80%] {{ $isMine ? 'flex-row-reverse' : '' }}">

                                    {{-- AVATAR --}}
                                    <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full border border-slate-200 bg-white">

                                        @if ($isMine && $companyLogo)
                                            <img
                                                src="{{ $companyLogo }}"
                                                alt="Logo {{ $exhibitor->company_name }}"
                                                class="size-full object-contain p-1"
                                            >
                                        @elseif ($isMine)
                                            <span class="text-xs font-extrabold text-blue-700">
                                                {{ $exhibitor->initials }}
                                            </span>
                                        @else
                                            <svg class="size-6 text-blue-700"
                                                 viewBox="0 0 24 24"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.8">
                                                <ellipse cx="12" cy="7" rx="7" ry="3"/>
                                                <path d="M5 7v5c0 1.7 3.1 3 7 3s7-1.3 7-3V7"/>
                                                <path d="M5 12v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"/>
                                            </svg>
                                        @endif

                                    </span>

                                    {{-- BUBBLE --}}
                                    <div @class([
                                        'rounded-2xl px-4 py-3 shadow-sm',
                                        'rounded-br-md bg-blue-100 text-[#0F2347]' => $isMine,
                                        'rounded-bl-md border border-slate-200 bg-white text-slate-800' => ! $isMine,
                                    ])>

                                        <div class="mb-2 flex flex-wrap items-center gap-2">

                                            <strong class="text-xs">
                                                {{ $isMine ? $exhibitor->company_name : 'Service Finance' }}
                                            </strong>

                                            <time datetime="{{ $message->created_at->toIso8601String() }}"
                                                  class="text-[11px] text-slate-500">
                                                {{ $message->created_at->format('d/m/Y H:i') }}
                                            </time>

                                        </div>

                                        <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->body }}</p>

                                    </div>

                                </div>

                            </div>

                        @empty

                            <div class="flex min-h-[300px] flex-col items-center justify-center text-center">

                                <span class="grid size-16 place-items-center rounded-full bg-blue-100 text-blue-700">
                                    <x-admin.icon name="inbox" class="size-7"/>
                                </span>

                                <h3 class="mt-4 font-extrabold text-[#0F2347]">
                                    Commencez la conversation
                                </h3>

                                <p class="mt-2 text-sm text-slate-500">
                                    Envoyez votre premier message au Département Finance.
                                </p>

                            </div>

                        @endforelse

                    </div>

                    {{-- SEND MESSAGE --}}
                    <form method="POST"
                          action="{{ route('exhibitor.messages.send', $selectedQuote) }}"
                          class="border-t border-slate-200 bg-white p-4">

                        @csrf

                        <div class="flex items-end gap-3">

                            <label for="finance-message" class="sr-only">
                                Votre message
                            </label>

                            <textarea
                                id="finance-message"
                                name="body"
                                rows="2"
                                maxlength="5000"
                                required
                                placeholder="Écrire un message au service Finance..."
                                class="min-w-0 flex-1 resize-y rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"
                            >{{ old('body') }}</textarea>

                            <button
                                type="submit"
                                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white hover:bg-blue-700"
                            >
                                <svg class="size-5" viewBox="0 0 24 24"
                                     fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="m22 2-7 20-4-9-9-4Z"/>
                                    <path d="M22 2 11 13"/>
                                </svg>

                                <span class="hidden sm:inline">
                                    Envoyer
                                </span>
                            </button>

                        </div>

                    </form>

                @else

                    <div class="flex min-h-[600px] flex-1 flex-col items-center justify-center p-8 text-center">

                        <span class="grid size-20 place-items-center rounded-3xl bg-blue-50 text-blue-700">
                            <x-admin.icon name="inbox" class="size-10"/>
                        </span>

                        <h2 class="mt-5 text-xl font-extrabold text-[#0F2347]">
                            Messagerie Finance
                        </h2>

                        <p class="mt-2 max-w-sm text-sm leading-6 text-slate-500">
                            Vos conversations seront disponibles après la création d'une demande de devis.
                        </p>

                        <a href="{{ route('exhibitor.quotes.index') }}"
                           class="mt-5 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white hover:bg-blue-700">
                            Mes devis
                        </a>

                    </div>

                @endif

            </section>

        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chat = document.getElementById('finance-chat-scroll');

            if (chat) {
                chat.scrollTop = chat.scrollHeight;
            }
        });
    </script>

</x-exhibitor.layout>
