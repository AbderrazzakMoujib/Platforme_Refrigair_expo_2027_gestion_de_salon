<?php

namespace App\Services;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use Illuminate\Support\Carbon;
use Smalot\PdfParser\Parser;

/**
 * Extraction des sessions d'un PDF de programme, ligne par ligne, avec des regex.
 *
 * Reconnaît :
 * - le jour : « Mercredi 3 février 2027 », « Jeudi 4 février » (année 2027 par défaut) ;
 * - l'horaire : « 10h30 – 11h30 » ;
 * - les créneaux exposants : « C2-3 : Ebm Papst … Réservé », « L1-1 Disponible » ;
 * - « Thème : … » (et ses lignes de suite) → thème du créneau précédent ;
 * - « Pause déjeuner » → pause ; « Séance inaugurale », « Cérémonie de clôture » → cérémonie ;
 * - « Panel 1 … Panel 4 » → panel, les lignes suivantes vont dans « details ».
 *
 * Le résultat est une liste de tableaux prêts à être relus dans l'écran de prévisualisation.
 */
class ProgrammePdfParser
{
    public const DEFAULT_YEAR = 2027;

    private const MONTHS = [
        'janvier' => 1, 'fevrier' => 2, 'février' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6,
        'juillet' => 7, 'aout' => 8, 'août' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11,
        'decembre' => 12, 'décembre' => 12,
    ];

    private const DAY_REGEX = '/^(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\s+(\d{1,2})(?:er)?\s+(janvier|f[ée]vrier|mars|avril|mai|juin|juillet|ao[uû]t|septembre|octobre|novembre|d[ée]cembre)(?:\s+(\d{4}))?\b[\s,:.\-–—]*/iu';

    private const TIME_REGEX = '/(\d{1,2})\s*[hH:]\s*(\d{2})\s*(?:[–—-]|à)\s*(\d{1,2})\s*[hH:]\s*(\d{2})/u';

    private const CODE_REGEX = '/\b([CL])\s?(\d+)\s*-\s*(\d+)\b/u';

    /** Statut en fin de ligne, éventuellement collé au nom de l'exposant. */
    private const STATUS_END_REGEX = '/\s*(disponible|r[ée]serv[ée]e?|option)\s*$/iu';

    /** Lit un fichier PDF et renvoie les sessions détectées. */
    public function parseFile(string $absolutePath): array
    {
        $text = (new Parser)->parseFile($absolutePath)->getText();

        return $this->parseText($text);
    }

