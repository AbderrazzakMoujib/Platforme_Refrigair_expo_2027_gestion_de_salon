<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    <div class="mx-auto max-w-4xl space-y-6">
        <a href="{{ route('exhibitor.sponsorship.index') }}" class="text-sm font-bold text-[#2563EB] hover:underline">← Retour à mes demandes</a>
        <header class="rounded-2xl bg-[#0F2347] p-6 text-white sm:p-8">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-200">Sponsoring</p>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-black">Demande SP-{{ str_pad((string) $sponsorshipRequest->id, 5, '0', STR_PAD_LEFT) }}</h1>
                <span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $sponsorshipRequest->status->classes() }}">{{ $sponsorshipRequest->status->label() }}</span>
            </div>
            <p class="mt-2 text-sm text-blue-100">Envoyée le {{ $sponsorshipRequest->created_at?->format('d/m/Y à H:i') }}</p>
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="text-lg font-black text-[#0F2347]">Votre demande</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-bold uppercase text-slate-400">Entreprise</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->company_name }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-slate-400">Type demandé</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->sponsorship_type === 'other' ? 'Autre' : 'À préciser' }}{{ $sponsorshipRequest->type_detail ? ' — '.$sponsorshipRequest->type_detail : '' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-slate-400">Contact</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->contact_name }} · {{ $sponsorshipRequest->contact_email }}</dd></div>
                @if ($sponsorshipRequest->budget_amount)
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Budget indicatif</dt><dd class="mt-1 font-semibold text-slate-800">{{ number_format((float) $sponsorshipRequest->budget_amount, 2, ',', ' ') }} {{ $sponsorshipRequest->budget_currency }}</dd></div>
                @endif
            </dl>
            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                <h3 class="text-xs font-bold uppercase text-slate-400">Message / attentes</h3>
                <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $sponsorshipRequest->message }}</p>
            </div>
            <p class="mt-4 text-xs text-slate-500">Le budget communiqué est indicatif. Cette demande ne constitue pas une commande ni un devis.</p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="text-lg font-black text-[#0F2347]">Historique du traitement</h2>
            <ol class="mt-4 space-y-4">
                @foreach ($sponsorshipRequest->activities as $activity)
                    <li class="flex gap-3">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-[#2563EB]"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800">
                                @if ($activity->activity_type === 'submitted') Demande envoyée
                                @else Statut mis à jour : {{ \App\Enums\SponsorshipStatus::from($activity->to_status)->label() }} @endif
                            </p>
                            <p class="mt-1 text-xs text-slate-500">{{ $activity->created_at?->format('d/m/Y à H:i') }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        @if ($sponsorshipRequest->commercial)
            <aside class="rounded-2xl border border-blue-100 bg-blue-50 p-5">
                <h2 class="font-black text-[#0F2347]">Votre Commercial référent</h2>
                <p class="mt-1 text-sm text-slate-700">{{ $sponsorshipRequest->commercial->name }}</p>
                @if ($sponsorshipRequest->commercial->email)
                    <a class="mt-2 inline-block text-sm font-bold text-blue-700 underline" href="mailto:{{ $sponsorshipRequest->commercial->email }}">Contacter par e-mail</a>
                @endif
            </aside>
        @endif
    </div>
</x-exhibitor.layout>
