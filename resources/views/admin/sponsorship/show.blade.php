<x-admin.layout :admin="$admin" :adminInitials="$adminInitials">
    <div class="space-y-6">
        <a href="{{ route('admin.sponsorship.index') }}" class="text-sm font-bold text-[#2563EB] hover:underline">← Retour aux demandes de sponsoring</a>
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#0F2347] p-6 text-white sm:p-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-blue-200">Supervision · SP-{{ str_pad((string) $sponsorshipRequest->id, 5, '0', STR_PAD_LEFT) }}</p>
                <h1 class="mt-2 text-2xl font-black">{{ $sponsorshipRequest->company_name }}</h1>
                <p class="mt-1 text-sm text-blue-100">{{ $sponsorshipRequest->created_at?->format('d/m/Y à H:i') }}</p>
            </div>
            <span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $sponsorshipRequest->status->classes() }}">{{ $sponsorshipRequest->status->label() }}</span>
        </header>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(320px,.8fr)]">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="text-lg font-black text-[#0F2347]">Informations de la demande</h2>
                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Entreprise</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->company_name }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Commercial responsable</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->commercial?->name ?? 'Aucun Commercial attribué' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Contact</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->contact_name }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Coordonnées</dt><dd class="mt-1 break-all text-sm text-slate-700"><a class="text-blue-700 underline" href="mailto:{{ $sponsorshipRequest->contact_email }}">{{ $sponsorshipRequest->contact_email }}</a>{{ $sponsorshipRequest->contact_phone ? ' · '.$sponsorshipRequest->contact_phone : '' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Type souhaité</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->sponsorship_type === 'other' ? 'Autre' : 'À préciser' }}{{ $sponsorshipRequest->type_detail ? ' — '.$sponsorshipRequest->type_detail : '' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-400">Budget indicatif</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->budget_amount ? number_format((float) $sponsorshipRequest->budget_amount, 2, ',', ' ').' '.$sponsorshipRequest->budget_currency : 'Non renseigné' }}</dd></div>
                </dl>
                <div class="mt-5 rounded-xl bg-slate-50 p-4">
                    <h3 class="text-xs font-bold uppercase text-slate-400">Message / attentes</h3>
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $sponsorshipRequest->message }}</p>
                </div>
                <p class="mt-4 text-xs text-slate-500">Vue de supervision en lecture seule. Toute prise de contact et modification du statut est réservée au Commercial responsable.</p>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="text-lg font-black text-[#0F2347]">Historique des actions</h2>
                <ol class="mt-5 space-y-4">
                    @forelse ($sponsorshipRequest->activities as $activity)
                        <li class="flex gap-3">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $activity->activity_type === 'note' ? 'bg-violet-500' : 'bg-[#2563EB]' }}"></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-800">
                                    @if ($activity->activity_type === 'submitted') Demande reçue
                                    @elseif ($activity->activity_type === 'note') Note interne
                                    @else Statut : {{ \App\Enums\SponsorshipStatus::from($activity->to_status)->label() }} @endif
                                </p>
                                @if ($activity->body)<p class="mt-1 whitespace-pre-line break-words text-sm text-slate-600">{{ $activity->body }}</p>@endif
                                <p class="mt-1 text-xs text-slate-400">{{ $activity->user?->name ?? 'Utilisateur indisponible' }} · {{ $activity->created_at?->format('d/m/Y à H:i') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Aucune action enregistrée.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</x-admin.layout>
