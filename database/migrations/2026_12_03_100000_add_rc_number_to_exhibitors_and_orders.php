<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->string('rc_number', 100)->nullable()->after('company_name');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('exhibitor_rc_snapshot', 100)->nullable()->after('exhibitor_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('exhibitor_rc_snapshot');
        });

        Schema::table('exhibitors', function (Blueprint $table): void {
            $table->dropColumn('rc_number');
        });
    }
};
