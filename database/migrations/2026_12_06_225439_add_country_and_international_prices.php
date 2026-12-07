<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibitors', function (Blueprint $table) {
            // Null = pays mazal ma t7eddedch.
            $table->char('country_code', 2)->nullable();
        });

        Schema::table('equipment', function (Blueprint $table) {
            // price actuel = MAD
            $table->decimal('price_eur', 12, 2)->nullable();
        });

        Schema::table('spaces', function (Blueprint $table) {
            // price_excl_tax actuel = EUR
            $table->decimal('price_mad', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('spaces', function (Blueprint $table) {
            $table->dropColumn('price_mad');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn('price_eur');
        });

        Schema::table('exhibitors', function (Blueprint $table) {
            $table->dropColumn('country_code');
        });
    }
};
