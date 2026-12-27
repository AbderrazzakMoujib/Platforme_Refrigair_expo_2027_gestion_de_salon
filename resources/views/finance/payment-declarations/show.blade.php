<x-finance.layout :user="$user" title="Vérifier un virement">
    @php
        $invoice = $declaration->invoice;
        $exhibitor = $declaration->exhibitor;
        $labels = ['pending' => 'En attente de vérification', 'confirmed' => 'Confirmée', 'not_found' => 'Virement non retrouvé'];
    @endphp
    <div class="space-y-6">
        <a href="{{ route('finance.payment-declarations.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900">← Retour aux paiements à vérifier</a>
        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        <header class="rounded-3xl bg-gradient-to-br from-[#0F2347] via-[#143765] to-[#2563EB] p-5 text-white shadow-lg sm:p-7">
            <p class="text-xs font-extrabold uppercase tracking-[.18em] text-blue-200">Vérification bancaire · {{ $declaration->created_at?->format('d/m/Y à H:i') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Déclaration de virement</h1>
            <p class="mt-2 text-blue-100">{{ $exhibitor->company_name }} · Facture {{ $invoice->invoice_number ?: 'sans numéro attribué' }}</p>
            <span class="mt-4 inline-flex rounded-full bg-white/15 px-3 py-1.5 text-sm font-bold ring-1 ring-inset ring-white/20">{{ $labels[$declaration->status->value] ?? $declaration->status->value }}</span>
        </header>
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <main class="space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-extrabold text-[#0F2347]">Informations à rapprocher</h2>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Entreprise</dt><dd class="mt-1 font-bold text-slate-900">{{ $exhibitor->company_name }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Exposant déclarant</dt><dd class="mt-1 font-semibold text-slate-800">{{ $declaration->declarant?->name }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Facture officielle</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->invoice_number }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Montant TTC officiel</dt><dd class="mt-1 text-lg font-extrabold text-[#0F2347]">{{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Date déclarée du virement</dt><dd class="mt-1 font-semibold text-slate-800">{{ $declaration->transfer_date?->format('d/m/Y') }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Référence bancaire</dt><dd class="mt-1 break-all font-semibold text-slate-800">{{ $declaration->bank_reference ?: 'Non renseignée' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Date de déclaration</dt><dd class="mt-1 font-semibold text-slate-800">{{ $declaration->created_at?->format('d/m/Y à H:i') }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Statut du paiement</dt><dd class="mt-1 font-semibold text-slate-800">{{ $invoice->order->payment?->status?->value === 'paid' ? 'Payé' : 'À payer' }}</dd></div>
                    </dl>
                    @if ($proofExists)
                        <div class="mt-5 flex flex-col gap-3 rounded-xl border border-blue-100 bg-blue-50/60 p-4 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wide text-blue-800">Justificatif privé</p><p class="mt-1 truncate text-sm font-semibold text-slate-800">{{ $declaration->proof_original_name }}</p></div><a href="{{ route('finance.payment-declarations.proof', $declaration) }}" class="rounded-lg bg-[#0F2347] px-4 py-2.5 text-center text-sm font-bold text-white">Télécharger le justificatif</a></div>
                    @else
                        <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Aucun justificatif n’a été joint. Vérifiez le virement dans vos relevés bancaires.</p>
                    @endif
                </section>

                @if ($declaration->finance_comment)
                    <section class="rounded-2xl border border-rose-200 bg-rose-50 p-5"><h2 class="font-extrabold text-rose-950">Commentaire Finance</h2><p class="mt-2 whitespace-pre-line text-sm leading-6 text-rose-900">{{ $declaration->finance_comment }}</p></section>
                @endif

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-extrabold text-[#0F2347]">Historique des vérifications</h2>
                    <ol class="mt-4 space-y-4 border-l-2 border-blue-100 pl-4">
                        @forelse ($declaration->events as $event)
                            <li><p class="text-sm font-bold text-slate-800">{{ ['submitted' => 'Virement déclaré par l’Exposant', 'resubmitted' => 'Informations de virement corrigées et retransmises', 'not_found' => 'Virement non retrouvé par Finance', 'confirmed' => 'Paiement confirmé par Finance'][$event->event] ?? $event->event }}</p><p class="text-xs text-slate-500">{{ $event->created_at?->format('d/m/Y à H:i') }} · {{ $event->actor?->name ?: 'Système' }}</p>@if($event->comment)<p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $event->comment }}</p>@endif</li>
                        @empty<li class="text-sm text-slate-500">Aucun événement enregistré.</li>@endforelse
                    </ol>
                </section>
            </main>

            <aside class="space-y-5">
                @if ($declaration->status === \App\Enums\PaymentDeclarationStatus::Pending && $invoice->order->payment?->status?->value !== 'paid')
                    <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5"><h2 class="font-extrabold text-emerald-950">Vérification terminée</h2><p class="mt-2 text-sm leading-6 text-emerald-900">Confirmez uniquement après rapprochement avec le compte bancaire. L’action crée le paiement unique au montant TTC officiel.</p><form method="POST" action="{{ route('finance.payment-declarations.confirm', $declaration) }}" class="mt-4 space-y-3">@csrf<label class="flex items-start gap-2 text-sm font-semibold text-emerald-950"><input type="checkbox" name="confirmation" value="1" required class="mt-1 rounded border-emerald-400">Je confirme avoir vérifié la réception intégrale du virement sur le relevé bancaire.</label><button class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-extrabold text-white hover:bg-emerald-800">Confirmer le paiement reçu</button></form></section>
                    <section class="rounded-2xl border border-rose-200 bg-white p-5"><h2 class="font-extrabold text-rose-950">Virement non retrouvé</h2><p class="mt-2 text-sm text-slate-600">Le commentaire sera transmis à l’Exposant. La facture restera à payer.</p><form method="POST" action="{{ route('finance.payment-declarations.not-found', $declaration) }}" class="mt-4 space-y-3">@csrf<label class="block text-sm font-semibold text-slate-700">Motif ou information attendue<textarea name="finance_comment" required minlength="5" maxlength="2000" rows="4" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea></label><button class="w-full rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-800 hover:bg-rose-100">Signaler un virement non retrouvé</button></form></section>
                @else
                    <section class="rounded-2xl border border-slate-200 bg-white p-5"><h2 class="font-extrabold text-[#0F2347]">Déclaration traitée</h2><p class="mt-2 text-sm text-slate-600">{{ $labels[$declaration->status->value] ?? $declaration->status->value }}@if($declaration->reviewed_at) · le {{ $declaration->reviewed_at->format('d/m/Y à H:i') }}@endif</p><p class="mt-2 text-xs text-slate-500">Par {{ $declaration->reviewer?->name ?: 'Finance' }}</p></section>
                @endif
                <a href="{{ route('finance.invoices.show', $invoice) }}" class="block rounded-xl border border-slate-200 bg-white px-4 py-3 text-center text-sm font-bold text-[#0F2347] hover:bg-slate-50">Ouvrir le dossier de facture</a>
            </aside>
        </div>
    </div>
</x-finance.layout>
