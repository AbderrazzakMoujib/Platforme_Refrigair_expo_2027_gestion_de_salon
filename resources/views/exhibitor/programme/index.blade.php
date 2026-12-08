@php
    use App\Enums\ProgrammeEspace;
    use App\Enums\ProgrammeSessionStatut;
    use App\Enums\ProgrammeType;
    use App\Models\Space;
    use Illuminate\Support\Carbon;

    $fullDay = fn (string $day) => ucfirst(Carbon::parse($day)->locale('fr')->isoFormat('dddd D MMMM YYYY'));
    $priceLabel = fn ($tariff) => $tariff
        ? number_format((float) $tariff['amount'], 2, ',', ' ').' '.($tariff['currency'] === 'MAD' ? 'DH' : '€')
        : 'Tarif à confirmer';
    $shortDay = fn (string $day) => ucfirst(Carbon::parse($day)->locale('fr')->isoFormat('dddd D MMMM'));
    $statusClass = fn (ProgrammeSessionStatut $statut) => match ($statut) {
        ProgrammeSessionStatut::Disponible => 'pg-free',
        ProgrammeSessionStatut::Option => 'pg-option',
        ProgrammeSessionStatut::Reserve => 'pg-booked',
    };
    // Puces « • … » d'un champ détails → liste.
    $bullets = fn (?string $text) => collect(preg_split('/\R/u', (string) $text))
        ->map(fn ($line) => trim($line))
        ->filter();
    $conferenceDoc = $documents->get(ProgrammeType::ConferencesLounge->value);
    $scientificDoc = $documents->get(ProgrammeType::Scientifique->value);
    $logo = asset('assets/images/Refrigairexpo-February-2-4-2027-OFEC-Casablanca-Morocco-Sans-titre-4-removebg-preview.png');
