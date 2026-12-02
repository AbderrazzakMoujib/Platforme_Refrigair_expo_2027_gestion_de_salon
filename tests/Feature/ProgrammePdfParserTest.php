<?php

namespace Tests\Feature;

use App\Services\ProgrammePdfParser;
use Tests\TestCase;

/** Extraction des sessions depuis le texte d'un PDF de programme. */
class ProgrammePdfParserTest extends TestCase
{
    private const SAMPLE = <<<'TXT'
        PROGRAMME DES CONFÉRENCES EXPOSANTS
        Page 1 / 3
        Mardi 2 février 2027
        10h30 – 11h30 Séance inaugurale
        Allocutions officielles
        Panel 1 : Froid durable et transition énergétique
        Les acteurs du secteur débattent des enjeux du froid durable.
        • Réglementation des fluides
        • Efficacité énergétique
        Panel 2
        Chaîne du froid et sécurité alimentaire
        13h00 – 14h30 Pause déjeuner
        Mercredi 3 février 2027
        Salle de conférence
        10h30 - 11h30
        C2-1 ……………………… Disponible
        11h30 – 12h30
        C2-3 : Ebm Papst ………… Réservé
        Thème : Ventilation haute efficacité
        pour les centrales de traitement d'air
        12h30 – 13h30 C2-4 : Daikoo Option
        Lounge des technologies
        Mardi 2 février 11h00 – 13h00 L1-1 Disponible
        Jeudi 4 février 14h00 – 16h00 L3-2 : FIRST THERM Réservé
        Jeudi 4 février
        17h00 – 18h00 Cérémonie de clôture
        TXT;

    private function sessions(): array
    {
        return app(ProgrammePdfParser::class)->parseText(self::SAMPLE);
    }

    private function byCode(string $code): array
    {
        return collect($this->sessions())->firstWhere('code', $code) ?? $this->fail("Session {$code} non trouvée.");
    }

    public function test_it_extracts_all_sessions_in_order(): void
    {
        $sessions = $this->sessions();

        $this->assertSame(
            ['ceremonie', 'panel', 'panel', 'pause', 'salle_conference', 'salle_conference', 'salle_conference', 'lounge', 'lounge', 'ceremonie'],
            array_column($sessions, 'espace')
        );
        $this->assertSame(range(1, 10), array_column($sessions, 'ordre'));
    }

    public function test_conference_slots_get_day_time_holder_and_status(): void
    {
        $free = $this->byCode('C2-1');
        $this->assertSame('2027-02-03', $free['jour']);
        $this->assertSame('10:30', $free['heure_debut']);
        $this->assertSame('11:30', $free['heure_fin']);
        $this->assertNull($free['intitule']);
        $this->assertSame('disponible', $free['statut']);

        $reserved = $this->byCode('C2-3');
        $this->assertSame('salle_conference', $reserved['espace']);
        $this->assertSame('Ebm Papst', $reserved['intitule']);
        $this->assertSame('reserve', $reserved['statut']);
        $this->assertSame('11:30', $reserved['heure_debut']);
        // « Thème : » et sa ligne de suite (coupée par la mise en page) vont dans le thème du créneau précédent.
        $this->assertSame("Ventilation haute efficacité pour les centrales de traitement d'air", $reserved['theme']);

        $option = $this->byCode('C2-4');
        $this->assertSame('Daikoo', $option['intitule']);
        $this->assertSame('option', $option['statut']);
        $this->assertSame('12:30', $option['heure_debut']);
    }

    public function test_lounge_lines_carry_day_and_time_on_the_same_line(): void
    {
        $l11 = $this->byCode('L1-1');
        $this->assertSame('lounge', $l11['espace']);
        $this->assertSame('2027-02-02', $l11['jour']);
        $this->assertSame('11:00', $l11['heure_debut']);
        $this->assertSame('13:00', $l11['heure_fin']);
        $this->assertSame('disponible', $l11['statut']);

        $l32 = $this->byCode('L3-2');
        $this->assertSame('2027-02-04', $l32['jour']);
        $this->assertSame('FIRST THERM', $l32['intitule']);
        $this->assertSame('reserve', $l32['statut']);
    }

