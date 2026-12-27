<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_mail_outbox', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key', 191)->unique();
            $table->string('message_type', 32);
            $table->foreignId('quote_document_id')->nullable()->constrained('quote_documents')->restrictOnDelete();
            $table->foreignId('invoice_document_id')->nullable()->constrained('invoice_documents')->restrictOnDelete();
            $table->string('recipient_email');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->useCurrent();
            $table->timestamp('claimed_at')->nullable();
            $table->uuid('claim_token')->nullable()->unique();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('discarded_at')->nullable();
            $table->string('last_error', 191)->nullable();
            $table->timestamps();

            $table->index(['delivered_at', 'discarded_at', 'available_at'], 'finance_mail_outbox_pending_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('finance_mail_outbox') && DB::table('finance_mail_outbox')->exists()) {
            throw new RuntimeException('Refusing to remove pending or delivered Finance email history during rollback.');
        }

        Schema::dropIfExists('finance_mail_outbox');
    }
};
