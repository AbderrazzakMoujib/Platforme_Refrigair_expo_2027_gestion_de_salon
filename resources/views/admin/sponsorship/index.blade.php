<x-admin.layout :admin="$admin" :adminInitials="$adminInitials">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Supervision globale</p>
                <h1 class="mt-1 text-2xl font-black text-[#0F2347] sm:text-3xl">Demandes de sponsoring</h1>
                <p class="mt-2 text-sm text-slate-500">Consultation de toutes les demandes. Le suivi opérationnel reste réservé au Commercial responsable.</p>
            </div>
            <span class="rounded-full bg-white px-4 py-2 text-sm font-bold text-[#0F2347] shadow-sm">{{ $requests->total() }} demande(s)</span>
        </header>

        <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:grid-cols-[1fr_200px_240px_auto]">
            <label class="sr-only" for="sponsorship-search">Rechercher une entreprise ou un contact</label>
            <input id="sponsorship-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise, contact ou e-mail" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            <label class="sr-only" for="sponsorship-filter-status">Statut</label>
            <select id="sponsorship-filter-status" name="status" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                <option value="">Tous les statuts</option>
                @foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach
            </select>
            <label class="sr-only" for="sponsorship-filter-commercial">Commercial responsable</label>
            <select id="sponsorship-filter-commercial" name="commercial_id" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                <option value="">Tous les Commerciaux</option>
                @foreach ($commercials as $commercial)<option value="{{ $commercial->id }}" @selected((string) ($filters['commercial_id'] ?? '') === (string) $commercial->id)>{{ $commercial->name }}</option>@endforeach
            </select>
            <button class="rounded-xl bg-[#0F2347] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#17376B]">Filtrer</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @forelse ($requests as $sponsorshipRequest)
                    <a href="{{ route('admin.sponsorship.show', $sponsorshipRequest) }}" class="grid gap-3 p-4 transition hover:bg-blue-50/40 sm:grid-cols-[minmax(0,1.3fr)_minmax(160px,.7fr)_160px_auto] sm:items-center sm:p-5">
                        <span class="min-w-0">
                            <span class="block truncate font-extrabold text-[#0F2347]">{{ $sponsorshipRequest->company_name }}</span>
                            <span class="mt-1 block truncate text-xs text-slate-500">SP-{{ str_pad((string) $sponsorshipRequest->id, 5, '0', STR_PAD_LEFT) }} · {{ $sponsorshipRequest->contact_name }}</span>
                        </span>
                        <span class="text-sm text-slate-600">{{ $sponsorshipRequest->commercial?->name ?? 'Aucun Commercial attribué' }}</span>
                        <span class="text-xs text-slate-500">{{ $sponsorshipRequest->created_at?->format('d/m/Y H:i') }}</span>
                        <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-bold {{ $sponsorshipRequest->status->classes() }}">{{ $sponsorshipRequest->status->label() }}</span>
                    </a>
                @empty
                    <div class="px-6 py-16 text-center">
                        <h2 class="font-bold text-[#0F2347]">Aucune demande de sponsoring</h2>
                        <p class="mt-2 text-sm text-slate-500">Les demandes soumises par les Exposants apparaîtront ici.</p>
                    </div>
                @endforelse
            </div>
            <div class="border-t border-slate-100 p-4">{{ $requests->links() }}</div>
        </section>
    </div>
</x-admin.layout>
