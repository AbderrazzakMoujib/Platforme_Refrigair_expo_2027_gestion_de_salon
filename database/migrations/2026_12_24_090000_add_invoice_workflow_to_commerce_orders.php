<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('request_type', 20)->default('quote')->index();
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->decimal('tax_rate', 5, 2)->nullable();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('quote_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('invoice_number')->nullable()->unique();
            $table->string('status', 20)->default('requested')->index();
            $table->decimal('amount_ht', 12, 2)->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->decimal('tax_amount', 12, 2)->nullable();
            $table->decimal('amount_ttc', 12, 2)->nullable();
            $table->char('currency', 3);
            $table->timestamp('issued_at')->nullable();
            $table->date('due_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('invoice_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('storage_path');
            $table->string('original_name');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['invoice_id', 'version']);
            $table->index(['invoice_id', 'sent_at']);
        });

        Schema::create('invoice_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 40);
            $table->text('reason')->nullable();
            $table->foreignId('invoice_document_id')->nullable()->constrained('invoice_documents')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['invoice_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices') && DB::table('invoices')->exists()) {
            throw new RuntimeException('Refusing to remove invoice tables while financial history exists. Export and preserve it before a manual rollback.');
        }
        if (Schema::hasColumn('quotes', 'tax_rate') && DB::table('quotes')->whereNotNull('tax_rate')->exists()) {
            throw new RuntimeException('Refusing to remove confirmed quote tax rates during rollback.');
        }
        Schema::dropIfExists('invoice_events');
        Schema::dropIfExists('invoice_documents');
        Schema::dropIfExists('invoices');
        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropColumn('tax_rate');
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['request_type']);
            $table->dropColumn('request_type');
        });
    }
};
