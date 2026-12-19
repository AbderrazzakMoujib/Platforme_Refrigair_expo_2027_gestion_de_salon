<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('exhibitors', 'parking_badges_count')) {
            return;
        }

        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->unsignedInteger('parking_badges_count')->default(0)->after('authorized_badges');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('exhibitors', 'parking_badges_count')) {
            return;
        }

        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->dropColumn('parking_badges_count');
        });
    }
};
