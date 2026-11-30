<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibitor_catalog_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('exhibitor_catalog_profiles', 'company_address')) {
                $table->text('company_address')->nullable();
            }
            if (! Schema::hasColumn('exhibitor_catalog_profiles', 'manager_name')) {
                $table->string('manager_name')->nullable();
            }
            if (! Schema::hasColumn('exhibitor_catalog_profiles', 'manager_function')) {
                $table->string('manager_function')->nullable();
            }
            if (! Schema::hasColumn('exhibitor_catalog_profiles', 'manager_phone')) {
                $table->string('manager_phone', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Preserve catalog data on rollback; these columns can contain information entered after deployment.
    }
};
