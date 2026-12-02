<?php

namespace Database\Seeders;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeSessionStatut;
use App\Enums\ProgrammeStatut;
use App\Enums\ProgrammeType;
use App\Enums\SpaceType;
use App\Models\ProgrammeDocument;
use App\Models\Slot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Programme de démonstration :
 * - « Conférences & Lounge » : créneaux C2-1…C3-6 (3 et 4 février) et L1-1…L3-4, repris du planning ;
 * - « Programme scientifique » : séance inaugurale, panels 1 à 4 (2 février) et pauses déjeuner.
 *
 * Les titres des panels sont des exemples à remplacer par le vrai programme.
 * Relançable sans doublon : les documents de démonstration sont recréés.
 */
class ProgrammeSeeder extends Seeder
{
    private const DEMO_PREFIX = '[Démo] ';

    public function run(): void
    {
        if (Slot::query()->doesntExist()) {
            $this->call(ConferenceLoungeSeeder::class);
        }

        DB::transaction(function (): void {
            ProgrammeDocument::query()->where('titre', 'like', self::DEMO_PREFIX.'%')->each(fn ($document) => $document->delete());

            $this->conferencesLounge();
            $this->scientifique();
        });
    }

    private function conferencesLounge(): void
    {
        // Un seul document publié par type : la démo ne remplace pas un vrai programme déjà publié.
        $alreadyPublished = ProgrammeDocument::query()->publie()->where('type', ProgrammeType::ConferencesLounge->value)->exists();

        $document = ProgrammeDocument::query()->create([
            'type' => ProgrammeType::ConferencesLounge,
            'titre' => self::DEMO_PREFIX.'Conférences exposants & Lounge des technologies',
            'statut' => $alreadyPublished ? ProgrammeStatut::Brouillon : ProgrammeStatut::Publie,
            'published_at' => $alreadyPublished ? null : now(),
        ]);

        $ordre = 0;

        foreach (Slot::query()->with(['space:id,type', 'exhibitor:id,company_name'])->ordered()->get() as $slot) {
            $document->sessions()->create([
                'espace' => $slot->space->type === SpaceType::Conference ? ProgrammeEspace::SalleConference : ProgrammeEspace::Lounge,
                'jour' => $slot->date->toDateString(),
                'heure_debut' => $slot->start_label,
                'heure_fin' => $slot->end_label,
                'code' => $slot->code,
                'intitule' => $slot->status->isSold() ? $slot->holder_name : null,
                'theme' => $slot->status->isSold() ? $slot->title : null,
                'statut' => ProgrammeSessionStatut::fromSlotStatus($slot->status),
                'ordre' => ++$ordre,
            ]);
        }
    }

    private function scientifique(): void
    {
        $alreadyPublished = ProgrammeDocument::query()->publie()->where('type', ProgrammeType::Scientifique->value)->exists();

        $document = ProgrammeDocument::query()->create([
            'type' => ProgrammeType::Scientifique,
            'titre' => self::DEMO_PREFIX.'Programme scientifique & panels',
            'statut' => $alreadyPublished ? ProgrammeStatut::Brouillon : ProgrammeStatut::Publie,
            'published_at' => $alreadyPublished ? null : now(),
        ]);

        $sessions = [
            ['2027-02-02', '10:30', '11:30', ProgrammeEspace::Ceremonie, null, 'Séance inaugurale', null, 'Allocutions d’ouverture et présentation du salon.'],
            ['2027-02-02', '11:45', '13:00', ProgrammeEspace::Panel, 'Panel 1', 'Froid durable et transition énergétique', null, "Réglementation des fluides frigorigènes\nEfficacité énergétique des installations\nRetours d’expérience"],
            ['2027-02-02', '13:00', '14:30', ProgrammeEspace::Pause, null, 'Pause déjeuner', null, null],
            ['2027-02-02', '14:30', '15:30', ProgrammeEspace::Panel, 'Panel 2', 'Chaîne du froid et sécurité alimentaire', null, "Logistique frigorifique\nTraçabilité et normes"],
            ['2027-02-02', '15:45', '16:45', ProgrammeEspace::Panel, 'Panel 3', 'Climatisation et confort dans le bâtiment', null, "Bâtiments à basse consommation\nQualité de l’air intérieur"],
            ['2027-02-02', '17:00', '18:00', ProgrammeEspace::Panel, 'Panel 4', 'Formation et métiers du froid', null, "Compétences de demain\nCertification des techniciens"],
            ['2027-02-03', '13:00', '14:30', ProgrammeEspace::Pause, null, 'Pause déjeuner', null, null],
            ['2027-02-04', '13:00', '14:30', ProgrammeEspace::Pause, null, 'Pause déjeuner', null, null],
        ];

        foreach ($sessions as $ordre => [$jour, $debut, $fin, $espace, $code, $intitule, $theme, $details]) {
            $document->sessions()->create([
                'espace' => $espace,
                'jour' => $jour,
                'heure_debut' => $debut,
                'heure_fin' => $fin,
                'code' => $code,
                'intitule' => $intitule,
                'theme' => $theme,
                'details' => $details,
                'ordre' => $ordre + 1,
            ]);
        }
    }
}
