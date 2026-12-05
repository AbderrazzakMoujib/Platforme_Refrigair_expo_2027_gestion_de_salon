<x-finance.layout :user="$user" title="Détail de la demande">
    @php
        $order = $quote->order;
        $exhibitor = $order->exhibitor;
        $status = $quote->status;
        $statusValue = $status->value;
        $statusLabels = [
            'requested' => 'En attente d’examen',
            'approved' => 'En préparation',
            'issued' => 'Devis envoyé',
            'revision_requested' => 'Correction demandée',
            'accepted' => 'Devis accepté',
            'refused' => 'Demande refusée',
        ];
        $statusStyles = [
            'requested' => 'bg-amber-100 text-amber-900 ring-amber-200',
            'approved' => 'bg-blue-100 text-blue-900 ring-blue-200',
            'issued' => 'bg-emerald-100 text-emerald-900 ring-emerald-200',
            'revision_requested' => 'bg-orange-100 text-orange-900 ring-orange-200',
            'accepted' => 'bg-violet-100 text-violet-900 ring-violet-200',
            'refused' => 'bg-rose-100 text-rose-900 ring-rose-200',
        ];
        $companyParts = collect(preg_split('/\s+/u', trim((string) $exhibitor->company_name)) ?: [])->filter()->take(2);
        $companyInitials = $companyParts->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '—';
        $logoUrl = $exhibitor->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($exhibitor->logo) : null;
        $latestSentDocument = $quote->documents->whereNotNull('sent_at')->sortByDesc('sent_at')->first();
        $latestDraft = $quote->documents->whereNull('sent_at')->sortByDesc('version')->first();
        $latestDocumentId = $quote->documents->sortByDesc('version')->first()?->id;
        $canUpload = in_array($status, [\App\Enums\QuoteStatus::Approved, \App\Enums\QuoteStatus::RevisionRequested], true);
        $eventLabels = [
            'requested' => 'Demande créée',
            'approved' => 'Prise en charge acceptée',
            'refused' => 'Demande refusée',
            'document_uploaded' => 'Devis PDF importé',
            'issued' => 'Devis envoyé à l’exposant',
            'accepted' => 'Devis accepté par l’exposant',
            'revision_requested' => 'Correction demandée par l’exposant',
            'finance_message' => 'Message envoyé à l’exposant',
            'pricing_prepared' => 'Montants préparés',
        ];
    @endphp

    <div class="space-y-6 xl:space-y-7">
        <a class="inline-flex items-center gap-2 rounded-lg text-sm font-bold text-blue-700 transition hover:text-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500" href="{{ route('finance.quotes.index') }}">
            <span aria-hidden="true">←</span> Retour à la liste
        </a>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ $errors->first() }}</div>
        @endif

        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#123568] to-[#1D4E89] p-6 text-white shadow-lg shadow-blue-950/10 sm:p-8 xl:p-9">
            <div class="pointer-events-none absolute -right-10 -top-20 size-64 rounded-full border-[32px] border-blue-300/[.07]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute bottom-0 right-1/4 h-px w-1/3 bg-gradient-to-r from-transparent via-blue-300/30 to-transparent" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 max-w-3xl">
                    <p class="text-xs font-extrabold uppercase tracking-[.2em] text-blue-200">Demande de devis <span class="px-1 text-blue-300">·</span> Dossier Finance <span class="px-1 text-blue-300">·</span> {{ $order->order_number }}</p>
                    <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl xl:text-4xl">Détail de la demande de devis</h1>
                    <p class="mt-3 text-sm leading-6 text-blue-100 sm:text-base">Consultez les informations et gérez le traitement de cette demande.</p>
                    <p class="mt-2 text-sm font-semibold text-white">{{ $exhibitor->company_name }}</p>
                </div>
                <div class="flex w-full flex-col gap-3 rounded-2xl border border-white/15 bg-white/[.08] p-4 backdrop-blur-sm sm:w-auto sm:min-w-64 sm:p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-200">Référence de la demande</p>
                        <p class="mt-1 break-all text-xl font-black tracking-wide text-white">{{ $order->order_number }}</p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset {{ $statusStyles[$statusValue] ?? 'bg-slate-100 text-slate-800 ring-slate-200' }}">{{ $statusLabels[$statusValue] ?? str($statusValue)->replace('_', ' ')->ucfirst() }}</span>
                </div>
            </div>
        </header>

        <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(360px,1fr)] xl:items-start">
            <main class="min-w-0 space-y-6">
                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 xl:p-7">
                    <div class="flex items-center gap-4">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo de {{ $exhibitor->company_name }}" class="size-16 shrink-0 rounded-2xl border border-slate-200 bg-white object-contain p-1.5 sm:size-20">
                        @else
                            <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-blue-50 to-indigo-100 text-lg font-black text-blue-800 ring-1 ring-inset ring-blue-100 sm:size-20 sm:text-xl">{{ $companyInitials }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[.14em] text-blue-700">Informations de l’entreprise</p>
                            <h2 class="mt-1 break-words text-xl font-extrabold tracking-tight text-[#0F2347] sm:text-2xl">{{ $exhibitor->company_name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">Demande reçue le {{ $quote->created_at->format('d/m/Y à H:i') }}</p>
                        </div>
                    </div>
                    <dl class="mt-6 grid gap-3 sm:grid-cols-2">
                        <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Numéro RC au dépôt</dt>
                            <dd class="mt-1.5 break-words font-bold text-[#0F2347]">{{ $order->exhibitor_rc_snapshot ?: 'Non renseigné' }}</dd>
                        </div>
                        <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Responsable / contact</dt>
                            <dd class="mt-1.5 break-words font-semibold text-slate-800">{{ $exhibitor->contact_name ?: 'Non renseigné' }}</dd>
                        </div>
                        <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">E-mail de contact</dt>
                            <dd class="mt-1.5 break-words font-semibold text-slate-800">{{ $exhibitor->email ?: 'Non renseigné' }}</dd>
                        </div>
                        <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Téléphone</dt>
                            <dd class="mt-1.5 break-words font-semibold text-slate-800">{{ $exhibitor->phone ?: 'Non renseigné' }}</dd>
                        </div>
                        <div class="min-w-0 rounded-xl bg-slate-50 p-4 sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Responsable commercial</dt>
                            <dd class="mt-1.5 break-words font-semibold text-slate-800">{{ $exhibitor->commercial?->name ?? 'Non attribué' }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 xl:p-7">
                    <div class="flex items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="layers"/></span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[.14em] text-blue-700">Contenu du dossier</p>
                            <h2 class="mt-1 text-xl font-extrabold text-[#0F2347]">Prestations demandées</h2>
                            <p class="mt-1 text-sm leading-6 text-slate-500">Les tarifs affichés sont des références enregistrées à la demande.</p>
                        </div>
                    </div>
                    <div class="mt-5 space-y-3">
                        @foreach ($order->items as $item)
                            @php($referenceAmount = $item->source_snapshot['source_unit_amount'] ?? null)
                            <section class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0 flex-1">
                                        @if ($item->slot)
                                            <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800 ring-1 ring-inset ring-blue-100">Conférences & Lounge</span>
                                            <h3 class="mt-2 break-words text-base font-extrabold text-slate-900">{{ $item->slot->space?->name ?? $item->description }}</h3>
                                            <dl class="mt-3 grid gap-x-5 gap-y-2 text-sm sm:grid-cols-2">
                                                <div><dt class="text-xs font-semibold text-slate-500">Référence du créneau</dt><dd class="mt-0.5 font-semibold text-slate-700">{{ $item->slot->code }}</dd></div>
                                                <div><dt class="text-xs font-semibold text-slate-500">Quantité</dt><dd class="mt-0.5 font-semibold text-slate-700">{{ $item->quantity }}</dd></div>
                                                <div><dt class="text-xs font-semibold text-slate-500">Date</dt><dd class="mt-0.5 font-semibold text-slate-700">{{ $item->slot->date?->format('d/m/Y') ?? '—' }}</dd></div>
                                                <div><dt class="text-xs font-semibold text-slate-500">Horaire</dt><dd class="mt-0.5 font-semibold text-slate-700">{{ substr($item->slot->start_time, 0, 5) }}–{{ substr($item->slot->end_time, 0, 5) }}</dd></div>
                                            </dl>
                                        @else
                                            <span class="inline-flex rounded-full bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-800 ring-1 ring-inset ring-violet-100">Équipement / option du stand</span>
                                            <h3 class="mt-2 break-words text-base font-extrabold text-slate-900">{{ $item->description }}</h3>
                                            <p class="mt-2 text-sm text-slate-600">Quantité : <strong class="text-slate-800">{{ $item->quantity }}</strong></p>
                                        @endif
                                    </div>
                                    <div class="shrink-0 rounded-xl border border-slate-200 bg-white p-3 sm:min-w-44 sm:text-right">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Tarif de référence</p>
                                        @if (is_numeric($referenceAmount) && (float) $referenceAmount > 0)
                                            <p class="mt-1.5 text-base font-extrabold text-[#0F2347]">{{ number_format((float) $referenceAmount, 2, ',', ' ') }} {{ $item->currency }}@if ($item->slot && ($item->source_snapshot['source_price_basis'] ?? null) === 'ht') HT @endif</p>
                                            <p class="mt-1 text-xs text-slate-500">Prix unitaire, à titre indicatif</p>
                                        @else
                                            <p class="mt-1.5 text-sm font-bold text-amber-800">Tarif à confirmer</p>
                                        @endif
                                    </div>
                                </div>
                            </section>
                        @endforeach
                    </div>
                    <p class="mt-4 rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-sm leading-6 text-blue-900">Aucune TVA, conversion de devise ou offre commerciale n’est calculée ici. Le devis officiel est préparé dans le logiciel de facturation externe.</p>
                </article>

                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-700"><x-admin.icon name="file-pdf"/></span>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[.14em] text-indigo-700">Document préparatoire</p>
                                <h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Fiche récapitulative</h2>
                                <p class="mt-1 text-sm leading-6 text-slate-500">Résumé des informations transmises pour examen par le Département Finance.</p>
                                <p class="mt-2 text-xs font-semibold text-slate-500">Demande créée le {{ $quote->created_at->format('d/m/Y à H:i') }}</p>
                            </div>
                        </div>
                        <a href="{{ route('finance.quotes.summary', $quote) }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#0F2347] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"><x-admin.icon name="download" class="size-4"/> Télécharger la fiche PDF</a>
                    </div>
                    <p class="mt-4 border-t border-slate-100 pt-3 text-xs leading-5 text-amber-800">Cette fiche est préparatoire et ne constitue pas un devis commercial officiel.</p>
                </article>

                @if ($quote->events->isNotEmpty())
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 xl:p-7">
                        <div class="flex items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-700"><x-admin.icon name="clock"/></span>
                            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-slate-500">Traçabilité</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Historique des actions</h2></div>
                        </div>
                        <ol class="mt-5 space-y-0">
                            @foreach ($quote->events as $event)
                                <li class="relative flex gap-3 pb-5 last:pb-0">
                                    <span class="relative flex w-4 shrink-0 justify-center"><span class="absolute top-2 h-full w-px bg-blue-100 last:hidden" aria-hidden="true"></span><span class="relative z-10 mt-1 size-2.5 rounded-full bg-blue-500 ring-4 ring-blue-50" aria-hidden="true"></span></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-800">{{ $eventLabels[$event->event] ?? str($event->event)->replace('_', ' ')->ucfirst() }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $event->created_at->format('d/m/Y à H:i') }} <span class="px-1 text-slate-300">·</span> {{ $event->actor?->name ?? 'Système' }}</p>
                                        @if ($event->reason)<p class="mt-2 whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm leading-5 text-slate-600">{{ $event->reason }}</p>@endif
                                        @if ($event->document)<p class="mt-1 text-xs text-slate-500">Version {{ $event->document->version }}</p>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </article>
                @endif
            </main>

            <aside class="min-w-0 space-y-6" aria-label="Traitement de la demande">
                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="clipboard-check"/></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold uppercase tracking-[.14em] text-blue-700">Suivi du dossier</p>
                            <h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Examen de la demande</h2>
                        </div>
                    </div>
                    <div class="mt-4 rounded-xl px-4 py-3 {{ $statusStyles[$statusValue] ?? 'bg-slate-50 text-slate-700' }}">
                        <p class="text-sm font-extrabold">{{ $statusLabels[$statusValue] ?? $statusValue }}</p>
                        @if ($status === \App\Enums\QuoteStatus::Requested)
                            <p class="mt-1 text-xs leading-5">Cette demande attend une décision du Département Finance.</p>
                        @elseif ($status === \App\Enums\QuoteStatus::Approved)
                            <p class="mt-1 text-xs leading-5">Prise en charge le {{ $quote->decided_at?->format('d/m/Y à H:i') ?? '—' }}@if($quote->decider) par {{ $quote->decider->name }}@endif.</p>
                        @elseif ($status === \App\Enums\QuoteStatus::Refused)
                            <p class="mt-1 text-xs leading-5">Décision enregistrée le {{ $quote->decided_at?->format('d/m/Y à H:i') ?? '—' }}@if($quote->decider) par {{ $quote->decider->name }}@endif.</p>
                        @elseif ($status === \App\Enums\QuoteStatus::Issued)
                            <p class="mt-1 text-xs leading-5">Envoyé le {{ $quote->issued_at?->format('d/m/Y à H:i') ?? '—' }}@if($quote->issuer) par {{ $quote->issuer->name }}@endif.</p>
                        @elseif ($status === \App\Enums\QuoteStatus::Accepted)
                            <p class="mt-1 text-xs leading-5">Accepté le {{ $quote->accepted_at?->format('d/m/Y à H:i') ?? '—' }}@if($quote->acceptedDocument) · version {{ $quote->acceptedDocument->version }}@endif.</p>
                        @elseif ($status === \App\Enums\QuoteStatus::RevisionRequested)
                            <p class="mt-1 text-xs leading-5">L’exposant a demandé une correction. Vous pouvez déposer et envoyer une nouvelle version.</p>
                        @endif
                    </div>
                    @if ($quote->decision_reason)
                        <p class="mt-3 whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm leading-5 text-slate-700"><strong>Commentaire :</strong> {{ $quote->decision_reason }}</p>
                    @endif

                    @if ($status === \App\Enums\QuoteStatus::Requested)
                        <form method="POST" action="{{ route('finance.quotes.approve', $quote) }}" class="mt-5 space-y-3">
                            @csrf
                            <label for="approve-reason" class="block text-sm font-semibold text-slate-700">Commentaire facultatif<textarea id="approve-reason" name="reason" maxlength="2000" rows="3" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"></textarea></label>
                            <button class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Accepter la prise en charge</button>
                        </form>
                        <form method="POST" action="{{ route('finance.quotes.refuse', $quote) }}" class="mt-3 space-y-3 border-t border-slate-100 pt-4">
                            @csrf
                            <label for="refuse-reason" class="block text-sm font-semibold text-slate-700">Motif de refus facultatif<textarea id="refuse-reason" name="reason" maxlength="2000" rows="2" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-rose-500 focus:ring-rose-500"></textarea></label>
                            <button class="w-full rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-50">Refuser la demande</button>
                        </form>
                    @endif
                </article>

                @if ($canUpload)
                    <article class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="upload"/></span>
                            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-blue-700">Étape suivante</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Importer le devis officiel</h2></div>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Importez ici le devis PDF préparé dans le logiciel de facturation externe. Il restera privé jusqu’à son envoi explicite.</p>
                        <form method="POST" enctype="multipart/form-data" action="{{ route('finance.quotes.upload', $quote) }}" class="mt-4 space-y-3">
                            @csrf
                            <label for="quote-document" class="block text-sm font-semibold text-slate-700">Fichier PDF</label>
                            <input id="quote-document" type="file" name="document" accept=".pdf,application/pdf" required aria-describedby="quote-document-help" class="block w-full rounded-xl border border-slate-300 bg-white p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-bold file:text-blue-700">
                            <p id="quote-document-help" class="text-xs leading-5 text-slate-500">PDF uniquement. Le fichier est stocké dans l’espace privé de la plateforme.</p>
                            <button class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Enregistrer le devis PDF</button>
                        </form>
                    </article>
                @endif

                @if ($canUpload)
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><x-admin.icon name="external-link"/></span>
                            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Envoi contrôlé</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Transmission à l’exposant</h2></div>
                        </div>
                        @if ($latestDraft)
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                                <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Brouillon privé · version {{ $latestDraft->version }}</p>
                                <p class="mt-1 break-words text-sm font-semibold text-slate-800">{{ $latestDraft->original_name }}</p>
                                <p class="mt-1 text-xs text-slate-500">Importé le {{ $latestDraft->created_at->format('d/m/Y à H:i') }}</p>
                            </div>
                            <p class="mt-3 text-sm leading-5 text-slate-600">Vérifiez le document avant de le transmettre. Cette action enverra le PDF à l’adresse du compte Exposant.</p>
                            <form method="POST" action="{{ route('finance.quotes.send', $quote) }}" class="mt-4" onsubmit="return confirm('Envoyer explicitement cette version du devis à l’exposant ?')">
                                @csrf
                                <button class="w-full rounded-xl bg-[#0F2347] px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Envoyer le devis à l’Exposant</button>
                            </form>
                        @else
                            <p class="mt-4 rounded-xl bg-slate-50 p-4 text-sm leading-6 text-slate-600">Aucun brouillon PDF n’est prêt à être envoyé. Importez d’abord la version officielle.</p>
                        @endif
                    </article>
                @endif

                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-700"><x-admin.icon name="file-pdf"/></span>
                        <div><p class="text-xs font-bold uppercase tracking-[.14em] text-indigo-700">Documents sécurisés</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Versions des devis</h2></div>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($quote->documents as $document)
                            <div class="rounded-xl border p-4 {{ $latestSentDocument?->id === $document->id ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-white' }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-bold text-slate-800">Version {{ $document->version }}</p>
                                            @if ($latestSentDocument?->id === $document->id)<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-800">Dernier devis envoyé</span>@elseif($latestDocumentId === $document->id)<span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-blue-800">Version la plus récente</span>@endif
                                        </div>
                                        <p class="mt-1 break-words text-sm text-slate-700">{{ $document->original_name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">Déposé le {{ $document->created_at->format('d/m/Y à H:i') }} <span class="px-1 text-slate-300">·</span> par {{ $document->uploader?->name ?? 'Finance' }}</p>
                                        <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $document->sent_at ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $document->sent_at ? 'Envoyé le '.$document->sent_at->format('d/m/Y à H:i') : 'Brouillon privé' }}</span>
                                    </div>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ route('finance.quotes.document.preview', [$quote, $document->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-800 transition hover:bg-blue-50">Consulter</a>
                                    <a href="{{ route('finance.quotes.document', [$quote, $document->id]) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100">Télécharger</a>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                                <p class="text-sm font-semibold text-slate-700">Aucun PDF importé</p>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Les fichiers déposés apparaîtront ici avec leur historique de versions.</p>
                            </div>
                        @endforelse
                    </div>
                </article>

                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-admin.icon name="inbox"/></span>
                        <div><p class="text-xs font-bold uppercase tracking-[.14em] text-blue-700">Échanges privés</p><h2 class="mt-1 text-lg font-extrabold text-[#0F2347]">Conversation avec l’exposant</h2></div>
                    </div>
                    <div class="mt-4 max-h-[28rem] space-y-3 overflow-y-auto pr-1">
                        @forelse ($quote->messages as $message)
                            @php($isExhibitorMessage = $message->sender_id === $exhibitor->user_id)
                            <div class="flex {{ $isExhibitorMessage ? 'justify-start' : 'justify-end' }}">
                                <div class="max-w-[92%] rounded-2xl px-4 py-3 {{ $isExhibitorMessage ? 'rounded-tl-md bg-slate-100 text-slate-800' : 'rounded-tr-md bg-blue-50 text-[#0F2347]' }}">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-bold {{ $isExhibitorMessage ? 'text-slate-500' : 'text-blue-800' }}">
                                        <span>{{ $isExhibitorMessage ? 'Exposant' : 'Département Finance' }} · {{ $message->sender->name }}</span>
                                        <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y à H:i') }}</time>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-6">{{ $message->body }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                                <p class="text-sm font-semibold text-slate-700">Aucun échange pour le moment</p>
                                <p class="mt-1 text-xs text-slate-500">Votre message sera visible par l’exposant concerné.</p>
                            </div>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('finance.quotes.reply', $quote) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        <label for="finance-reply" class="block text-sm font-semibold text-slate-700">Écrire un message<textarea id="finance-reply" name="body" required maxlength="5000" rows="3" class="mt-1.5 w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600" placeholder="Votre message à l’exposant..."></textarea></label>
                        <button class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-bold text-blue-800 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"><x-admin.icon name="external-link" class="size-4"/> Envoyer le message</button>
                    </form>
                </article>
            </aside>
        </div>
    </div>
</x-finance.layout>
