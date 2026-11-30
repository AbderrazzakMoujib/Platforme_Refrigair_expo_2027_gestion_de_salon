<?php

namespace Tests\Feature;

use App\Models\Exhibitor;
use App\Models\ExhibitorSocialPublication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExhibitorSocialPublicationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $email,
            'is_active' => true,
        ]);
    }

    private function exhibitor(User $commercial, User $account, string $name, ?string $stand = null): Exhibitor
    {
        $exhibitor = new Exhibitor([
            'company_name' => $name,
            'contact_name' => 'Contact test',
            'email' => 'contact+'.strtolower((string) $commercial->id).'@example.test',
            'phone' => '+212600000000',
            'stand_number' => $stand,
            'authorized_badges' => 5,
        ]);
        $exhibitor->commercial_id = $commercial->id;
        $exhibitor->user()->associate($account);
        $exhibitor->save();

        return $exhibitor;
    }

    public function test_exhibitor_can_save_and_update_publication_and_stand_is_read_only(): void
    {
        Storage::fake('local');
        $commercial = $this->user('commercial', 'commercial-owner@example.test');
        $account = $this->user('exposant', 'exhibitor-account@example.test');
        $exhibitor = $this->exhibitor($commercial, $account, 'Entreprise Test', 'L-12');

        $this->actingAs($account)
            ->get(route('exhibitor.social-publication.edit'))
            ->assertOk()
            ->assertSee('À compléter')
            ->assertSee('L-12');

        $this->put(route('exhibitor.social-publication.update'), [
            'description' => "Solutions de froid industriel.\nÉquipements durables.",
            'logo' => UploadedFile::fake()->image('logo.png'),
            'stand_number' => 'HACKED',
            'commercial_id' => 9999,
        ])->assertRedirect(route('exhibitor.social-publication.edit'));

        $publication = ExhibitorSocialPublication::query()->where('exhibitor_id', $exhibitor->id)->firstOrFail();
        $this->assertTrue($publication->is_complete);
        $this->assertSame("Solutions de froid industriel.\nÉquipements durables.", $publication->description);
        $this->assertStringStartsWith('exhibitor-social-publications/logos/'.$exhibitor->id.'/', $publication->logo_path);
        Storage::disk('local')->assertExists($publication->logo_path);
        Storage::disk('public')->assertMissing($publication->logo_path);
        $this->assertSame('L-12', $exhibitor->fresh()->stand_number);
        $this->assertSame($commercial->id, $exhibitor->fresh()->commercial_id);

        $this->put(route('exhibitor.social-publication.update'), [
            'description' => 'Texte modifié, logo conservé.',
        ])->assertRedirect(route('exhibitor.social-publication.edit'));

        $this->assertDatabaseHas('exhibitor_social_publications', [
            'exhibitor_id' => $exhibitor->id,
            'logo_path' => $publication->logo_path,
            'description' => 'Texte modifié, logo conservé.',
        ]);
        Storage::disk('local')->assertExists($publication->logo_path);
        $this->get(route('exhibitor.social-publication.edit'))->assertOk()->assertSee('Complet');
    }

    public function test_png_and_pdf_are_supported_and_incomplete_publication_can_be_saved(): void
    {
        Storage::fake('local');
        $commercial = $this->user('commercial', 'commercial-pdf@example.test');
        $account = $this->user('exposant', 'exhibitor-pdf@example.test');
        $exhibitor = $this->exhibitor($commercial, $account, 'PDF Company');

        $this->actingAs($account)->put(route('exhibitor.social-publication.update'), [
            'description' => 'Description reçue avant le logo.',
        ])->assertRedirect();
        $this->assertFalse($exhibitor->socialPublication()->firstOrFail()->is_complete);

        $pdf = UploadedFile::fake()->createWithContent('logo-haute-definition.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF");
        $this->put(route('exhibitor.social-publication.update'), [
            'description' => 'Description avec logo PDF.',
            'logo' => $pdf,
        ])->assertRedirect(route('exhibitor.social-publication.edit'));

        $publication = $exhibitor->socialPublication()->firstOrFail();
        $this->assertTrue($publication->is_complete);
        $this->assertSame('pdf', pathinfo($publication->logo_path, PATHINFO_EXTENSION));
        $this->assertSame('logo-haute-definition.pdf', $publication->logo_original_name);
        Storage::disk('local')->assertExists($publication->logo_path);
        $this->actingAs($account)->get(route('exhibitor.social-publication.logo'))->assertOk()->assertHeader('content-disposition', 'attachment; filename=logo-haute-definition.pdf');
    }

    public function test_upload_validation_preserves_the_saved_logo_and_description(): void
    {
        Storage::fake('local');
        $commercial = $this->user('commercial', 'commercial-validation@example.test');
        $account = $this->user('exposant', 'exhibitor-validation@example.test');
        $exhibitor = $this->exhibitor($commercial, $account, 'Validation Company');

        $this->actingAs($account)->put(route('exhibitor.social-publication.update'), [
            'description' => 'Texte initial.',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect();
        $initial = $exhibitor->socialPublication()->firstOrFail();

        $this->put(route('exhibitor.social-publication.update'), [
            'description' => str_repeat('x', 1501),
            'logo' => UploadedFile::fake()->create('logo.svg', 20, 'image/svg+xml'),
        ])->assertSessionHasErrors(['description', 'logo']);

        $this->assertDatabaseHas('exhibitor_social_publications', [
            'exhibitor_id' => $exhibitor->id,
            'logo_path' => $initial->logo_path,
            'description' => 'Texte initial.',
        ]);
        Storage::disk('local')->assertExists($initial->logo_path);

        $this->put(route('exhibitor.social-publication.update'), [
            'description' => 'Texte conservé après dépassement.',
            'logo' => UploadedFile::fake()->image('trop-grand.png')->size(10241),
        ])->assertSessionHasErrors('logo');
        Storage::disk('local')->assertExists($initial->logo_path);
    }

    public function test_logo_replacement_removes_old_file_after_success_and_retains_it_after_invalid_upload(): void
    {
        Storage::fake('local');
        $commercial = $this->user('commercial', 'commercial-replace@example.test');
        $account = $this->user('exposant', 'exhibitor-replace@example.test');
        $exhibitor = $this->exhibitor($commercial, $account, 'Replacement Company');

        $this->actingAs($account)->put(route('exhibitor.social-publication.update'), [
            'description' => 'Texte avant remplacement.',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect();
        $oldPath = $exhibitor->socialPublication()->firstOrFail()->logo_path;

        $this->put(route('exhibitor.social-publication.update'), [
            'description' => 'Texte après tentative invalide.',
            'logo' => UploadedFile::fake()->create('malware.svg', 5, 'image/svg+xml'),
        ])->assertSessionHasErrors('logo');
        Storage::disk('local')->assertExists($oldPath);

        $this->put(route('exhibitor.social-publication.update'), [
            'description' => 'Texte après remplacement.',
            'logo' => UploadedFile::fake()->image('nouveau.png'),
        ])->assertRedirect();
        $newPath = $exhibitor->socialPublication()->firstOrFail()->logo_path;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);
    }

    public function test_commercial_and_admin_can_read_publications_but_commercial_is_scoped_to_assigned_exhibitors(): void
    {
        Storage::fake('local');
        $commercial = $this->user('commercial', 'commercial-a@example.test');
        $otherCommercial = $this->user('commercial', 'commercial-b@example.test');
        $firstAccount = $this->user('exposant', 'first-exhibitor@example.test');
        $foreignAccount = $this->user('exposant', 'foreign-exhibitor@example.test');
        $owned = $this->exhibitor($commercial, $firstAccount, 'Owned Company', 'C-01');
        $foreign = $this->exhibitor($otherCommercial, $foreignAccount, 'Foreign Company', 'C-99');
        $publication = $owned->socialPublication()->create(['description' => 'Texte de publication', 'logo_original_name' => 'logo-test.png']);
        $publication->logo_path = 'exhibitor-social-publications/logos/'.$owned->id.'/owned.png';
        $publication->save();
        Storage::disk('local')->put($publication->logo_path, 'png-content');

        $this->actingAs($commercial)->get(route('commercial.social-publications.index'))->assertOk()->assertSee('Owned Company')->assertDontSee('Foreign Company');
        $this->get(route('commercial.social-publications.show', $owned))->assertOk()->assertSee('Texte de publication');
        $this->get(route('commercial.social-publications.logo', $owned))->assertOk();
        $this->get(route('commercial.social-publications.show', $foreign))->assertNotFound();
        $this->get(route('commercial.social-publications.logo', $foreign))->assertNotFound();
        $this->get(route('admin.social-publications.index'))->assertForbidden();
        $this->get(route('exhibitor.social-publication.edit'))->assertForbidden();

        $admin = $this->user('admin', 'publication-admin@example.test');
        $this->actingAs($admin)->get(route('admin.social-publications.index'))->assertOk()->assertSee('Owned Company')->assertSee('Foreign Company');
        $this->get(route('admin.social-publications.show', $foreign))->assertOk();
        $this->get(route('admin.social-publications.logo', $owned))->assertOk();

        $this->actingAs($firstAccount)->get(route('admin.social-publications.index'))->assertForbidden();
        $this->get(route('commercial.social-publications.index'))->assertForbidden();
        $this->get(route('commercial.social-publications.show', $foreign))->assertForbidden();
    }

    public function test_admin_can_filter_complete_and_incomplete_publications_by_company_or_stand(): void
    {
        Storage::fake('local');
        $commercial = $this->user('commercial', 'commercial-filter@example.test');
        $completeAccount = $this->user('exposant', 'complete-filter@example.test');
        $incompleteAccount = $this->user('exposant', 'incomplete-filter@example.test');
        $complete = $this->exhibitor($commercial, $completeAccount, 'Complete Company', 'S-77');
        $incomplete = $this->exhibitor($commercial, $incompleteAccount, 'Incomplete Company', 'S-88');
        $complete->socialPublication()->create([
            'description' => 'Publication complète',
            'logo_path' => 'exhibitor-social-publications/logos/'.$complete->id.'/complete.png',
        ]);
        $incomplete->socialPublication()->create(['description' => 'Texte sans logo']);
        $admin = $this->user('admin', 'filter-admin@example.test');

        $this->actingAs($admin)->get(route('admin.social-publications.index', ['q' => 'S-77', 'status' => 'complete']))
            ->assertOk()->assertSee('Complete Company')->assertDontSee('Incomplete Company');
        $this->get(route('admin.social-publications.index', ['status' => 'incomplete']))
            ->assertOk()->assertSee('Incomplete Company')->assertDontSee('Complete Company');
    }

    public function test_guest_is_redirected_to_login_for_publication_pages(): void
    {
        $this->get(route('exhibitor.social-publication.edit'))->assertRedirect(route('login'));
        $this->get(route('commercial.social-publications.index'))->assertRedirect(route('login'));
        $this->get(route('admin.social-publications.index'))->assertRedirect(route('login'));
    }
}
