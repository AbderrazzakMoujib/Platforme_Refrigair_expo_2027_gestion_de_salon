<?php

namespace Tests\Feature;

use App\Models\SponsorshipRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SlotFixtures;
use Tests\TestCase;

class SponsorshipMigrationRecoveryTest extends TestCase
{
    use RefreshDatabase, SlotFixtures;

    public function test_retry_repairs_missing_activity_table_and_index_without_losing_existing_requests(): void
    {
        $exhibitor = $this->exhibitor('Migration Recovery Sponsor');
        $request = $exhibitor->sponsorshipRequests()->create([
            'commercial_id' => $exhibitor->commercial_id,
            'company_name' => $exhibitor->company_name,
            'contact_name' => $exhibitor->contact_name,
            'contact_email' => $exhibitor->email,
            'sponsorship_type' => 'unspecified',
            'message' => 'Demande à préserver pendant la reprise de migration.',
            'status' => 'pending',
        ]);

        Schema::dropIfExists('sponsorship_request_activities');

        $migration = require database_path('migrations/2026_12_07_120000_create_sponsorship_request_tables.php');
        $migration->up();

        $this->assertTrue(Schema::hasTable('sponsorship_request_activities'));
        $this->assertDatabaseHas('sponsorship_requests', [
            'id' => $request->id,
            'message' => 'Demande à préserver pendant la reprise de migration.',
        ]);

        Schema::table('sponsorship_request_activities', function ($table): void {
            $table->dropIndex('sponsor_activity_request_date_idx');
        });

        $migration->up();

        $this->assertTrue(Schema::hasIndex(
            'sponsorship_request_activities',
            ['sponsorship_request_id', 'created_at']
        ));
        $this->assertSame(1, SponsorshipRequest::query()->whereKey($request->id)->count());
    }
}
