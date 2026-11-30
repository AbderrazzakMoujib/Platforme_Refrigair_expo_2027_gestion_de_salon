<?php

use App\Support\SlotCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tarif HT par espace (conférence / lounge), modifiable par le Responsable Conférences.
 * Le prix de chaque créneau reste stocké sur le créneau (slots.price_excl_tax) :
 * un changement de tarif ne s'applique qu'aux créneaux encore disponibles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spaces', function (Blueprint $table): void {
            $table->decimal('price_excl_tax', 10, 2)->nullable()->after('capacity');
            $table->foreignId('price_updated_by')->nullable()->after('price_excl_tax')->constrained('users')->nullOnDelete();
            $table->timestamp('price_updated_at')->nullable()->after('price_updated_by');
        });

        // Reprise des tarifs actuels.
        DB::table('spaces')->where('type', 'conference')->update(['price_excl_tax' => SlotCatalog::CONFERENCE_PRICE]);
        DB::table('spaces')->where('type', 'lounge')->update(['price_excl_tax' => SlotCatalog::LOUNGE_PRICE]);
    }

    public function down(): void
    {
        Schema::table('spaces', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('price_updated_by');
            $table->dropColumn(['price_excl_tax', 'price_updated_at']);
        });
    }
};