    /**
     * @return list<array{espace: string, jour: ?string, heure_debut: ?string, heure_fin: ?string, code: ?string, intitule: ?string, theme: ?string, details: ?string, statut: ?string, ordre: int}>
     */
    public function parseText(string $text): array
    {
        $sessions = [];
        $day = null;
        $start = null;
        $end = null;
        // Où vont les lignes de suite :
        // - 'theme'       : thème d'un créneau exposant (« Thème : … » sur plusieurs lignes) ;
        // - 'panel_title' : titre d'un panel en MAJUSCULES, réparti sur plusieurs lignes ;
        // - 'panel_theme' : phrase d'introduction du panel ;
        // - 'details'     : puces (axes de discussion, personnalités présentes…).
        $continuation = null;

        foreach ($this->lines($text) as $line) {
            // Pieds de page, en-têtes de tableau, paragraphes numérotés : ignorés, ils terminent un bloc.
            if ($this->isNoise($line)) {
                $continuation = null;

                continue;
            }

            // 1. Jour (éventuellement suivi d'un horaire et d'un créneau sur la même ligne, cas du Lounge).
            if (preg_match(self::DAY_REGEX, $line, $match)) {
                $day = $this->date((int) $match[2], $match[3], isset($match[4]) && $match[4] !== '' ? (int) $match[4] : null);
                $continuation = null;
                $line = trim(mb_substr($line, mb_strlen($match[0])));

                if ($line === '' || $this->isSectionTitle($line)) {
                    continue;
                }
            }

            // 2. « Thème : … » → thème du créneau précédent.
            if (preg_match('/^th[èeé]me\s*:?\s*(.*)$/iu', $line, $match)) {
                $last = array_key_last($sessions);

                if ($last !== null) {
                    $sessions[$last]['theme'] = $this->append($sessions[$last]['theme'], $match[1], ' ');
                    $continuation = ['index' => $last, 'field' => 'theme'];
                }

                continue;
            }

            // 3. Statut seul sur sa ligne (après un thème sur plusieurs lignes) → créneau précédent.
            if (preg_match('/^(disponible|r[ée]serv[ée]e?|option)$/iu', $line, $match)) {
                $last = array_key_last($sessions);

                if ($last !== null && $sessions[$last]['statut'] === null
                    && in_array($sessions[$last]['espace'], [ProgrammeEspace::SalleConference->value, ProgrammeEspace::Lounge->value], true)) {
                    $sessions[$last]['statut'] = ProgrammeSessionStatut::fromText($match[1])?->value;
                }

                $continuation = null;

                continue;
            }

            // 4. Horaire.
            if (preg_match(self::TIME_REGEX, $line, $match)) {
                $start = sprintf('%02d:%s', (int) $match[1], $match[2]);
                $end = sprintf('%02d:%s', (int) $match[3], $match[4]);
                $line = trim(str_replace($match[0], '', $line), " \t:–—-");
                $continuation = null;

                if ($line === '') {
                    continue;
                }
            }

            // 5. Créneau exposant : C* = salle de conférence, L* = lounge.
            if (preg_match(self::CODE_REGEX, $line, $match)) {
                $code = strtoupper($match[1]).$match[2].'-'.$match[3];
                $rest = trim(mb_substr($line, mb_strpos($line, $match[0]) + mb_strlen($match[0])));
                $statut = null;

                // Statut en fin de ligne, même collé au nom (« Alpha RefrigerationRéservé »).
                if (preg_match(self::STATUS_END_REGEX, $rest, $statusMatch)) {
                    $statut = ProgrammeSessionStatut::fromText($statusMatch[1])?->value;
                    $rest = mb_substr($rest, 0, mb_strlen($rest) - mb_strlen($statusMatch[0]));
                }

                $sessions[] = $this->session(
                    strtoupper($match[1]) === 'C' ? ProgrammeEspace::SalleConference : ProgrammeEspace::Lounge,
                    $day, $start, $end,
                    code: $code,
                    intitule: $this->clean($rest),
                    statut: $statut,
                );
                $continuation = null;

                continue;
            }

            // 6. Panel N : titre (puis phrase d'introduction et axes de discussion).
            if (preg_match('/^panel\s*(\d+)\b\s*[:.\-–—]?\s*(.*)$/iu', $line, $match)) {
                $title = $this->clean($match[2]);
                $sessions[] = $this->session(ProgrammeEspace::Panel, $day, $start, $end, code: 'Panel '.$match[1], intitule: $title);
                $continuation = ['index' => array_key_last($sessions), 'field' => $title === null ? 'panel_title' : 'panel_theme'];

                continue;
            }

            // 7. Pauses (en début de ligne : « Pause déjeuner », « Pause café »).
            if (preg_match('/^pause\b/iu', $line)) {
                $sessions[] = $this->session(ProgrammeEspace::Pause, $day, $start, $end, intitule: $this->clean($line));
                $continuation = null;

                continue;
            }

            // 8. Cérémonies (en début de ligne) : séance inaugurale, ouverture, clôture.
            if (preg_match('/^(c[ée]r[ée]monie|s[ée]ance\s+(inaugurale|d.ouverture|de\s+cl[ôo]ture)|ouverture\s+officielle|cl[ôo]ture\b)/iu', $line)) {
                $sessions[] = $this->session(ProgrammeEspace::Ceremonie, $day, $start, $end, intitule: $this->clean($line));
                $continuation = ['index' => array_key_last($sessions), 'field' => 'details'];

                continue;
            }

            // Titres de section : ils terminent un thème ou un panel, sans être des sessions.
            if ($this->isSectionTitle($line)) {
                $continuation = null;

                continue;
            }

            // 9. Ligne de suite.
            if ($continuation !== null) {
                $continuation = $this->continueBlock($sessions, $continuation, $line);
            }
        }

        foreach ($sessions as $index => $session) {
            $sessions[$index]['ordre'] = $index + 1;
        }

        return $sessions;
    }

    /**
     * Ajoute une ligne de suite au bon champ et renvoie le prochain état.
     * Les lignes coupées par la mise en page sont recollées avec une espace ;
     * chaque puce « • » commence une nouvelle ligne.
     */
    private function continueBlock(array &$sessions, array $continuation, string $line): array
    {
        $index = $continuation['index'];
        $isBullet = preg_match('/^[•·▪◦\-–]\s*/u', $line) === 1;
        $isUpper = preg_match('/\p{Lu}{2}/u', $line) === 1 && mb_strtoupper($line) === $line;

        switch ($continuation['field']) {
            case 'panel_title':
                // Première ligne après « Panel N » : c'est le titre, quelle que soit la casse.
                if ($sessions[$index]['intitule'] === null && ! $isBullet) {
                    $sessions[$index]['intitule'] = $line;

                    return $isUpper ? $continuation : ['index' => $index, 'field' => 'panel_theme'];
                }

                // Titre en MAJUSCULES réparti sur plusieurs lignes.
                if ($isUpper && ! $isBullet) {
                    // Pas de nettoyage ici : la virgule de fin d'une ligne fait partie du titre.
                    $sessions[$index]['intitule'] = $this->append($sessions[$index]['intitule'], $line, ' ');

                    return $continuation;
                }

                return $this->continueBlock($sessions, ['index' => $index, 'field' => $isBullet ? 'details' : 'panel_theme'], $line);

            case 'panel_theme':
                if (! $isBullet) {
                    $sessions[$index]['theme'] = $this->append($sessions[$index]['theme'], $line, ' ');

                    return $continuation;
                }

                return $this->continueBlock($sessions, ['index' => $index, 'field' => 'details'], $line);

            case 'theme':
                $sessions[$index]['theme'] = $this->append($sessions[$index]['theme'], $line, ' ');

                return $continuation;

            default: // details
                $current = (string) $sessions[$index]['details'];

                // Indice extrait seul sur sa ligne (« CO , ammoniac » puis « ₂ ») : recollé à la formule.
                if (preg_match('/^[₀-₉]+$/u', $line) === 1) {
                    $sessions[$index]['details'] = preg_replace('/\b([A-Z]{1,3})\s+,(?!.*\b[A-Z]{1,3}\s+,)/u', '$1'.$line.',', $current, 1);

                    return $continuation;
                }
                $lastLine = $current === '' ? '' : (string) last(explode("\n", $current));
                $wrapped = ! $isBullet && preg_match('/^[•·▪◦]/u', $lastLine) === 1;

                $sessions[$index]['details'] = $isBullet
                    ? $this->append($current, '• '.preg_replace('/^[•·▪◦\-–]\s*/u', '', $line))
                    : $this->append($current, $line, $wrapped ? ' ' : "\n");

                return $continuation;
        }
    }

