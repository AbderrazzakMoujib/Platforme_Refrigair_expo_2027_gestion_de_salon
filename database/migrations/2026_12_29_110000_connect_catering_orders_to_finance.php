<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SOURCE_FOREIGN_KEY = 'oi_catering_source_fk';
    private const SOURCE_UNIQUE = 'oi_catering_source_uq';
    private const SOURCE_CHECK = 'oi_exactly_one_source_chk';
    private const IDEMPOTENCY_UNIQUE = 'cat_orders_idempotency_uq';

    public function up(): void
    {
        if (! Schema::hasColumn('catering_orders', 'idempotency_key')) {
            Schema::table('catering_orders', function (Blueprint $table): void {
                $table->uuid('idempotency_key')->nullable();
                $table->unique('idempotency_key', self::IDEMPOTENCY_UNIQUE);
            });
        }

        if (! Schema::hasColumn('order_items', 'catering_order_item_id')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->foreignId('catering_order_item_id')->nullable()->after('visibility_option_id');
            });
        }

        if (! Schema::hasForeignKey('order_items', self::SOURCE_FOREIGN_KEY)) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->foreign('catering_order_item_id', self::SOURCE_FOREIGN_KEY)
                    ->references('id')->on('catering_order_items')->restrictOnDelete();
            });
        }

        if (! Schema::hasIndex('order_items', ['catering_order_item_id'], 'unique')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->unique('catering_order_item_id', self::SOURCE_UNIQUE);
            });
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            if ($this->hasSourceCheck()) {
                DB::statement('ALTER TABLE order_items DROP CONSTRAINT '.self::SOURCE_CHECK);
            }

            DB::statement('ALTER TABLE order_items ADD CONSTRAINT '.self::SOURCE_CHECK.' CHECK ((slot_id IS NOT NULL) + (equipment_request_item_id IS NOT NULL) + (visibility_option_id IS NOT NULL) + (catering_order_item_id IS NOT NULL) = 1)');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_items', 'catering_order_item_id')
            && DB::table('order_items')->whereNotNull('catering_order_item_id')->exists()) {
            throw new RuntimeException('Rollback Catering → Finance refusé : des lignes financières sont liées à des précommandes Catering.');
        }

        if (Schema::hasColumn('catering_orders', 'idempotency_key')
            && DB::table('catering_orders')->whereNotNull('idempotency_key')->exists()) {
            throw new RuntimeException('Rollback Catering → Finance refusé : les clés anti-doublon Catering sont utilisées.');
        }

        if (DB::connection()->getDriverName() === 'mysql' && $this->hasSourceCheck()) {
            DB::statement('ALTER TABLE order_items DROP CONSTRAINT '.self::SOURCE_CHECK);
        }

        if (Schema::hasIndex('order_items', ['catering_order_item_id'], 'unique')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->dropUnique(self::SOURCE_UNIQUE));
        }
        if (Schema::hasForeignKey('order_items', self::SOURCE_FOREIGN_KEY)) {
            Schema::table('order_items', fn (Blueprint $table) => $table->dropForeign(self::SOURCE_FOREIGN_KEY));
        }
        if (Schema::hasColumn('order_items', 'catering_order_item_id')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('catering_order_item_id'));
        }
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT '.self::SOURCE_CHECK.' CHECK ((slot_id IS NOT NULL) + (equipment_request_item_id IS NOT NULL) + (visibility_option_id IS NOT NULL) = 1)');
        }

        if (Schema::hasIndex('catering_orders', ['idempotency_key'], 'unique')) {
            Schema::table('catering_orders', fn (Blueprint $table) => $table->dropUnique(self::IDEMPOTENCY_UNIQUE));
        }
        if (Schema::hasColumn('catering_orders', 'idempotency_key')) {
            Schema::table('catering_orders', fn (Blueprint $table) => $table->dropColumn('idempotency_key'));
        }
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
