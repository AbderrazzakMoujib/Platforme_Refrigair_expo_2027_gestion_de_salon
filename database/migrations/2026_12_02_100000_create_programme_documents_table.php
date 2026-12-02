<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PDF du programme déposés par le Responsable Conférences (un seul publié par type). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programme_documents', function (Blueprint $table): void {
            $table->id();
            // conferences_lounge | scientifique (App\Enums\ProgrammeType)
            $table->string('type', 30)->index();
            $table->string('titre');
            // Chemin sur le disque « public » (storage/app/public/programmes). Nul pour une saisie manuelle.
            $table->string('fichier_pdf')->nullable();
            $table->string('fichier_nom_original')->nullable();
            // brouillon | publie (App\Enums\ProgrammeStatut)
            $table->string('statut', 20)->default('brouillon')->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_documents');
    }
};
