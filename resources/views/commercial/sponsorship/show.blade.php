<x-commercial.layout :commercial="$commercial" :commercialInitials="$commercialInitials">
    <div class="space-y-6">
        <a href="{{ route('commercial.sponsorship.index') }}" class="text-sm font-bold text-[#2563EB] hover:underline">← Retour aux demandes de sponsoring</a>
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif
        <header class="flex flex-col gap-4 rounded-2xl bg-[#0F2347] p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div class="flex min-w-0 items-center gap-4">
                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl border border-white/20 bg-white text-lg font-black text-[#0F2347]">
                    @if ($sponsorshipRequest->exhibitor?->logo_url)
                        <img src="{{ $sponsorshipRequest->exhibitor->logo_url }}" alt="Logo de {{ $sponsorshipRequest->company_name }}" class="h-full w-full object-contain p-1">
                    @else
                        {{ $sponsorshipRequest->exhibitor?->initials ?? 'EX' }}
                    @endif
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-200">Demande SP-{{ str_pad((string) $sponsorshipRequest->id, 5, '0', STR_PAD_LEFT) }}</p>
                    <h1 class="mt-1 truncate text-2xl font-black">{{ $sponsorshipRequest->company_name }}</h1>
                    <p class="mt-1 text-sm text-blue-100">{{ $sponsorshipRequest->created_at?->format('d/m/Y à H:i') }}</p>
                </div>
            </div>
            <span class="w-fit rounded-full px-3 py-1.5 text-xs font-bold {{ $sponsorshipRequest->status->classes() }}">{{ $sponsorshipRequest->status->label() }}</span>
        </header>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(320px,0.8fr)]">
            <div class="space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-black text-[#0F2347]">Informations de la demande</h2>
                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-bold uppercase text-slate-400">Entreprise</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->company_name }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-400">Contact</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->contact_name }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-400">E-mail</dt><dd class="mt-1 break-all"><a class="font-semibold text-blue-700 underline" href="mailto:{{ $sponsorshipRequest->contact_email }}">{{ $sponsorshipRequest->contact_email }}</a></dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-400">Téléphone</dt><dd class="mt-1 font-semibold text-slate-800">@if ($sponsorshipRequest->contact_phone)<a href="tel:{{ $sponsorshipRequest->contact_phone }}">{{ $sponsorshipRequest->contact_phone }}</a>@else — @endif</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-400">Type souhaité</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->sponsorship_type === 'other' ? 'Autre' : 'À préciser' }}{{ $sponsorshipRequest->type_detail ? ' — '.$sponsorshipRequest->type_detail : '' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-400">Budget indicatif</dt><dd class="mt-1 font-semibold text-slate-800">{{ $sponsorshipRequest->budget_amount ? number_format((float) $sponsorshipRequest->budget_amount, 2, ',', ' ').' '.$sponsorshipRequest->budget_currency : 'Non renseigné' }}</dd></div>
                    </dl>
                    <div class="mt-5 rounded-xl bg-slate-50 p-4">
                        <h3 class="text-xs font-bold uppercase text-slate-400">Message / attentes</h3>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $sponsorshipRequest->message }}</p>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Le budget reste indicatif et ne constitue pas un prix contractuel.</p>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-black text-[#0F2347]">Historique et suivi interne</h2>
                    <ol class="mt-4 space-y-4">
                        @forelse ($sponsorshipRequest->activities as $activity)
                            <li class="flex gap-3">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $activity->activity_type === 'note' ? 'bg-violet-500' : 'bg-[#2563EB]' }}"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold text-slate-800">
                                        @if ($activity->activity_type === 'submitted') Demande reçue
                                        @elseif ($activity->activity_type === 'note') Note interne
                                        @else Statut : {{ \App\Enums\SponsorshipStatus::from($activity->to_status)->label() }} @endif
                                        <span class="font-normal text-slate-500">{{ $activity->user?->name ? '· '.$activity->user->name : '' }}</span>
                                    </p>
                                    @if ($activity->body)<p class="mt-1 whitespace-pre-line break-words text-sm text-slate-600">{{ $activity->body }}</p>@endif
                                    <p class="mt-1 text-xs text-slate-400">{{ $activity->created_at?->format('d/m/Y à H:i') }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Aucune action enregistrée.</li>
                        @endforelse
                    </ol>
                </section>
            </div>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-black text-[#0F2347]">Mettre à jour le statut</h2>
                    <form method="POST" action="{{ route('commercial.sponsorship.status', $sponsorshipRequest) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <label class="block text-sm font-semibold text-slate-700" for="sponsorship-status">Nouveau statut</label>
                        <select id="sponsorship-status" name="status" required class="block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($sponsorshipRequest->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        <button class="w-full rounded-xl bg-[#2563EB] px-4 py-3 text-sm font-extrabold text-white hover:bg-blue-700">Enregistrer le statut</button>
                    </form>
                    <p class="mt-3 text-xs text-slate-500">L’Exposant recevra une notification lors d’un changement de statut.</p>
                </section>

                <section class="rounded-2xl border border-violet-100 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-black text-[#0F2347]">Consigner un suivi interne</h2>
                    <form method="POST" action="{{ route('commercial.sponsorship.notes', $sponsorshipRequest) }}" class="mt-4 space-y-3">
                        @csrf
                        <label class="block text-sm font-semibold text-slate-700" for="sponsorship-note">Échange ou prise de contact</label>
                        <textarea id="sponsorship-note" name="body" rows="4" required maxlength="4000" class="block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]" placeholder="Date et objet de l'appel, e-mail envoyé, points convenus…">{{ old('body') }}</textarea>
                        @error('body')<p class="text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        <button class="w-full rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm font-extrabold text-violet-800 hover:bg-violet-100">Ajouter à l’historique</button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
</x-commercial.layout>
