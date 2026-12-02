<x-responsable-conferences.layout :user="auth()->user()">
@php
    $published = $documents->filter(fn ($document) => $document->isPublie())->keyBy(fn ($document) => $document->type->value);
@endphp

<div class="space-y-6">
    {{-- EN-TÊTE --}}
    <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold text-[#2563EB]">
                Conférences & Lounge <span class="mx-2 text-slate-300">/</span> Programme
            </p>
            <h1 class="mt-2 text-2xl font-black tracking-tight text-[#0F2347] sm:text-3xl">Programme</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Déposez le PDF du programme : les sessions sont extraites automatiquement,
                vous les relisez, puis vous publiez le programme pour les exposants.
            </p>
        </div>
        <a href="{{ route('responsable-conferences.programme.create') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2">
            <x-admin.icon name="file-pdf" class="size-5"/>
            Déposer un PDF
        </a>
    </section>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-[#2563EB]/30 bg-[#2563EB]/5 px-5 py-4 text-sm font-semibold text-[#2563EB]">
            {{ session('status') }}
        </div>
    @endif

    {{-- VERSION PUBLIÉE PAR TYPE --}}
    <section class="grid gap-4 md:grid-cols-2" aria-label="Versions publiées">
        @foreach ($types as $type)
            @php $current = $published->get($type->value); @endphp
            <article class="rounded-2xl border {{ $current ? 'border-[#2563EB]/30 bg-white' : 'border-dashed border-slate-300 bg-slate-50' }} p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $type->label() }}</p>
                @if ($current)
                    <p class="mt-2 font-extrabold text-[#0F2347]">{{ $current->titre }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Publié le {{ $current->published_at?->format('d/m/Y à H:i') }} · {{ $current->sessions_count }} session(s)
                    </p>
                    <a href="{{ route('responsable-conferences.programme.edit', $current) }}" class="mt-3 inline-block text-xs font-bold text-[#2563EB] hover:underline">Ouvrir la version publiée</a>
                @else
                    <p class="mt-2 text-sm text-slate-500">Aucune version publiée : les exposants ne voient rien pour ce type.</p>
                @endif
            </article>
        @endforeach
    </section>

    {{-- LISTE DES DOCUMENTS --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="documents-title">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 id="documents-title" class="text-lg font-black text-[#0F2347]">Documents déposés</h2>
        </div>

        @if ($documents->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="font-bold text-[#0F2347]">Aucun programme déposé pour le moment.</p>
                <p class="mt-1 text-sm text-slate-500">Commencez par déposer le PDF du programme.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-600">
                        <tr>
                            <th class="px-5 py-3 font-bold">Titre</th>
                            <th class="px-5 py-3 font-bold">Type</th>
                            <th class="px-5 py-3 font-bold">Statut</th>
                            <th class="px-5 py-3 font-bold">Sessions</th>
                            <th class="px-5 py-3 font-bold">Déposé</th>
                            <th class="px-5 py-3 text-right font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($documents as $document)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4 font-bold text-[#0F2347]">{{ $document->titre }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $document->type->shortLabel() }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $document->statut->pillClasses() }}">{{ $document->statut->label() }}</span>
                                </td>
                                <td class="px-5 py-4 tabular-nums text-slate-600">{{ $document->sessions_count }}</td>
                                <td class="px-5 py-4 text-xs text-slate-500">
                                    {{ $document->created_at->format('d/m/Y H:i') }}
                                    @if ($document->uploader)
                                        <br>par {{ $document->uploader->name }}
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('responsable-conferences.programme.edit', $document) }}" class="rounded-lg bg-[#2563EB] px-3 py-2 text-xs font-bold text-white hover:bg-[#1D4ED8]">Ouvrir</a>
                                        @if ($document->fichier_pdf)
                                            <a href="{{ route('responsable-conferences.programme.download', $document) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">PDF</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
</x-responsable-conferences.layout>
