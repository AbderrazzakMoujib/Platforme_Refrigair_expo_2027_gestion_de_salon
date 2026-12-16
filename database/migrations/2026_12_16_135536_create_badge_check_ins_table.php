
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badge_check_ins', function (Blueprint $table) {
            $table->id();

            $table->foreignId('badge_id')
                ->unique()
                ->constrained('badges')
                ->restrictOnDelete();

            $table->foreignId('badge_api_client_id')
                ->nullable()
                ->constrained('badge_api_clients')
                ->nullOnDelete();

            $table->timestamp('checked_in_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_check_ins');
    }
};
