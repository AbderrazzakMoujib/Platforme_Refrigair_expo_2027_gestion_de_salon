<x-admin.layout :admin="$admin" :admin-initials="$adminInitials">
    <div class="mx-auto max-w-3xl space-y-5">
        <header class="rounded-2xl bg-gradient-to-r from-[#0F2347] to-[#1d4e89] p-6 text-white">
            <p class="text-xs font-bold uppercase tracking-widest text-blue-200">Catering</p>
            <h1 class="mt-2 text-2xl font-black">Paramètres des précommandes</h1>
            <p class="mt-2 text-sm text-blue-100">Configurez les dates du salon et les délais de commande.</p>
        </header>
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
        @endif
        <form method="POST" action="{{ route('admin.catering.settings.update') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block"><span class="mb-1 block text-sm font-bold text-slate-700">Premier jour du salon</span><input type="date" name="salon_starts_on" required value="{{ old('salon_starts_on', $settings->salon_starts_on?->format('Y-m-d')) }}" class="w-full rounded-xl border-slate-300">@error('salon_starts_on')<span class="mt-1 block text-xs font-bold text-rose-700">{{ $message }}</span>@enderror</label>
                <label class="block"><span class="mb-1 block text-sm font-bold text-slate-700">Dernier jour du salon</span><input type="date" name="salon_ends_on" required value="{{ old('salon_ends_on', $settings->salon_ends_on?->format('Y-m-d')) }}" class="w-full rounded-xl border-slate-300">@error('salon_ends_on')<span class="mt-1 block text-xs font-bold text-rose-700">{{ $message }}</span>@enderror</label>
            </div>
            <label class="block"><span class="mb-1 block text-sm font-bold text-slate-700">Délai minimal avant consommation (jours)</span><input type="number" name="minimum_lead_days" min="0" max="365" required value="{{ old('minimum_lead_days', $settings->minimum_lead_days) }}" class="w-full rounded-xl border-slate-300 sm:max-w-xs">@error('minimum_lead_days')<span class="mt-1 block text-xs font-bold text-rose-700">{{ $message }}</span>@enderror</label>
            <label class="block"><span class="mb-1 block text-sm font-bold text-slate-700">Heure limite (facultatif)</span><input type="time" name="cutoff_time" value="{{ old('cutoff_time', $settings->cutoff_time ? substr($settings->cutoff_time, 0, 5) : '') }}" class="w-full rounded-xl border-slate-300 sm:max-w-xs">@error('cutoff_time')<span class="mt-1 block text-xs font-bold text-rose-700">{{ $message }}</span>@enderror</label>
            <div class="border-t border-slate-100 pt-5 text-right"><button class="min-h-11 rounded-xl bg-[#2563EB] px-5 text-sm font-extrabold text-white">Enregistrer les paramètres</button></div>
        </form>
    </div>
</x-admin.layout>
