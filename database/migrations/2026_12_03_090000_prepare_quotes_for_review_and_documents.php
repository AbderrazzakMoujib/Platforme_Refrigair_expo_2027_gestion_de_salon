<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing amounts are preserved. Nullable values allow pending requests
        // to exist while the applicable HT/TTC basis or tax rate is unconfirmed.
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('subtotal_ht', 12, 2)->nullable()->change();
            $table->decimal('tax_rate', 5, 2)->nullable()->change();
            $table->decimal('tax_amount', 12, 2)->nullable()->change();
            $table->decimal('total_ttc', 12, 2)->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('unit_price_ht', 12, 2)->nullable()->change();
            $table->decimal('subtotal_ht', 12, 2)->nullable()->change();
            $table->decimal('tax_rate', 5, 2)->nullable()->change();
            $table->decimal('tax_amount', 12, 2)->nullable()->change();
            $table->decimal('total_ttc', 12, 2)->nullable()->change();
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->decimal('amount_ht', 12, 2)->nullable()->change();
            $table->decimal('tax_amount', 12, 2)->nullable()->change();
            $table->decimal('amount_ttc', 12, 2)->nullable()->change();
            $table->foreignId('decided_by')->nullable()->after('currency')->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by');
            $table->text('decision_reason')->nullable()->after('decided_at');
        });

        Schema::create('quote_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('storage_path');
            $table->string('original_name');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['quote_id', 'version']);
            $table->index(['quote_id', 'sent_at']);
        });

        Schema::create('quote_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 40);
            $table->text('reason')->nullable();
            $table->foreignId('quote_document_id')->nullable()->constrained('quote_documents')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['quote_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_events');
        Schema::dropIfExists('quote_documents');

        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['decided_at', 'decision_reason']);
        });
    }
};