    public function test_panels_ceremonies_and_pauses(): void
    {
        $sessions = collect($this->sessions());

        $opening = $sessions->first();
        $this->assertSame('ceremonie', $opening['espace']);
        $this->assertSame('Séance inaugurale', $opening['intitule']);
        $this->assertSame('2027-02-02', $opening['jour']);
        $this->assertSame('10:30', $opening['heure_debut']);
        $this->assertSame('Allocutions officielles', $opening['details']);

        $panel1 = $this->byCode('Panel 1');
        $this->assertSame('Froid durable et transition énergétique', $panel1['intitule']);
        // Phrase d'introduction → thème ; puces → axes de discussion.
        $this->assertSame('Les acteurs du secteur débattent des enjeux du froid durable.', $panel1['theme']);
        $this->assertSame("• Réglementation des fluides\n• Efficacité énergétique", $panel1['details']);

        // Titre du panel sur la ligne suivante.
        $this->assertSame('Chaîne du froid et sécurité alimentaire', $this->byCode('Panel 2')['intitule']);

        $pause = $sessions->firstWhere('espace', 'pause');
        $this->assertSame('Pause déjeuner', $pause['intitule']);
        $this->assertSame('13:00', $pause['heure_debut']);
        $this->assertSame('14:30', $pause['heure_fin']);

        $closing = $sessions->last();
        $this->assertSame('ceremonie', $closing['espace']);
        $this->assertSame('Cérémonie de clôture', $closing['intitule']);
        $this->assertSame('2027-02-04', $closing['jour']);
    }

    /** Texte réellement extrait du PDF « Programme Conférences Exposants & Lounge » (smalot/pdfparser). */
    public function test_real_conferences_and_lounge_pdf(): void
    {
        $sessions = collect(app(ProgrammePdfParser::class)->parseText(file_get_contents(base_path('tests/Fixtures/programme/conferences_lounge.txt'))));

        $this->assertCount(26, $sessions);
        $this->assertSame(12, $sessions->where('espace', 'salle_conference')->count());
        $this->assertSame(11, $sessions->where('espace', 'lounge')->count());
        $this->assertSame(2, $sessions->where('espace', 'pause')->count());
        $this->assertSame(1, $sessions->where('espace', 'ceremonie')->count());

        $expected = [
            'C2-1' => ['2027-02-03', '09:30', null, 'disponible'],
            'C2-2' => ['2027-02-03', '10:30', 'Media', 'reserve'],
            'C2-3' => ['2027-02-03', '11:30', 'Ebm Papst', 'reserve'],
            'C2-4' => ['2027-02-03', '14:00', 'Ventec', 'reserve'],
            'C3-3' => ['2027-02-04', '11:30', 'Alpha Refrigeration', 'reserve'],
            'C3-6' => ['2027-02-04', '16:00', null, 'disponible'],
            'L1-1' => ['2027-02-02', '11:00', null, 'disponible'],
            'L1-3' => ['2027-02-02', '15:00', 'FIRST THERM', 'reserve'],
            // Statut collé au nom dans le PDF : « Alpha RefrigerationRéservé ».
            'L2-2' => ['2027-02-03', '11:30', 'Alpha Refrigeration', 'reserve'],
            'L3-3' => ['2027-02-04', '13:30', 'AMPF', 'reserve'],
            'L3-4' => ['2027-02-04', '15:30', null, 'disponible'],
        ];

        foreach ($expected as $code => [$jour, $debut, $intitule, $statut]) {
            $session = $sessions->firstWhere('code', $code);
            $this->assertNotNull($session, $code);
            $this->assertSame([$jour, $debut, $intitule, $statut], [$session['jour'], $session['heure_debut'], $session['intitule'], $session['statut']], $code);
        }

        // Thème sur 3 lignes puis statut seul sur sa ligne.
        $this->assertSame(
            'Les solutions à haute efficacité énergétique pour le secteur HVAC, la valeur ajoutée des produits EBM Papst et la diversité de leurs applications',
            $sessions->firstWhere('code', 'C2-3')['theme']
        );

        $closing = $sessions->firstWhere('espace', 'ceremonie');
        $this->assertSame(['2027-02-04', '17:00', '17:30', 'Cérémonie de clôture et remerciements', null],
            [$closing['jour'], $closing['heure_debut'], $closing['heure_fin'], $closing['intitule'], $closing['details']]);

        // Aucun pied de page ni paragraphe explicatif pris pour une session.
        $this->assertFalse($sessions->contains(fn ($session) => str_contains((string) $session['intitule'].$session['details'].$session['theme'], 'AMPF – Association')));
    }

