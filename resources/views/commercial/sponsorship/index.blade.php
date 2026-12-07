<x-commercial.layout :commercial="$commercial" :commercialInitials="$commercialInitials">
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Suivi commercial</p>
                <h1 class="mt-1 text-2xl font-black text-[#0F2347] sm:text-3xl">Demandes de sponsoring</h1>
                <p class="mt-2 text-sm text-slate-500">Vous voyez uniquement les demandes des Exposants qui vous sont actuellement attribués.</p>
            </div>
            <span class="rounded-full bg-white px-4 py-2 text-sm font-bold text-[#0F2347] shadow-sm">{{ $requests->total() }} demande(s)</span>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[1fr_220px_auto]">
            <label class="sr-only" for="sponsor-search">Rechercher une entreprise ou un contact</label>
            <input id="sponsor-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Entreprise, contact ou e-mail" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            <label class="sr-only" for="sponsor-status">Filtrer par statut</label>
            <select id="sponsor-status" name="status" class="w-full rounded-xl border-slate-300 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
                <option value="">Tous les statuts</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button class="rounded-xl bg-[#0F2347] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#17376B]">Filtrer</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @forelse ($requests as $sponsorshipRequest)
                    <a href="{{ route('commercial.sponsorship.show', $sponsorshipRequest) }}" class="flex flex-col gap-4 p-4 transition hover:bg-blue-50/40 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-sm font-black text-[#0F2347]">
                                @if ($sponsorshipRequest->exhibitor?->logo_url)
                                    <img src="{{ $sponsorshipRequest->exhibitor->logo_url }}" alt="Logo de {{ $sponsorshipRequest->company_name }}" class="h-full w-full object-contain p-1">
                                @else
                                    {{ $sponsorshipRequest->exhibitor?->initials ?? 'EX' }}
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate font-extrabold text-[#0F2347]">{{ $sponsorshipRequest->company_name }}</span>
                                <span class="mt-1 block truncate text-xs text-slate-500">{{ $sponsorshipRequest->contact_name }} · {{ $sponsorshipRequest->contact_email }}</span>
                                <span class="mt-1 block text-xs text-slate-400">SP-{{ str_pad((string) $sponsorshipRequest->id, 5, '0', STR_PAD_LEFT) }} · {{ $sponsorshipRequest->created_at?->format('d/m/Y H:i') }}</span>
                            </span>
                        </div>
                        <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-bold {{ $sponsorshipRequest->status->classes() }}">{{ $sponsorshipRequest->status->label() }}</span>
                    </a>
                @empty
                    <div class="px-6 py-16 text-center">
                        <h2 class="font-bold text-[#0F2347]">Aucune demande de sponsoring</h2>
                        <p class="mt-2 text-sm text-slate-500">Les demandes des Exposants qui vous sont attribués apparaîtront ici.</p>
                    </div>
                @endforelse
            </div>
            <div class="border-t border-slate-100 p-4">{{ $requests->links() }}</div>
        </section>
    </div>
</x-commercial.layout>
