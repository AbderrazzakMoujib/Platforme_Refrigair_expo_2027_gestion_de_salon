<?php

namespace Tests\Feature;

use App\Enums\ProgrammeEspace;
use App\Enums\ProgrammeStatut;
use App\Enums\ProgrammeType;
use App\Enums\SlotStatus;
use App\Models\ProgrammeDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\ProgrammeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

/** Programme : dépôt du PDF par le Responsable, extraction, publication, lecture par l'exposant. */
class ProgrammeTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function manager(): User
    {
        return User::factory()->create(['role' => 'responsable_conferences', 'is_active' => true]);
    }

    /** Vrai PDF (texte) généré avec dompdf. */
    private function programmePdf(): UploadedFile
    {
        $html = '<p>Mardi 2 février 2027</p>'
            .'<p>10h30 – 11h30 Séance inaugurale</p>'
            .'<p>Panel 1 : Froid durable</p>'
            .'<p>Axe 1 : réglementation des fluides</p>'
            .'<p>13h00 – 14h30 Pause déjeuner</p>'
            .'<p>Mercredi 3 février 2027</p>'
            .'<p>11h30 – 12h30</p>'
            .'<p>C2-3 : Ebm Papst Réservé</p>';

        return UploadedFile::fake()->createWithContent('programme.pdf', Pdf::loadHTML($html)->output());
    }

    private function document(ProgrammeType $type, ProgrammeStatut $statut, string $titre): ProgrammeDocument
    {
        $document = ProgrammeDocument::query()->create([
            'type' => $type,
            'titre' => $titre,
            'statut' => $statut,
            'published_at' => $statut === ProgrammeStatut::Publie ? now() : null,
        ]);

        $document->sessions()->create([
            'espace' => ProgrammeEspace::Panel,
            'jour' => '2027-02-02',
            'heure_debut' => '11:45',
            'heure_fin' => '13:00',
            'code' => 'Panel 1',
            'intitule' => 'Session de '.$titre,
            'ordre' => 1,
        ]);

        return $document;
    }

    public function test_only_the_conference_manager_can_upload(): void
    {
        $this->post(route('responsable-conferences.programme.store'))->assertRedirect(route('login'));

        foreach (['admin', 'commercial', 'responsable_technique'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]))
                ->post(route('responsable-conferences.programme.store'), [
                    'type' => 'scientifique', 'titre' => 'X', 'fichier_pdf' => $this->programmePdf(),
                ])
                ->assertForbidden();
        }

        $this->actingAs($this->exhibitor('ClimaTech')->user)
            ->post(route('responsable-conferences.programme.store'), [
                'type' => 'scientifique', 'titre' => 'X', 'fichier_pdf' => $this->programmePdf(),
            ])
            ->assertForbidden();

        $this->assertSame(0, ProgrammeDocument::query()->count());
    }

    public function test_upload_extracts_sessions_and_opens_the_preview(): void
    {
        $this->seedSlots();
        $this->actingAs($this->manager());

        $response = $this->post(route('responsable-conferences.programme.store'), [
            'type' => 'scientifique',
            'titre' => 'Programme scientifique v1',
            'fichier_pdf' => $this->programmePdf(),
        ]);

        $document = ProgrammeDocument::query()->firstOrFail();
        $response->assertRedirect(route('responsable-conferences.programme.edit', $document))
            ->assertSessionHas('status');

        $this->assertSame(ProgrammeStatut::Brouillon, $document->statut);
        Storage::disk('public')->assertExists($document->fichier_pdf);
        $this->assertStringStartsWith('programmes/', $document->fichier_pdf);

        $sessions = $document->sessions()->get();
        $this->assertSame(['ceremonie', 'panel', 'pause', 'salle_conference'], $sessions->pluck('espace')->map->value->all());
        $this->assertSame('Ebm Papst', $sessions->firstWhere('code', 'C2-3')->intitule);

        // La prévisualisation signale l'écart avec le planning (C2-3 est disponible en base).
        $this->get(route('responsable-conferences.programme.edit', $document))
            ->assertOk()
            ->assertSee('Séance inaugurale')
            ->assertSee('Ebm Papst')
            ->assertSee('Reprendre les statuts du planning');
    }

    public function test_upload_is_validated(): void
    {
        $this->actingAs($this->manager());

        $this->post(route('responsable-conferences.programme.store'), [
            'type' => 'autre',
            'titre' => '',
            'fichier_pdf' => UploadedFile::fake()->create('programme.docx', 100),
        ])->assertSessionHasErrors(['type', 'titre', 'fichier_pdf']);

        $this->post(route('responsable-conferences.programme.store'), [
            'type' => 'scientifique',
            'titre' => 'Trop gros',
            'fichier_pdf' => UploadedFile::fake()->create('programme.pdf', 11000, 'application/pdf'),
        ])->assertSessionHasErrors('fichier_pdf');
    }

    public function test_unreadable_pdf_allows_manual_entry_then_publication(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager);

        $this->post(route('responsable-conferences.programme.store'), [
            'type' => 'scientifique',
            'titre' => 'Saisie manuelle',
            'fichier_pdf' => UploadedFile::fake()->createWithContent('vide.pdf', '%PDF-1.4 pas un vrai pdf'),
        ])->assertSessionHas('warning');

        $document = ProgrammeDocument::query()->firstOrFail();
        $this->assertSame(0, $document->sessions()->count());

        // Publier sans session est refusé.
        $this->put(route('responsable-conferences.programme.update', $document), [
            'titre' => 'Saisie manuelle', 'action' => 'publier', 'sessions' => [],
        ])->assertSessionHasErrors('sessions');

        $this->put(route('responsable-conferences.programme.update', $document), [
            'titre' => 'Programme saisi à la main',
            'action' => 'publier',
            'sessions' => [
                ['espace' => 'panel', 'jour' => '2027-02-02', 'heure_debut' => '14:30', 'heure_fin' => '15:30', 'code' => 'Panel 2', 'intitule' => 'Chaîne du froid', 'details' => 'Axe 1'],
                ['espace' => 'pause', 'jour' => '2027-02-02', 'heure_debut' => '13:00', 'heure_fin' => '14:30', 'intitule' => 'Pause déjeuner', '_supprimer' => '1'],
                ['espace' => 'panel', 'jour' => '', 'heure_debut' => '', 'code' => '', 'intitule' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(ProgrammeStatut::Publie, $document->statut);
        $this->assertSame('Programme saisi à la main', $document->titre);
        // Ligne supprimée et ligne vide ignorées.
        $this->assertSame(['Panel 2'], $document->sessions()->pluck('code')->all());

        // Heure de fin avant le début : refusé.
        $this->put(route('responsable-conferences.programme.update', $document), [
            'titre' => 'X', 'action' => 'brouillon',
            'sessions' => [['espace' => 'panel', 'jour' => '2027-02-02', 'heure_debut' => '15:00', 'heure_fin' => '14:00', 'intitule' => 'Y']],
        ])->assertSessionHasErrors('sessions.0.heure_fin');
    }

    public function test_publishing_a_new_version_archives_the_previous_one(): void
    {
        $this->actingAs($this->manager());
        $old = $this->document(ProgrammeType::Scientifique, ProgrammeStatut::Publie, 'Ancienne version');
        $other = $this->document(ProgrammeType::ConferencesLounge, ProgrammeStatut::Publie, 'Autre type');
        $new = $this->document(ProgrammeType::Scientifique, ProgrammeStatut::Brouillon, 'Nouvelle version');

        $this->put(route('responsable-conferences.programme.update', $new), [
            'titre' => 'Nouvelle version',
            'action' => 'publier',
            'sessions' => [['espace' => 'panel', 'jour' => '2027-02-02', 'intitule' => 'Session de Nouvelle version']],
        ])->assertRedirect(route('responsable-conferences.programme.edit', $new))->assertSessionHasNoErrors();

        $this->assertSame(ProgrammeStatut::Publie, $new->fresh()->statut);
        $this->assertSame(ProgrammeStatut::Brouillon, $old->fresh()->statut);
        // Un autre type n'est pas touché.
        $this->assertSame(ProgrammeStatut::Publie, $other->fresh()->statut);

        $this->patch(route('responsable-conferences.programme.unpublish', $new))->assertRedirect();
        $this->assertSame(ProgrammeStatut::Brouillon, $new->fresh()->statut);
    }

    public function test_exhibitor_does_not_see_drafts(): void
    {
        $this->seedSlots();
        $this->document(ProgrammeType::Scientifique, ProgrammeStatut::Publie, 'Programme publié');
        $draft = $this->document(ProgrammeType::Scientifique, ProgrammeStatut::Brouillon, 'Brouillon secret');
        $draft->update(['fichier_pdf' => 'programmes/brouillon.pdf']);
        Storage::disk('public')->put('programmes/brouillon.pdf', '%PDF');

        $exhibitor = $this->exhibitor('ClimaTech');

        $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.programme.index'))
            ->assertOk()
            ->assertSee('Session de Programme publié')
            ->assertDontSee('Session de Brouillon secret');

        $this->get(route('exhibitor.programme.download', $draft))->assertForbidden();

        // Le menu de gestion reste réservé au Responsable.
        $this->get(route('responsable-conferences.programme.index'))->assertForbidden();
    }

    public function test_exhibitor_dashboard_uses_the_live_planning(): void
    {
        $this->seedSlots();
        $exhibitor = $this->exhibitor('ClimaTech');
        $other = $this->exhibitor('Autre société');

        $this->slot('C2-1')->update(['status' => SlotStatus::Reserved, 'exhibitor_id' => $exhibitor->id, 'title' => 'Notre innovation']);
        $this->slot('C2-2')->update(['status' => SlotStatus::Paid, 'exhibitor_id' => $other->id, 'title' => 'Sujet public']);
        $this->slot('C2-3')->update(['status' => SlotStatus::Option, 'exhibitor_name' => 'Prospect confidentiel']);

        $response = $this->actingAs($exhibitor->user)
            ->get(route('exhibitor.programme.index'))
            ->assertOk()
            ->assertSee('Refrigair Expo 2027 · du 2 au 4 février 2027 · OFEC Casablanca')
            ->assertSee('Mes créneaux')
            ->assertSee('Notre innovation')
            ->assertSee('Mon créneau')
            // Un créneau confirmé figure au programme public…
            ->assertSee('Autre société')
            // …mais pas le titulaire d'une option.
            ->assertDontSee('Prospect confidentiel')
            ->assertViewHas('counters', fn (array $counters) => $counters['conference_free'] === 9 && $counters['conference_taken'] === 3);

        // « Demander ce créneau » mène au formulaire existant, créneau présélectionné.
        $free = $this->slot('C3-1');
        $response->assertSee(route('exhibitor.slots.index', ['slot' => $free->id]), false);

        $this->get(route('exhibitor.slots.index', ['slot' => $free->id]))
            ->assertOk()
            ->assertSee('value="'.$free->id.'"'."\n".'                                            data-option-type="conference"', false);
    }

    public function test_seeder_builds_a_published_demo_programme(): void
    {
        $this->seed(ProgrammeSeeder::class);
        $this->seed(ProgrammeSeeder::class);

        $this->assertSame(2, ProgrammeDocument::query()->publie()->count());

        $scientific = ProgrammeDocument::query()->where('type', ProgrammeType::Scientifique->value)->firstOrFail();
        $this->assertSame(4, $scientific->sessions()->where('espace', ProgrammeEspace::Panel->value)->count());
        $this->assertTrue($scientific->sessions()->where('intitule', 'Séance inaugurale')->where('heure_debut', '10:30')->exists());

        $lounge = ProgrammeDocument::query()->where('type', ProgrammeType::ConferencesLounge->value)->firstOrFail();
        $this->assertSame(23, $lounge->sessions()->count());
    }
}
