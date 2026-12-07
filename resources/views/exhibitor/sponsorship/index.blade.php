<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    <div class="space-y-6">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#17376B] p-6 text-white shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-200">Sponsoring REFRIGAIR EXPO 2027</p>
            <h1 class="mt-2 text-2xl font-black sm:text-3xl">Votre demande de sponsoring</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-blue-100">Présentez vos attentes à votre Commercial référent. Le budget communiqué est indicatif et ne constitue ni un tarif contractuel, ni une commande, ni un devis.</p>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($exhibitor->is_sponsor)
            <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-800">
                Votre entreprise est déjà sponsor de REFRIGAIR EXPO 2027.
            </div>
        @else
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="sponsorship-form-title">
            <div class="mb-6">
                <h2 id="sponsorship-form-title" class="text-lg font-black text-[#0F2347]">Envoyer une demande</h2>
                <p class="mt-1 text-sm text-slate-500">Les coordonnées sont enregistrées comme référence pour cette demande. Votre entreprise est déterminée par votre compte.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('exhibitor.sponsorship.store') }}" class="space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-bold text-slate-700">Entreprise
                        <input type="text" value="{{ $exhibitor->company_name }}" readonly class="mt-1.5 block w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-600">
                    </label>
                    <label class="block text-sm font-bold text-slate-700">Nom du responsable
                        <input name="contact_name" value="{{ old('contact_name', $exhibitor->contact_name) }}" required maxlength="255" autocomplete="name" class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </label>
                    <label class="block text-sm font-bold text-slate-700">E-mail de contact
                        <input name="contact_email" type="email" value="{{ old('contact_email', $exhibitor->email) }}" required maxlength="255" autocomplete="email" class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </label>
                    <label class="block text-sm font-bold text-slate-700">Téléphone
                        <input name="contact_phone" type="tel" value="{{ old('contact_phone', $exhibitor->phone) }}" maxlength="60" autocomplete="tel" class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </label>
                </div>

                <fieldset>
                    <legend class="text-sm font-bold text-slate-700">Type de sponsoring souhaité</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 hover:border-blue-300">
                            <input type="radio" name="sponsorship_type" value="unspecified" @checked(old('sponsorship_type', 'unspecified') === 'unspecified') required class="text-[#2563EB] focus:ring-[#2563EB]">
                            À préciser avec mon Commercial
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 hover:border-blue-300">
                            <input type="radio" name="sponsorship_type" value="other" @checked(old('sponsorship_type') === 'other') required class="text-[#2563EB] focus:ring-[#2563EB]">
                            Autre
                        </label>
                    </div>
                    <label class="mt-3 block text-sm font-bold text-slate-700">Précision (facultatif sauf si « Autre » est choisi)
                        <input name="type_detail" value="{{ old('type_detail') }}" maxlength="160" class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                    </label>
                </fieldset>

                <fieldset>
                    <legend class="text-sm font-bold text-slate-700">Budget indicatif <span class="font-normal text-slate-400">(facultatif et non contractuel)</span></legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-[1fr_180px]">
                        <input name="budget_amount" type="number" min="0.01" step="0.01" value="{{ old('budget_amount') }}" inputmode="decimal" placeholder="Montant indicatif" aria-label="Budget indicatif" class="block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                        <select name="budget_currency" aria-label="Devise du budget" class="block w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                            <option value="">Choisir la devise</option>
                            <option value="MAD" @selected(old('budget_currency') === 'MAD')>MAD (DH)</option>
                            <option value="EUR" @selected(old('budget_currency') === 'EUR')>EUR (€)</option>
                        </select>
                    </div>
                </fieldset>

                <label class="block text-sm font-bold text-slate-700">Message / attentes
                    <textarea name="message" rows="5" required minlength="10" maxlength="4000" placeholder="Décrivez vos objectifs, votre public cible ou les éléments que vous souhaitez valoriser…" class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm leading-6 focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('message') }}</textarea>
                </label>

                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-extrabold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:w-auto">Envoyer ma demande</button>
            </form>
        </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="sponsorship-history-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="sponsorship-history-title" class="text-lg font-black text-[#0F2347]">Mes demandes et leur suivi</h2>
                    <p class="mt-1 text-sm text-slate-500">Retrouvez ici les statuts transmis par votre Commercial.</p>
                </div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">{{ $requests->total() }} demande(s)</span>
            </div>
            <div class="mt-5 divide-y divide-slate-100">
                @forelse ($requests as $sponsorshipRequest)
                    <a href="{{ route('exhibitor.sponsorship.show', $sponsorshipRequest) }}" class="flex flex-col gap-3 py-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-3">
                        <span>
                            <span class="block font-bold text-[#0F2347]">Demande SP-{{ str_pad((string) $sponsorshipRequest->id, 5, '0', STR_PAD_LEFT) }}</span>
                            <span class="mt-1 block text-xs text-slate-500">Envoyée le {{ $sponsorshipRequest->created_at?->format('d/m/Y à H:i') }}</span>
                        </span>
                        <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-bold {{ $sponsorshipRequest->status->classes() }}">{{ $sponsorshipRequest->status->label() }}</span>
                    </a>
                @empty
                    <p class="py-10 text-center text-sm text-slate-500">Vous n’avez pas encore envoyé de demande de sponsoring.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $requests->links() }}</div>
        </section>
    </div>
</x-exhibitor.layout>
