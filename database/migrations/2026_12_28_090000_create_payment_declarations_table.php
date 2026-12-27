<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL commits CREATE TABLE independently of the migration. If a later
        // index creation fails, retrying must reuse the already-created tables.
        if (! Schema::hasTable('payment_declarations')) {
            Schema::create('payment_declarations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
                $table->foreignId('order_id')->constrained()->restrictOnDelete();
                $table->foreignId('exhibitor_id')->constrained()->restrictOnDelete();
                $table->foreignId('declared_by')->constrained('users')->restrictOnDelete();
                $table->date('transfer_date');
                $table->string('bank_reference', 191)->nullable();
                $table->string('proof_path')->nullable();
                $table->string('proof_original_name')->nullable();
                $table->string('status', 24)->default('pending');
                $table->text('finance_comment')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payment_declaration_events')) {
            Schema::create('payment_declaration_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_declaration_id')->constrained()->restrictOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event', 40);
                $table->text('comment')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Check by indexed columns as older partial runs may already have the
        // equivalent Laravel-generated name. This avoids duplicate indexes.
        $this->ensureIndex('payment_declarations', ['status'], 'pdecl_status_idx');
        $this->ensureIndex('payment_declarations', ['invoice_id', 'status', 'created_at'], 'pdecl_inv_status_created_idx');
        $this->ensureIndex('payment_declarations', ['exhibitor_id', 'created_at'], 'pdecl_exhibitor_created_idx');
        $this->ensureIndex('payment_declaration_events', ['payment_declaration_id', 'created_at'], 'pde_decl_created_idx');
    }

    /** @param array<int, string> $columns */
    private function ensureIndex(string $tableName, array $columns, string $indexName): void
    {
        if (Schema::hasIndex($tableName, $columns)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
            $table->index($columns, $indexName);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_declarations') && DB::table('payment_declarations')->exists()) {
            throw new RuntimeException('Refus de supprimer l’historique des déclarations de virement pendant le rollback. Exportez et préservez les données avant un rollback manuel.');
        }

        Schema::dropIfExists('payment_declaration_events');
        Schema::dropIfExists('payment_declarations');
    }
};
