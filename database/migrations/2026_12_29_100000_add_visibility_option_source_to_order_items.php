<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FOREIGN_KEY = 'oi_visibility_option_fk';
    private const UNIQUE_INDEX = 'oi_order_visibility_uq';
    private const SOURCE_CHECK = 'oi_exactly_one_source_chk';

    public function up(): void
    {
        if (! Schema::hasColumn('order_items', 'visibility_option_id')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->foreignId('visibility_option_id')->nullable()->after('equipment_request_item_id');
            });
        }

        if (! Schema::hasForeignKey('order_items', self::FOREIGN_KEY)) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->foreign('visibility_option_id', self::FOREIGN_KEY)
                    ->references('id')->on('visibility_options')->restrictOnDelete();
            });
        }

        if (! Schema::hasIndex('order_items', ['order_id', 'visibility_option_id'], 'unique')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->unique(['order_id', 'visibility_option_id'], self::UNIQUE_INDEX);
            });
        }

        // SQLite cannot add a table CHECK constraint through ALTER TABLE. The
        // OrderItem model enforces this invariant in SQLite tests; MySQL/MariaDB
        // also enforce it at the database boundary.
        if (DB::connection()->getDriverName() === 'mysql' && ! $this->hasSourceCheck()) {
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT '.self::SOURCE_CHECK.' CHECK ((slot_id IS NOT NULL) + (equipment_request_item_id IS NOT NULL) + (visibility_option_id IS NOT NULL) = 1)');
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('order_items', 'visibility_option_id')) {
            return;
        }

        if (DB::table('order_items')->whereNotNull('visibility_option_id')->exists()) {
            throw new RuntimeException('Refus de supprimer des lignes de commande liées aux options de visibilité. Exportez et préservez l’historique avant une intervention manuelle.');
        }

        if (DB::connection()->getDriverName() === 'mysql' && $this->hasSourceCheck()) {
            DB::statement('ALTER TABLE order_items DROP CONSTRAINT '.self::SOURCE_CHECK);
        }

        if (Schema::hasIndex('order_items', ['order_id', 'visibility_option_id'], 'unique')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->dropUnique(self::UNIQUE_INDEX);
            });
        }

        if (Schema::hasForeignKey('order_items', self::FOREIGN_KEY)) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->dropForeign(self::FOREIGN_KEY);
            });
        }

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('visibility_option_id');
        });
    }

    private function hasSourceCheck(): bool
    {
        return DB::table('information_schema.table_constraints')
            ->where('constraint_schema', DB::connection()->getDatabaseName())
            ->where('table_name', 'order_items')
            ->where('constraint_name', self::SOURCE_CHECK)
            ->where('constraint_type', 'CHECK')
            ->exists();
    }
};
