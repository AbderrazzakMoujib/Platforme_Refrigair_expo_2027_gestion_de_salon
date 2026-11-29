<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibitor_social_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exhibitor_id')->unique()->constrained()->restrictOnDelete();
            $table->string('logo_path')->nullable();
            $table->string('logo_original_name', 180)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibitor_social_publications');
    }
};
