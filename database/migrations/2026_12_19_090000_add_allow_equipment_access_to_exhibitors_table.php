<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('exhibitors', 'allow_equipment_access')) {
            return;
        }

        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->boolean('allow_equipment_access')->default(false)->after('stand_type');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('exhibitors', 'allow_equipment_access')) {
            return;
        }

        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->dropColumn('allow_equipment_access');
        });
    }
};