    /** Pieds de page, coordonnées, en-têtes de tableau, paragraphes numérotés, notes. */
    private function isNoise(string $line): bool
    {
        return preg_match(
            '/^(mat[ée]riel\s+fourni|tarif\s*:|ampf\s*[–-]|smart\s+expos|www\.|https?:\/\/|\d+,\s*lot\b|bd\s|casablanca$'
            .'|horaire\s+exposant|jour\s+horaire|panel\s+horaire|\d+\.\s|le\s+mardi,|les\s+(lundi|mardi|mercredi|jeudi|vendredi)\b|refrigair\s+expo\s+\d{4}\s*[–-])/iu',
            $line
        ) === 1;
    }

    private function isSectionTitle(string $line): bool
    {
        return preg_match('/^(salle\s+de\s+conf[ée]rences?|lounge\s+des\s+technologies|programme\b|panels?\s+de\s+conf[ée]rences?|&\s*lounge|conf[ée]rences?\s+(des\s+)?exposants?|horaire\b)/iu', $line) === 1;
    }

    /**
     * Lignes non vides, espaces normalisés, numéros de page ignorés.
     * Un horaire coupé sur deux lignes (« 10h30 – » / « 11h30 ») est recollé.
     */
    private function lines(string $text): array
    {
        $text = str_replace(["\u{00A0}", "\u{202F}", "\t", "\r\n", "\r"], [' ', ' ', ' ', "\n", "\n"], $text);

        $lines = collect(explode("\n", $text))
            ->map(fn (string $line) => trim(preg_replace('/\s+/u', ' ', $line)))
            ->reject(fn (string $line) => $line === ''
                || preg_match('/^(page\s+\d+(\s*(\/|sur)\s*\d+)?|\d+\s*\/\s*\d+|\d{1,3})$/iu', $line) === 1)
            ->values()
            ->all();

        $joined = [];

        foreach ($lines as $line) {
            $previous = end($joined);

            if ($previous !== false
                && preg_match('/\d{1,2}\s*[hH:]\s*\d{2}\s*[–—-]$/u', $previous) === 1
                && preg_match('/^\d{1,2}\s*[hH:]\s*\d{2}/u', $line) === 1) {
                $joined[array_key_last($joined)] = $previous.' '.$line;

                continue;
            }

            $joined[] = $line;
        }

        return $joined;
    }

    private function session(
        ProgrammeEspace $espace,
        ?string $day,
        ?string $start,
        ?string $end,
        ?string $code = null,
        ?string $intitule = null,
        ?string $statut = null,
    ): array {
        return [
            'espace' => $espace->value,
            'jour' => $day,
            'heure_debut' => $start,
            'heure_fin' => $end,
            'code' => $code,
            'intitule' => $intitule,
            'theme' => null,
            'details' => null,
            'statut' => $statut,
            'ordre' => 0,
        ];
    }

    private function date(int $day, string $month, ?int $year): ?string
    {
        $monthNumber = self::MONTHS[mb_strtolower($month)] ?? null;

        if ($monthNumber === null || ! checkdate($monthNumber, $day, $year ?? self::DEFAULT_YEAR)) {
            return null;
        }

        return Carbon::create($year ?? self::DEFAULT_YEAR, $monthNumber, $day)->toDateString();
    }

    /** Retire séparateurs, points de suite (« … », « ..... ») et espaces superflus. */
    private function clean(?string $value): ?string
    {
        $value = preg_replace('/(\.{2,}|…)+/u', ' ', (string) $value);
        $value = trim(preg_replace('/\s+/u', ' ', $value), " \t:;,–—-");

        return $value === '' ? null : $value;
    }

    private function append(?string $current, string $line, string $separator = "\n"): ?string
    {
        $line = trim($line);

        if ($line === '') {
            return $current;
        }

        return $current === null || $current === '' ? $line : rtrim($current).$separator.$line;
    }
}
