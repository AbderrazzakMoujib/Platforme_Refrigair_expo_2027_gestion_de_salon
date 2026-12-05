<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            $table->foreignId('accepted_document_id')
                ->nullable()
                ->after('accepted_at')
                ->constrained('quote_documents')
                ->restrictOnDelete();
        });

        Schema::create('quote_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['quote_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_messages');

        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('accepted_document_id');
        });
    }
};
