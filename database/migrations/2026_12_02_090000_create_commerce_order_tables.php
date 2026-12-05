<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('exhibitor_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->char('currency', 3);
            $table->decimal('subtotal_ht', 12, 2);
            $table->decimal('tax_rate', 5, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('total_ttc', 12, 2);
            $table->json('pricing_snapshot');
            $table->timestamps();

            $table->index(['exhibitor_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('slot_id')->nullable()->unique()->constrained('slots')->restrictOnDelete();
            $table->foreignId('equipment_request_item_id')->nullable()->unique()->constrained('equipment_request_items')->restrictOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price_ht', 12, 2);
            $table->decimal('subtotal_ht', 12, 2);
            $table->decimal('tax_rate', 5, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('total_ttc', 12, 2);
            $table->char('currency', 3);
            $table->json('source_snapshot');
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('method', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->uuid('idempotency_key')->unique();
            $table->string('provider_reference')->nullable()->unique();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('requested')->index();
            $table->decimal('amount_ht', 12, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('amount_ttc', 12, 2);
            $table->char('currency', 3);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('refused_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
