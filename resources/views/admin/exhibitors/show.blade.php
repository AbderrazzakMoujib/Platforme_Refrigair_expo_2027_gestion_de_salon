
<x-admin.layout :admin="$admin" :admin-initials="$adminInitials">

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (session('warning'))
        <div role="alert" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{{ session('warning') }}</div>
    @endif

    <a
        href="{{ route('admin.exposants.index') }}"
        class="text-sm font-semibold text-blue-600 hover:underline"
    >
        ← Retour aux exposants
    </a>

    <div class="mt-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-sm font-semibold text-blue-600">
                Fiche exposant
            </p>

            <h1 class="mt-2 text-3xl font-bold text-slate-900">
                {{ $exhibitor->company_name }}
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                {{ $exhibitor->contact_name }} ·
                Stand {{ $exhibitor->stand_number ?: 'Non attribué' }}
            </p>
        </div>

        <span class="w-fit rounded-xl bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700">
            Consultation administrateur
        </span>
    </div>

    @php
        $quota = (int) $exhibitor->authorized_badges;
        $registered = (int) $exhibitor->badges_count;
        $remaining = max(0, $quota - $registered);
        $progress = $quota > 0
            ? min(100, round($registered / $quota * 100))
            : 0;
    @endphp

    <!-- Badges -->
    <section class="mt-7 grid gap-4 sm:grid-cols-3">
        <x-admin.stat-card
            label="Badges autorisés"
            :value="$quota"
            icon="badge"
            description="Quota attribué."
        />

        <x-admin.stat-card
            label="Badges enregistrés"
            :value="$registered"
            icon="badge"
            description="Membres inscrits."
        />

        <x-admin.stat-card
            label="Badges restants"
            :value="$remaining"
            icon="badge"
            description="Places disponibles."
        />
    </section>

    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="flex justify-between gap-3">
            <h2 class="font-bold text-slate-900">
                Progression des badges
            </h2>
            <span class="font-bold text-blue-700">
                {{ $progress }}%
            </span>
        </div>

        <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
            <div
                class="h-full rounded-full bg-blue-600"
                style="width: {{ $progress }}%">
            </div>
        </div>
    </section>

    <!-- Entreprise et Commercial -->
    <section class="mt-6 grid gap-6 lg:grid-cols-2">

        <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold">
                Informations de l'entreprise
            </h2>

            <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Entreprise</dt>
                    <dd class="mt-1 font-semibold">{{ $exhibitor->company_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Responsable</dt>
                    <dd class="mt-1 font-semibold">{{ $exhibitor->contact_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Email</dt>
                    <dd class="mt-1 break-all font-medium">{{ $exhibitor->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Téléphone</dt>
                    <dd class="mt-1 font-medium">{{ $exhibitor->phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Stand</dt>
                    <dd class="mt-1 font-semibold">{{ $exhibitor->stand_number ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Surface</dt>
                    <dd class="mt-1 font-semibold">
                        {{ $exhibitor->area_sqm }} m²
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Macarons de parking attribués</dt>
                    <dd class="mt-1 font-semibold">{{ (int) ($exhibitor->parking_badges_count ?? 0) }}</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold">
                Commercial & accès plateforme
            </h2>

            <dl class="mt-6 space-y-5">
                <div>
                    <dt class="text-xs text-slate-500">Commercial responsable</dt>
                    <dd class="mt-1 font-semibold">
                        {{ $exhibitor->commercial?->name ?? 'Non attribué' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Email commercial</dt>
                    <dd class="mt-1 break-all text-sm font-medium">
                        {{ $exhibitor->commercial?->email ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Téléphone commercial</dt>
                    <dd class="mt-1 text-sm font-medium">
                        {{ $exhibitor->commercial?->phone ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Statut du compte exposant</dt>
                    <dd class="mt-2">
                        @if (!$exhibitor->user)
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                Compte non créé
                            </span>
                        @elseif ($exhibitor->user->password === null && $exhibitor->user->is_active)
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Compte non activé</span>
                            <p class="mt-2 text-xs text-slate-500">{{ \App\Models\CommercialInvitation::statusFor($exhibitor->user) }}</p>
                            @if ($exhibitor->user->latestSentInvitation?->sent_at)
                                <p class="mt-2 text-xs text-slate-500">Dernier envoi : {{ $exhibitor->user->latestSentInvitation->sent_at->format('d/m/Y H:i') }}</p>
                            @endif
                        @elseif ($exhibitor->user->is_active)
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                Compte actif
                            </span>
                        @else
                            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                                Compte désactivé
                            </span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Statut Sponsor du salon</dt>
                    <dd class="mt-2">
                        @if ($exhibitor->is_sponsor)
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Sponsor confirmé</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Non sponsor</span>
                        @endif
                    </dd>
                </div>
            </dl>

            @if ($exhibitor->user && $exhibitor->user->getRawOriginal('role') === 'exposant' && $exhibitor->user->is_active && $exhibitor->user->password === null)
                <form method="POST" action="{{ route('admin.exposants.invitation', $exhibitor) }}" class="mt-5">
                    @csrf
                    <button type="submit" class="rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">Renvoyer l’invitation</button>
                </form>
            @endif

            @if ($exhibitor->commercial)
                <a
                    href="{{ route('admin.commerciaux.show', $exhibitor->commercial) }}"
                    class="mt-6 inline-block text-sm font-semibold text-blue-700 hover:underline"
                >
                    Voir la fiche du commercial
                </a>
            @endif
        </article>

    </section>

    <section class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-[#0F2347]">Pays et grille tarifaire</h2>
            <p class="mt-2 text-sm text-slate-600">Pays : <strong>{{ $exhibitor->country_code ? ($countries[$exhibitor->country_code] ?? $exhibitor->country_code) : 'Non renseigné' }}</strong> · Devise applicable : <strong>{{ $exhibitor->country_code === 'MA' ? 'MAD' : ($exhibitor->country_code ? 'EUR' : 'À déterminer') }}</strong></p>
            @if ($exhibitor->hasPricingActivity())
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Des demandes tarifées existent. Toute correction doit être motivée et ne recalculera pas les opérations historiques.</p>
            @endif
            <form method="POST" action="{{ route('admin.exposants.country.update', $exhibitor) }}" class="mt-5 space-y-3">
                @csrf
                @method('PATCH')
                <label for="country_code" class="block text-sm font-semibold text-slate-700">Corriger le pays de l’entreprise</label>
                <select id="country_code" name="country_code" required class="w-full rounded-xl border-slate-300">
                    <option value="">Sélectionner un pays</option>
                    @foreach ($countries as $code => $name)
                        <option value="{{ $code }}" @selected(old('country_code', $exhibitor->country_code) === $code)>{{ $name }} ({{ $code }})</option>
                    @endforeach
                </select>
                @error('country_code') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <label for="country-reason" class="block text-sm font-semibold text-slate-700">Motif obligatoire de la correction</label>
                <textarea id="country-reason" name="reason" rows="2" maxlength="500" required class="w-full rounded-xl border-slate-300">{{ old('reason') }}</textarea>
                @error('reason') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <button class="rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-bold text-white">Enregistrer la correction</button>
            </form>
        </article>
        <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-[#0F2347]">Historique des corrections</h2>
            @forelse ($exhibitor->countryChanges as $change)
                <div class="border-b border-slate-100 py-3 last:border-0">
                    <p class="text-sm font-semibold">{{ $change->old_country_code ?? 'Non renseigné' }} → {{ $change->new_country_code }} · {{ $change->created_at?->format('d/m/Y H:i') }}</p>
                    <p class="mt-1 text-xs text-slate-500">Par {{ $change->changed_by_name }} — {{ $change->reason }}</p>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500">Aucune correction enregistrée.</p>
            @endforelse
        </article>
    </section>

    <!-- Liste des Badges -->
    <section class="mt-6 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">

        <div class="border-b border-slate-100 px-6 py-5">
            <h2 class="text-lg font-bold">
                Badges de l'entreprise
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Liste des membres enregistrés par cet exposant.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-4">Nom complet</th>
                        <th class="px-5 py-4">Fonction</th>
                        <th class="px-5 py-4">Email</th>
                        <th class="px-5 py-4">Téléphone</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($badges as $badge)
                        <tr>
                            <td class="px-5 py-4 font-semibold">
                                {{ $badge->first_name }} {{ $badge->last_name }}
                            </td>
                            <td class="px-5 py-4">
                                {{ $badge->function }}
                            </td>
                            <td class="px-5 py-4">
                                {{ $badge->email }}
                            </td>
                            <td class="px-5 py-4">
                                {{ $badge->phone ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-slate-500">
                                Aucun badge enregistré pour cette entreprise.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($badges->hasPages())
            <div class="border-t border-slate-100 px-6 py-5">
                {{ $badges->links() }}
            </div>
        @endif
    </section>

</x-admin.layout>