@endphp
<x-exhibitor.layout :user="$user" :exhibitor="$exhibitor">
<style>
    /* Mise en page reprise du PDF officiel du programme (indépendante de la compilation Tailwind). */
    /* Couleurs du thème de la plateforme (bleu principal, bleu marine, émeraude pour « Disponible »). */
    .pg { --pg-green: #2563EB; --pg-green-dark: #1D4ED8; --pg-head: #EFF6FF; --pg-line: #DBE3EF; --pg-ink: #0F2347; --pg-free: #047857; --pg-mine: #EFF6FF; color: var(--pg-ink); }
    .pg-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0 1px 2px rgba(15, 35, 71, .05); }
    .pg-doc { padding: 28px 20px; }
    @media (min-width: 768px) { .pg-doc { padding: 40px 48px; } }
    .pg-brand { display: flex; justify-content: center; margin-bottom: 18px; }
    .pg-brand img { height: 64px; width: auto; }
    .pg-title { text-align: center; color: var(--pg-ink); font-weight: 900; font-size: 1.35rem; line-height: 1.3; letter-spacing: .01em; text-transform: uppercase; }
    @media (min-width: 768px) { .pg-title { font-size: 1.6rem; } }
    .pg-subtitle { margin-top: 6px; text-align: center; font-weight: 800; font-size: .85rem; }
    .pg-h2 { margin-top: 28px; color: var(--pg-green); font-weight: 900; font-size: 1.15rem; }
    .pg-h3 { margin-top: 20px; margin-bottom: 8px; font-weight: 900; font-size: 1rem; }
    .pg-p { margin-top: 8px; font-size: .9rem; line-height: 1.6; color: #1F2937; }
    .pg-tarif { margin-top: 14px; font-weight: 800; }
    .pg-tarif span { color: var(--pg-green); }
    .pg-list { margin: 8px 0 0 0; padding-left: 20px; font-size: .9rem; line-height: 1.6; list-style: disc; }
    .pg-steps { list-style: decimal; }
    .pg-note { margin-top: 8px; font-size: .8rem; font-style: italic; color: #64748B; }
    .pg-table-wrap { overflow-x: auto; }
    .pg-table { width: 100%; min-width: 520px; border-collapse: collapse; font-size: .875rem; }
    .pg-table th { background: var(--pg-head); text-align: left; font-weight: 800; padding: 9px 12px; border: 1px solid var(--pg-line); }
    .pg-table td { padding: 9px 12px; border: 1px solid var(--pg-line); vertical-align: top; }
    .pg-table .pg-time { white-space: nowrap; width: 140px; }
    .pg-free { color: var(--pg-free); font-weight: 800; }
    .pg-booked { color: #6B7280; }
    .pg-option { color: #C2410C; font-weight: 700; }
    .pg-theme { display: block; margin-top: 3px; font-size: .78rem; font-style: italic; color: #4B5563; line-height: 1.45; }
    .pg-interlude td { color: #9CA3AF; font-style: italic; }
    .pg-mine td { background: var(--pg-mine); }
    .pg-mine-tag { margin-left: 6px; display: inline-block; border-radius: 999px; background: var(--pg-green); color: #fff; font-size: .65rem; font-weight: 800; font-style: normal; padding: 1px 8px; vertical-align: middle; }
    .pg-ask { display: inline-block; margin-top: 4px; border-radius: 8px; background: var(--pg-green); color: #fff !important; font-size: .7rem; font-weight: 800; padding: 3px 9px; text-decoration: none; }
    .pg-ask:hover { background: var(--pg-green-dark); }
    .pg-panel-code { color: var(--pg-green); font-weight: 900; white-space: nowrap; }
    .pg-panel-title { color: var(--pg-green); font-weight: 900; text-transform: uppercase; line-height: 1.35; }
    .pg-axes { margin: 0; padding-left: 16px; list-style: disc; font-size: .8rem; line-height: 1.5; }
    .pg-opening td { background: #FFFBEB; }
    .pg-opening-title { color: var(--pg-green); font-weight: 900; text-transform: uppercase; }
    .pg-pause td { background: #F1F5F9; color: #64748B; text-align: center; font-weight: 700; }
    .pg-doc h3[id] { scroll-margin-top: 90px; }
    .pg-tab { white-space: nowrap; border-radius: 12px 12px 0 0; border: 1px solid #E2E8F0; border-bottom: 0; background: #F8FAFC; padding: 10px 16px; font-size: .85rem; font-weight: 800; color: #475569; cursor: pointer; }
    .pg-tab[aria-selected="true"] { background: var(--pg-green); border-color: var(--pg-green); color: #fff; }
    .pg-top { display: flex; flex-direction: column; gap: 12px; padding: 18px 20px; }
    @media (min-width: 1024px) { .pg-top { flex-direction: row; align-items: center; justify-content: space-between; } }
    .pg-btn { display: inline-flex; align-items: center; gap: 8px; border-radius: 12px; background: var(--pg-green); color: #fff !important; padding: 10px 16px; font-size: .8rem; font-weight: 800; text-decoration: none; }
    .pg-btn:hover { background: var(--pg-green-dark); }
    .pg-btn-outline { background: #fff; color: var(--pg-green) !important; border: 1px solid var(--pg-green); }
    .pg-btn-outline:hover { background: #EFF6FF; }
    .pg-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    @media (min-width: 640px) { .pg-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1280px) { .pg-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
    .pg-stat { padding: 14px 16px; }
    .pg-stat p:first-child { font-size: .75rem; font-weight: 700; color: #64748B; }
    .pg-stat p:last-child { margin-top: 4px; font-size: 1.6rem; font-weight: 900; }
    .pg-mine-box { border: 2px solid rgba(37, 99, 235, .35); background: #F5F9FF; border-radius: 16px; padding: 16px 18px; }
    .pg-mine-list { margin-top: 10px; display: grid; gap: 8px; }
    @media (min-width: 768px) { .pg-mine-list { grid-template-columns: 1fr 1fr; } }
    .pg-mine-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #fff; border-radius: 12px; padding: 10px 14px; box-shadow: 0 1px 2px rgba(0,0,0,.05); font-size: .85rem; }
    .pg-filter { display: inline-flex; align-items: center; gap: 8px; font-size: .8rem; font-weight: 700; color: #334155; }
    .pg-hide-taken [data-taken="1"] { display: none; }
</style>

<div id="exhibitor-programme" class="pg min-w-0 space-y-5">
    {{-- BARRE DU HAUT --}}
    <section class="pg-card pg-top">
        <div>
            <p style="font-size:.75rem;color:#64748B;font-weight:600">
                <a href="{{ route('exposant.index') }}" style="color:inherit">Espace exposant</a> / <span style="color:#2563EB">Programme</span>
            </p>
            <h1 style="margin-top:4px;font-size:1.6rem;font-weight:900">Programme</h1>
            <p style="font-size:.85rem;color:#475569;font-weight:600">Refrigair Expo 2027 · du 2 au 4 février 2027 · OFEC Casablanca</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
            @foreach ($documents->sortKeys() as $document)
                @if ($document->fichier_pdf)
                    <a href="{{ route('exhibitor.programme.download', $document) }}" class="pg-btn {{ $loop->first ? '' : 'pg-btn-outline' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/></svg>
                        Télécharger le programme (PDF) · {{ $document->type->shortLabel() }}
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    {{-- COMPTEURS --}}
    <section class="pg-stats" aria-label="Chiffres du programme">
        @foreach ([
            ['Salle · disponibles', $counters['conference_free'], '#047857'],
            ['Salle · réservés', $counters['conference_taken'], '#475569'],
            ['Lounge · disponibles', $counters['lounge_free'], '#047857'],
            ['Lounge · réservés', $counters['lounge_taken'], '#475569'],
            ['Panels', $counters['panels'], '#0F2347'],
        ] as [$label, $value, $color])
            <article class="pg-card pg-stat">
                <p>{{ $label }}</p>
                <p style="color: {{ $color }}">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    {{-- MES CRÉNEAUX --}}
    @if ($mySlots->isNotEmpty() || $myScientific->isNotEmpty())
        <section class="pg-mine-box" aria-labelledby="my-slots-title">
            <h2 id="my-slots-title" style="font-weight:900">Mes créneaux</h2>
            <ul class="pg-mine-list">
                @foreach ($mySlots as $row)
                    <li class="pg-mine-item">
                        <span>
                            <strong>{{ $row['code'] }} · {{ $shortDay($row['day']) }} · {{ $row['horaire'] }}</strong><br>
                            <span style="color:#64748B">{{ $row['space'] === 'conference' ? 'Salle de conférence' : 'Lounge des technologies' }}{{ $row['theme'] ? ' · '.$row['theme'] : '' }}</span>
                        </span>
                        <span class="{{ $statusClass($row['statut']) }}">{{ $row['statut']->label() }}</span>
                    </li>
                @endforeach
                @foreach ($myScientific as $session)
                    <li class="pg-mine-item">
                        <span><strong>{{ $session->code ?? $session->espace->label() }} · {{ $shortDay($session->jour->toDateString()) }}</strong><br><span style="color:#64748B">{{ $session->intitule }}</span></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- DOCUMENT --}}
    {{-- Programme complet sur une seule page : panels, salle de conférence, Lounge, réservation. --}}
    <section class="pg-card" style="padding:0;overflow:hidden">
        <div style="display:flex;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid #E2E8F0;background:#F8FAFC">
            <label class="pg-filter">
                <input type="checkbox" data-only-free> Seulement les créneaux disponibles
            </label>
        </div>

        <div class="pg-doc">
            <div class="pg-brand"><img src="{{ $logo }}" alt="Refrigair Expo 2027 – 5e édition"></div>
            <h2 class="pg-title">Programme provisoire<br>Refrigair Expo 2027</h2>
            <p class="pg-subtitle">REFRIGAIR EXPO 2027 – 5ème édition – Du 2 au 4 février 2027 – OFEC, Casablanca</p>
            <nav aria-label="Sommaire du programme" style="margin-top:16px;display:flex;flex-wrap:wrap;justify-content:center;gap:8px;font-size:.8rem;font-weight:700">
                <a href="#programme-scientifique" class="pg-btn pg-btn-outline" style="padding:6px 12px">1. Programme scientifique</a>
                <a href="#programme-salle" class="pg-btn pg-btn-outline" style="padding:6px 12px">2. Salle de conférence</a>
                <a href="#programme-lounge" class="pg-btn pg-btn-outline" style="padding:6px 12px">3. Lounge des technologies</a>
                <a href="#programme-reserver" class="pg-btn pg-btn-outline" style="padding:6px 12px">4. Réserver un créneau</a>
            </nav>

            {{-- ====== 1. PROGRAMME SCIENTIFIQUE – PANELS ====== --}}
            <h3 class="pg-h2" id="programme-scientifique">1. Programme scientifique – Panels de conférences</h3>
            @forelse ($scientificDays as $day => $sessions)
                <h4 class="pg-h3">{{ $fullDay($day) }} – Salle de conférence</h4>
                <div class="pg-table-wrap">
                    <table class="pg-table" style="min-width:760px">
                        <thead><tr><th style="width:90px">Panel</th><th style="width:100px">Horaire</th><th style="width:34%">Thème</th><th>Axes de discussion</th></tr></thead>
                        <tbody>
                            @foreach ($sessions as $session)
                                @if ($session->espace === ProgrammeEspace::Pause)
                                    <tr class="pg-pause"><td colspan="4">{{ $session->horaire }} &nbsp; {{ $session->intitule ?? 'Pause' }}</td></tr>
                                @elseif ($session->espace === ProgrammeEspace::Ceremonie)
                                    <tr class="pg-opening">
                                        <td></td>
                                        <td style="font-weight:800">{{ $session->horaire }}</td>
                                        <td colspan="2">
                                            <span class="pg-opening-title">{{ $session->intitule }}</span>
                                            @php $lines = $bullets($session->details); @endphp
                                            @if ($lines->isNotEmpty())
                                                @php $intro = $lines->reject(fn ($line) => str_starts_with($line, '•')); $items = $lines->filter(fn ($line) => str_starts_with($line, '•')); @endphp
                                                @foreach ($intro as $line)<p style="margin-top:4px;font-weight:800">{{ $line }}</p>@endforeach
                                                @if ($items->isNotEmpty())
                                                    <ul class="pg-axes" style="margin-top:4px">
                                                        @foreach ($items as $line)<li>{{ ltrim($line, '• ') }}</li>@endforeach
                                                    </ul>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @else
                                    <tr>
                                        <td class="pg-panel-code">{{ $session->code }}</td>
                                        <td style="font-weight:800;white-space:nowrap">{!! str_replace(' – ', ' –<br>', e($session->horaire)) !!}</td>
                                        <td>
                                            <span class="pg-panel-title">{{ $session->intitule }}</span>
                                            @if ($session->theme)<span class="pg-theme">{{ $session->theme }}</span>@endif
                                        </td>
                                        <td>
                                            <ul class="pg-axes">
                                                @foreach ($bullets($session->details) as $line)<li>{{ ltrim($line, '• ') }}</li>@endforeach
                                            </ul>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="pg-p">Le programme scientifique n’a pas encore été publié.</p>
            @endforelse

            {{-- ====== 2. PRÉSENTATIONS EXPOSANTS – SALLE DE CONFÉRENCE ====== --}}
            <h3 class="pg-h2" id="programme-salle">2. Présentations exposants – Salle de conférence</h3>
            <p class="pg-p">
                Les mercredi 3 et jeudi 4 février, les exposants présentent leurs produits et solutions en Salle de conférence.
                Chaque créneau dure 1 heure : 45 minutes de présentation, 10 minutes de questions-réponses et 5 minutes de changement.
            </p>
            <p class="pg-tarif"><span>Tarif :</span> {{ $priceLabel($prices['conference']) }} HT par créneau de 1 heure</p>

            @forelse ($conferenceDays as $day => $rows)
                <h4 class="pg-h3">{{ $fullDay($day) }}</h4>
                <div class="pg-table-wrap">
                    <table class="pg-table">
                        <thead><tr><th class="pg-time">Horaire</th><th>Exposant</th><th style="width:150px">Statut</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @if ($row['interlude'])
                                    <tr class="pg-interlude"><td class="pg-time">{{ $row['horaire'] }}</td><td>{{ $row['intitule'] }}</td><td></td></tr>
                                @else
                                    <tr @class(['pg-mine' => $row['mine']]) data-taken="{{ $row['available'] ? 0 : 1 }}">
                                        <td class="pg-time">{{ $row['horaire'] }}</td>
                                        <td>
                                            {{ $row['code'] }}{{ $row['intitule'] ? ' : '.$row['intitule'] : '' }}
                                            @if ($row['mine'])<span class="pg-mine-tag">Mon créneau</span>@endif
                                            @if ($row['theme'])<span class="pg-theme">Thème : {{ $row['theme'] }}</span>@endif
                                        </td>
                                        <td>
                                            <span class="{{ $statusClass($row['statut']) }}">{{ $row['statut']->label() }}</span>
                                            @if ($row['available'])
                                                <br><a class="pg-ask" href="{{ route('exhibitor.slots.index', ['slot' => $row['id']]) }}#nouvelle-demande">Demander ce créneau</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="pg-p">Aucun créneau programmé.</p>
            @endforelse
            <p class="pg-p"><strong>Matériel fourni :</strong> écran / vidéoprojecteur, sonorisation, 2 micros, ordinateur de régie.</p>

            {{-- ====== 3. LOUNGE DES TECHNOLOGIES ====== --}}
            <h3 class="pg-h2" id="programme-lounge">3. Lounge des Technologies – du 2 au 4 février 2027</h3>
            <p class="pg-p">
                Une salle vitrine ouverte pendant les trois jours du salon. Chaque exposant dispose d’un créneau de 2 heures pour exposer
                ses produits et expliquer aux visiteurs ce qu’ils font et comment ils fonctionnent. Le Lounge fonctionne en continu,
                y compris à l’heure du déjeuner.
            </p>
            <p class="pg-tarif"><span>Tarif :</span> {{ $priceLabel($prices['lounge']) }} HT par créneau de 2 heures</p>
            <ul class="pg-list">
                <li>Un emplacement pendant le créneau : table ou présentoir et écran publicitaire ultra-fin 55" simple face ;</li>
                <li>Une fiche courte par produit (nom, fonction, avantage clé) affichée sur l’emplacement ;</li>
                <li>Présence d’un représentant de l’exposant pendant tout le créneau ;</li>
                <li>Installation comprise dans le créneau : les 10 premières minutes sont réservées à la mise en place.</li>
            </ul>

            <div class="pg-table-wrap" style="margin-top:14px">
                <table class="pg-table">
                    <thead><tr><th style="width:170px">Jour</th><th class="pg-time">Horaire</th><th>Exposant</th><th style="width:150px">Statut</th></tr></thead>
                    <tbody>
                        @foreach ($loungeDays as $day => $rows)
                            @foreach ($rows as $row)
                                <tr @class(['pg-mine' => $row['mine']]) data-taken="{{ $row['available'] ? 0 : 1 }}">
                                    <td>{{ $loop->first ? $shortDay($day) : '' }}</td>
                                    <td class="pg-time">{{ $row['horaire'] }}</td>
                                    <td>
                                        {{ $row['code'] }}{{ $row['intitule'] ? ' : '.$row['intitule'] : '' }}
                                        @if ($row['mine'])<span class="pg-mine-tag">Mon créneau</span>@endif
                                        @if ($row['theme'])<span class="pg-theme">Thème : {{ $row['theme'] }}</span>@endif
                                    </td>
                                    <td>
                                        <span class="{{ $statusClass($row['statut']) }}">{{ $row['statut']->label() }}</span>
                                        @if ($row['available'])
                                            <br><a class="pg-ask" href="{{ route('exhibitor.slots.index', ['slot' => $row['id']]) }}#nouvelle-demande">Demander ce créneau</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="pg-note">Le mardi, le Lounge ouvre à 11h00, après la cérémonie d’ouverture et la visite officielle.</p>

            {{-- ====== 4. RÉSERVER UN CRÉNEAU ====== --}}
            <h3 class="pg-h2" id="programme-reserver">4. Réserver un créneau</h3>
            <ol class="pg-list pg-steps">
                <li>L’exposant envoie sa demande : nom de la société, intervenant(s), titre et résumé de la présentation (5 lignes maximum), 2 créneaux préférés.</li>
                <li>L’organisation confirme le créneau par email sous 48 heures. Les créneaux sont attribués par ordre de réception des demandes complètes.</li>
                <li>L’exposant envoie son support (PPT/PDF, format 16:9) au plus tard 7 jours avant le salon.</li>
                <li>L’intervenant se présente en salle 15 minutes avant son créneau pour le test technique.</li>
            </ol>
            <p style="margin-top:14px">
                <a href="{{ route('exhibitor.slots.index') }}#nouvelle-demande" class="pg-btn">Faire une demande de créneau</a>
            </p>
        </div>
    </section>

    <p style="font-size:.75rem;color:#64748B">
        Les statuts de la salle de conférence et du Lounge sont mis à jour en temps réel.
        « Demander ce créneau » envoie votre demande au Responsable Conférences.
    </p>
</div>

<script>
(() => {
    const root = document.getElementById('exhibitor-programme');
    if (!root) return;
    const onlyFree = root.querySelector('[data-only-free]');

    onlyFree.addEventListener('change', () => root.classList.toggle('pg-hide-taken', onlyFree.checked));
})();
</script>
</x-exhibitor.layout>
