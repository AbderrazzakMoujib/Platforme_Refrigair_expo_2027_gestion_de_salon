<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sessions extraites du PDF (ou saisies à la main) pour un document du programme. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programme_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('programme_document_id')->constrained('programme_documents')->cascadeOnDelete();
            // salle_conference | lounge | panel | ceremonie | pause (App\Enums\ProgrammeEspace)
            $table->string('espace', 30);
            $table->date('jour');
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            // C2-1, L1-3, Panel 1…
            $table->string('code', 30)->nullable();
            // Exposant, titre du panel, « Pause déjeuner »…
            $table->string('intitule')->nullable();
            $table->text('theme')->nullable();
            // Axes de discussion, personnalités présentes…
            $table->text('details')->nullable();
            // disponible | reserve | option (App\Enums\ProgrammeSessionStatut)
            $table->string('statut', 20)->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();

            $table->index(['programme_document_id', 'jour', 'ordre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_sessions');
    }
};
