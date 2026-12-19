<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('support_tickets', 'other_subject')) {
            return;
        }

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->string('other_subject', 150)->nullable()->after('category');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('support_tickets', 'other_subject')) {
            return;
        }

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropColumn('other_subject');
        });
    }
};
