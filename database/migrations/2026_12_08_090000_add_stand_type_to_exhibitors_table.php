<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('exhibitors', 'stand_type')) {
            return;
        }

        Schema::table('exhibitors', function (Blueprint $table): void {
            // The default preserves equipment access for all existing exhibitors.
            $table->string('stand_type', 16)->default('equipe')->after('stand_number');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('exhibitors', 'stand_type')) {
            return;
        }

        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->dropColumn('stand_type');
        });
    }
};