    /** Texte réellement extrait du PDF « Programme scientifique – panels ». */
    public function test_real_scientific_programme_pdf(): void
    {
        $sessions = collect(app(ProgrammePdfParser::class)->parseText(file_get_contents(base_path('tests/Fixtures/programme/scientifique.txt'))));

        $this->assertSame(['ceremonie', 'panel', 'pause', 'panel', 'panel', 'panel'], $sessions->pluck('espace')->all());
        $this->assertSame(['2027-02-02'], $sessions->pluck('jour')->unique()->values()->all());

        $opening = $sessions->first();
        $this->assertSame(['10:30', '11:30', 'SÉANCE INAUGURALE'], [$opening['heure_debut'], $opening['heure_fin'], $opening['intitule']]);
        $this->assertStringContainsString('En présence de :', $opening['details']);
        $this->assertStringContainsString('• M. le Ministre de l’Industrie, du Commerce, de l’Investissement et de l’Inclusion économique', $opening['details']);
        $this->assertStringContainsString('• M. le Président de la CGEM', $opening['details']);

        $panels = $sessions->where('espace', 'panel')->values();
        $this->assertSame(['Panel 1', 'Panel 2', 'Panel 3', 'Panel 4'], $panels->pluck('code')->all());
        $this->assertSame([['11:30', '12:45'], ['14:00', '15:15'], ['15:30', '16:45'], ['16:55', '17:45']],
            $panels->map(fn ($panel) => [$panel['heure_debut'], $panel['heure_fin']])->all());
        $this->assertSame([
            'THE FUTURE OF INDUSTRIAL REFRIGERATION',
            'ENERGY EFFICIENCY & DECARBONIZATION IN HVAC-R',
            'COLD CHAIN & FOOD SECURITY IN AFRICA',
            'THE FUTURE OF HVAC-R IN AFRICA: INVESTMENT, INNOVATION & LOCAL MANUFACTURING',
        ], $panels->pluck('intitule')->all());

        $this->assertSame('Vers un froid industriel plus performant, durable et économiquement compétitif.', $panels[0]['theme']);
        $this->assertSame(
            "• Fluides frigorigènes naturels : CO₂, ammoniac et propane.\n• Nouvelles technologies de compression et de refroidissement.\n• Optimisation énergétique des installations frigorifiques.\n• Réduction des coûts d’exploitation et maintenance intelligente.",
            $panels[0]['details']
        );
        // Le pied de page ne déborde pas dans les axes du dernier panel.
        $this->assertStringEndsWith('• Opportunités d’investissement, financement et développement des compétences.', $panels[3]['details']);

        $pause = $sessions->firstWhere('espace', 'pause');
        $this->assertSame(['12:45', '14:00', 'Pause déjeuner'], [$pause['heure_debut'], $pause['heure_fin'], $pause['intitule']]);
    }

    public function test_text_without_programme_returns_nothing(): void
    {
        $this->assertSame([], app(ProgrammePdfParser::class)->parseText("Bonjour\nCeci n'est pas un programme."));
    }
}
