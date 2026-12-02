<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
    @php
        $isComplete = $publication?->is_complete ?? false;
        $logoIsPng = $publication?->logo_path && strtolower(pathinfo($publication->logo_path, PATHINFO_EXTENSION)) === 'png';
        $maxMb = number_format($logoMaxKb / 1024, 0);
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-700">Communication exposant</p>
                <h1 class="mt-1 text-3xl font-bold text-[#0F2347]">Ma publication sur les réseaux sociaux</h1>
                <p class="mt-2 max-w-3xl text-slate-600">Transmettez votre logo et le texte proposé pour préparer votre publication officielle REFRIGAIR EXPO 2027.</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full px-3 py-1.5 text-sm font-semibold {{ $isComplete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                {{ $isComplete ? 'Complet' : 'À compléter' }}
                
            </span>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Vérifiez les informations indiquées. Vos données précédentes sont conservées.</p>
                <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('exhibitor.social-publication.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <section class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
                    <h2 class="text-xl font-bold text-[#0F2347]">Description pour votre publication</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Présentez votre entreprise, vos activités, vos produits ou les solutions que vous souhaitez mettre en avant lors de REFRIGAIR EXPO 2027. Ce texte servira à préparer votre publication sur nos réseaux sociaux.</p>
                    <label for="social-description" class="sr-only">Description pour votre publication</label>
                    <textarea id="social-description" name="description" rows="11" maxlength="1500" aria-describedby="description-help description-count" class="mt-5 min-h-64 w-full rounded-xl border-slate-300 text-slate-800 focus:border-blue-600 focus:ring-blue-600" placeholder="Présentez votre entreprise et ce que vous souhaitez mettre en avant…">{{ old('description', $publication?->description) }}</textarea>
                    <div class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
                        <span id="description-help">1 500 caractères maximum. Les retours à la ligne sont conservés.</span>
                        <span id="description-count" aria-live="polite">0 / 1500</span>
                    </div>
                    @error('description')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>

                <aside class="space-y-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg font-bold text-[#0F2347]">Logo haute définition</h2>
                        <p class="mt-1 text-sm text-slate-500">PNG ou PDF, {{ $maxMb }} Mo maximum.</p>
                        <div id="social-logo-preview" class="mt-4 grid min-h-40 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
                            @if ($logoExists && $logoIsPng)
                                <img src="{{ route('exhibitor.social-publication.logo') }}" alt="Aperçu du logo transmis" class="max-h-48 max-w-full object-contain">
                            @elseif ($logoExists)
                                <div class="text-center">
                                    <p class="font-semibold text-[#0F2347]">Document PDF enregistré</p>
                                    <p class="mt-1 break-all text-sm text-slate-600">{{ $publication->logo_original_name }}</p>
                                    <a href="{{ route('exhibitor.social-publication.logo') }}" class="mt-3 inline-flex items-center rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Télécharger le PDF</a>
                                </div>
                            @else
                                <div class="text-center text-sm text-slate-500"><span class="mb-2 block text-3xl" aria-hidden="true">↑</span>Aucun logo transmis</div>
                            @endif
                        </div>
                        <label for="social-logo" class="mt-4 block text-sm font-semibold text-slate-700">Importer ou remplacer le logo</label>
                        <input id="social-logo" type="file" name="logo" accept="image/png,application/pdf,.png,.pdf" class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700">
                        <p id="social-logo-filename" class="mt-2 break-all text-xs text-slate-500">Sans nouveau fichier, le logo enregistré est conservé.</p>
                        @error('logo')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-6">
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Votre stand</p>
                        <p class="mt-2 text-2xl font-bold text-[#0F2347]">{{ filled($exhibitor->stand_number) ? $exhibitor->stand_number : 'Non attribué' }}</p>
                        <p class="mt-1 text-sm text-slate-600">Numéro repris automatiquement de votre dossier exposant.</p>
                    </div>
                </aside>
            </section>

            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <button type="submit" class="rounded-xl bg-blue-600 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Enregistrer</button>
            </div>
        </form>

        <p class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm leading-6 text-slate-600">Votre description est une proposition destinée à l’équipe organisatrice. Elle n’est pas publiée automatiquement et pourra servir à préparer les visuels Facebook, Instagram et LinkedIn.</p>
    </div>

    <script>
        (() => {
            const description = document.getElementById('social-description');
            const count = document.getElementById('description-count');
            const updateCount = () => { count.textContent = `${description.value.length} / 1500`; };
            updateCount();
            description.addEventListener('input', updateCount);

            const input = document.getElementById('social-logo');
            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                const label = document.getElementById('social-logo-filename');
                label.textContent = file.name;
                const preview = document.getElementById('social-logo-preview');
                preview.replaceChildren();
                if (file.type === 'image/png') {
                    const image = document.createElement('img');
                    image.src = URL.createObjectURL(file);
                    image.alt = 'Aperçu du nouveau logo';
                    image.className = 'max-h-48 max-w-full object-contain';
                    preview.append(image);
                } else {
                    const text = document.createElement('p');
                    text.className = 'break-all text-center text-sm font-semibold text-slate-700';
                    text.textContent = `Document PDF sélectionné : ${file.name}`;
                    preview.append(text);
                }
            });
        })();
    </script>
</x-exhibitor.layout>
