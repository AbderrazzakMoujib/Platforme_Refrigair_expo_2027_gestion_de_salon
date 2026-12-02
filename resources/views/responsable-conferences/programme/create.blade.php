<x-responsable-conferences.layout :user="auth()->user()">
<div class="mx-auto max-w-2xl space-y-6">
    <section>
        <a href="{{ route('responsable-conferences.programme.index') }}" class="text-xs font-bold text-[#2563EB] hover:underline">← Retour au programme</a>
        <h1 class="mt-3 text-2xl font-black tracking-tight text-[#0F2347] sm:text-3xl">Déposer un PDF</h1>
        <p class="mt-2 text-sm text-slate-500">
            Le PDF est lu automatiquement : jours, horaires, codes de créneaux (C2-1, L1-3…), thèmes, panels, pauses et cérémonies.
            Vous pourrez tout relire et corriger avant de publier.
        </p>
    </section>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('responsable-conferences.programme.store') }}" enctype="multipart/form-data"
          class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf

        <fieldset>
            <legend class="text-sm font-extrabold text-[#0F2347]">Type de programme <span class="text-red-600">*</span></legend>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($types as $type)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#2563EB]/5">
                        <input type="radio" name="type" value="{{ $type->value }}" required
                               @checked(old('type', 'scientifique') === $type->value)
                               class="mt-0.5 text-[#2563EB] focus:ring-[#2563EB]">
                        <span>
                            <span class="block text-sm font-bold text-[#0F2347]">{{ $type->shortLabel() }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ $type->label() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-500">
                Pour la salle de conférence et le Lounge, les exposants voient toujours les statuts du planning en direct.
                Le PDF « Conférences & Lounge » sert de document téléchargeable et de contrôle.
            </p>
        </fieldset>

        <label class="block">
            <span class="text-sm font-extrabold text-[#0F2347]">Titre <span class="text-red-600">*</span></span>
            <input type="text" name="titre" required maxlength="255" value="{{ old('titre') }}"
                   placeholder="Ex. : Programme scientifique — version du 2 décembre"
                   class="mt-2 block w-full rounded-xl border-slate-300 px-3 py-2.5 text-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
        </label>

        <label class="block">
            <span class="text-sm font-extrabold text-[#0F2347]">Fichier PDF <span class="text-red-600">*</span></span>
            <input type="file" name="fichier_pdf" accept="application/pdf,.pdf" required
                   class="mt-2 block w-full rounded-xl border border-slate-200 p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#2563EB]/10 file:px-3 file:py-2 file:font-bold file:text-[#2563EB]">
            <span class="mt-1 block text-xs text-slate-500">PDF uniquement, 10 Mo maximum.</span>
        </label>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('responsable-conferences.programme.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-700">Annuler</a>
            <button type="submit" class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#1D4ED8]">
                Déposer et extraire
            </button>
        </div>
    </form>
</div>
</x-responsable-conferences.layout>
