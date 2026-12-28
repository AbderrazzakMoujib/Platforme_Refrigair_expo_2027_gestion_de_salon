<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('visibility_options', 'price_mad')) {
            Schema::table('visibility_options', function (Blueprint $table): void {
                $table->decimal('price_mad', 12, 2)->nullable()->after('price_ht');
            });
        }

        if (! Schema::hasColumn('visibility_options', 'price_eur')) {
            Schema::table('visibility_options', function (Blueprint $table): void {
                $table->decimal('price_eur', 12, 2)->nullable()->after('price_mad');
            });
        }

        DB::table('visibility_options')
            ->where('currency', 'MAD')
            ->whereNull('price_mad')
            ->update(['price_mad' => DB::raw('price_ht')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('visibility_options', 'price_mad')
            && Schema::hasColumn('visibility_options', 'price_ht')
            && DB::table('visibility_options')->whereColumn('price_mad', '!=', 'price_ht')->exists()) {
            throw new RuntimeException('Refus de supprimer des tarifs MAD qui diffèrent de la colonne historique.');
        }

        if (Schema::hasColumn('visibility_options', 'price_eur')
            && DB::table('visibility_options')->whereNotNull('price_eur')->exists()) {
            throw new RuntimeException('Refus de supprimer des tarifs EUR configurés pour les options de visibilité.');
        }

        if (Schema::hasColumn('visibility_options', 'price_eur')) {
            Schema::table('visibility_options', function (Blueprint $table): void {
                $table->dropColumn('price_eur');
            });
        }

        if (Schema::hasColumn('visibility_options', 'price_mad')) {
            Schema::table('visibility_options', function (Blueprint $table): void {
                $table->dropColumn('price_mad');
            });
        }
    }
};
