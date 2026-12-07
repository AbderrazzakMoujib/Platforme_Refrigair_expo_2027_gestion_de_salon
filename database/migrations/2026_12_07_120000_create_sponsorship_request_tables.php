<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sponsorship_requests')) {
            Schema::create('sponsorship_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exhibitor_id')->constrained()->restrictOnDelete();
            $table->foreignId('commercial_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('company_name');
            $table->string('company_logo')->nullable();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 60)->nullable();
            $table->string('sponsorship_type', 32);
            $table->string('type_detail', 160)->nullable();
            $table->decimal('budget_amount', 12, 2)->nullable();
            $table->char('budget_currency', 3)->nullable();
            $table->text('message');
            $table->string('status', 32)->default('pending');
            $table->foreignId('status_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamps();

            $table->index(['exhibitor_id', 'status']);
            $table->index(['commercial_id', 'status']);
            $table->index(['status', 'created_at']);
            });
        }

        $this->assertColumns('sponsorship_requests', [
            'id', 'exhibitor_id', 'commercial_id', 'company_name', 'company_logo',
            'contact_name', 'contact_email', 'contact_phone', 'sponsorship_type',
            'type_detail', 'budget_amount', 'budget_currency', 'message', 'status',
            'status_updated_by', 'status_updated_at', 'created_at', 'updated_at',
        ]);

        $this->ensureIndex('sponsorship_requests', ['exhibitor_id', 'status'], 'spon_req_exhibitor_status_idx');
        $this->ensureIndex('sponsorship_requests', ['commercial_id', 'status'], 'spon_req_commercial_status_idx');
        $this->ensureIndex('sponsorship_requests', ['status', 'created_at'], 'spon_req_status_created_idx');

        if (! Schema::hasTable('sponsorship_request_activities')) {
            Schema::create('sponsorship_request_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sponsorship_request_id')
                ->constrained('sponsorship_requests')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('activity_type', 32);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('body')->nullable();
            $table->timestamps();

            $table->index(
    ['sponsorship_request_id', 'created_at'],
    'sponsor_activity_request_date_idx'
);
            });
        }

        $this->assertColumns('sponsorship_request_activities', [
            'id', 'sponsorship_request_id', 'user_id', 'activity_type',
            'from_status', 'to_status', 'body', 'created_at', 'updated_at',
        ]);

        $this->ensureIndex(
            'sponsorship_request_activities',
            ['sponsorship_request_id', 'created_at'],
            'sponsor_activity_request_date_idx'
        );
    }

    private function assertColumns(string $table, array $columns): void
    {
        if (! Schema::hasColumns($table, $columns)) {
            $missing = array_values(array_filter(
                $columns,
                fn (string $column): bool => ! Schema::hasColumn($table, $column)
            ));

            throw new \RuntimeException(
                "The existing {$table} table is incomplete; missing columns: ".implode(', ', $missing).'. Migration stopped without dropping tables or rows.'
            );
        }
    }

    private function ensureIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasIndex($table, $columns)) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
                $blueprint->index($columns, $name);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsorship_request_activities');
        Schema::dropIfExists('sponsorship_requests');
    }
};
