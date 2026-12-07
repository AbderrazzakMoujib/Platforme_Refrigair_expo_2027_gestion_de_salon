<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_requests', function (Blueprint $table): void {
            $table->char('currency', 3)->nullable()->after('total_amount');
            $table->char('country_code', 2)->nullable()->after('currency');
        });

        Schema::table('slots', function (Blueprint $table): void {
            $table->char('price_currency', 3)->nullable()->after('price_excl_tax');
            $table->char('price_country_code', 2)->nullable()->after('price_currency');
        });

        Schema::create('exhibitor_country_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exhibitor_id')->constrained()->restrictOnDelete();
            $table->char('old_country_code', 2)->nullable();
            $table->char('new_country_code', 2);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('changed_by_name');
            $table->string('reason', 500);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['exhibitor_id', 'created_at']);
        });

        // Legacy stand equipment requests have always stored their reference amounts in MAD.
        DB::table('equipment_requests')->whereNull('currency')->update(['currency' => 'MAD']);

        // Before the country-based grids, every slot amount was stored in EUR. This marks
        // the existing unit without changing any previously agreed amount.
        DB::table('slots')->whereNull('price_currency')->update(['price_currency' => 'EUR']);
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibitor_country_changes');

        Schema::table('slots', function (Blueprint $table): void {
            $table->dropColumn(['price_currency', 'price_country_code']);
        });

        Schema::table('equipment_requests', function (Blueprint $table): void {
            $table->dropColumn(['currency', 'country_code']);
        });
    }
};
