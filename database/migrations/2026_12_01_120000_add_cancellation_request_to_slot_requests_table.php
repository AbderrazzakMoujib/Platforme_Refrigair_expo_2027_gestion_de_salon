<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demande d'annulation envoyée par l'exposant sur une réservation déjà acceptée.
 * Seul le Responsable Conférences annule réellement (ou refuse l'annulation).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slot_requests', function (Blueprint $table): void {
            $table->timestamp('cancellation_requested_at')->nullable()->after('processed_at');
            $table->text('cancellation_reason')->nullable()->after('cancellation_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('slot_requests', function (Blueprint $table): void {
            $table->dropColumn(['cancellation_requested_at', 'cancellation_reason']);
        });
    }
};
