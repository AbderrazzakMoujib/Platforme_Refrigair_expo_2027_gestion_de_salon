<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catering_settings', function (Blueprint $table): void {
            $table->date('salon_starts_on')->nullable();
            $table->date('salon_ends_on')->nullable();
        });

        DB::table('catering_settings')->whereNull('salon_starts_on')->update([
            'salon_starts_on' => '2027-02-02',
            'salon_ends_on' => '2027-02-04',
        ]);
    }

    public function down(): void
    {
        Schema::table('catering_settings', function (Blueprint $table): void {
            $table->dropColumn(['salon_starts_on', 'salon_ends_on']);
        });
    }
};
