<x-admin.layout :admin="auth()->user()" :admin-initials="auth()->user()->initials">
    @php($profile = $exhibitor->catalogProfile)
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('admin.catalog.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Retour aux fiches</a>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
            <div class="flex flex-wrap items-center gap-5">
                @if($profile?->logo_path)<img src="{{ route('admin.catalog.logo', $exhibitor->id) }}" alt="Logo {{ $exhibitor->company_name }}" class="size-24 rounded-xl border border-slate-200 object-contain p-2">@else<div class="grid size-24 place-items-center rounded-xl bg-slate-100 text-2xl font-bold text-slate-400">{{ mb_strtoupper(mb_substr($exhibitor->company_name ?: '?', 0, 2)) }}</div>@endif
                <div><p class="text-sm font-semibold text-blue-700">{{ $profile?->status_label ?? 'Non remplie' }}</p><h1 class="mt-1 text-3xl font-bold text-[#0F2347]">{{ $exhibitor->company_name }}</h1><p class="mt-1 text-slate-500">Commercial attribué : {{ $exhibitor->commercial?->name ?? '—' }}</p></div>
            </div>
            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <section class="rounded-xl bg-slate-50 p-5"><h2 class="font-bold text-[#0F2347]">Informations de l’entreprise</h2><dl class="mt-4 space-y-4"><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nom de l’entreprise</dt><dd class="mt-1">{{ $exhibitor->company_name ?: '—' }}</dd></div><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Téléphone</dt><dd class="mt-1">{{ $profile?->phone ?: '—' }}</dd></div><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Adresse</dt><dd class="mt-1 whitespace-pre-line">{{ $profile?->company_address ?: '—' }}</dd></div><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">E-mail</dt><dd class="mt-1 break-words">{{ $profile?->email ?: '—' }}</dd></div></dl></section>
                <section class="rounded-xl bg-slate-50 p-5"><h2 class="font-bold text-[#0F2347]">Responsable et activité</h2><dl class="mt-4 space-y-4"><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nom complet</dt><dd class="mt-1">{{ $profile?->manager_name ?: '—' }}</dd></div><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fonction</dt><dd class="mt-1">{{ $profile?->manager_function ?: '—' }}</dd></div><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Téléphone du responsable</dt><dd class="mt-1">{{ $profile?->manager_phone ?: '—' }}</dd></div><div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description de l’activité</dt><dd class="mt-1 whitespace-pre-line">{{ $profile?->company_description ?: 'Aucune description renseignée.' }}</dd></div></dl></section>
            </div>
            <p class="mt-5 text-xs text-slate-500">Dernière mise à jour : {{ $profile?->updated_at?->format('d/m/Y à H:i') ?? '—' }}</p>
        </section>
    </div>
</x-admin.layout>
