<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catering_products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->text('composition')->nullable();
            $table->string('category', 100);
            $table->string('kind', 20)->default('individual');
            $table->decimal('price_mad', 12, 2)->nullable();
            $table->decimal('price_eur', 12, 2)->nullable();
            $table->string('price_basis_mad', 20)->default('reference');
            $table->string('price_basis_eur', 20)->default('reference');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_available')->default(true)->index();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('catering_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('exhibitor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('commercial_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('exhibitor_company_snapshot', 191);
            $table->string('commercial_name_snapshot', 191)->nullable();
            $table->date('consumption_date')->index();
            $table->string('pickup_name', 191);
            $table->string('pickup_phone', 50);
            $table->string('stand_number', 80)->nullable();
            $table->string('status', 30)->default('registered')->index();
            $table->decimal('total_reference', 12, 2)->nullable();
            $table->char('currency', 3)->default('MAD');
            $table->timestamps();
            $table->index(['consumption_date', 'status'], 'cat_orders_day_status_idx');
        });

        Schema::create('catering_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('catering_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('catering_product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot', 191);
            $table->text('composition_snapshot')->nullable();
            $table->json('options_snapshot')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->decimal('line_total', 12, 2)->nullable();
            $table->char('currency', 3)->default('MAD');
            $table->string('price_basis', 20)->default('reference');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['catering_product_id', 'created_at'], 'cat_items_product_created_idx');
        });

        Schema::create('catering_order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('catering_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 60);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['catering_order_id', 'created_at'], 'cat_events_order_created_idx');
        });

        Schema::create('catering_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedSmallInteger('minimum_lead_days')->default(3);
            $table->time('cutoff_time')->nullable();
            $table->string('timezone', 64)->default('Africa/Casablanca');
            $table->timestamps();
        });

        DB::table('catering_settings')->insertOrIgnore([
            'id' => 1,
            'minimum_lead_days' => 3,
            'cutoff_time' => null,
            'timezone' => 'Africa/Casablanca',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $now = now();
        DB::table('catering_products')->insertOrIgnore([
            ['code' => 'BOX-LUNCH-CLASSIC', 'name' => 'Box Déjeuner Classique', 'description' => null, 'composition' => null, 'category' => 'Formule déjeuner', 'kind' => 'individual', 'price_mad' => '65.00', 'price_eur' => null, 'price_basis_mad' => 'reference', 'price_basis_eur' => 'reference', 'is_active' => true, 'is_available' => true, 'image_path' => null, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'BOX-LUNCH-PREMIUM', 'name' => 'Box Déjeuner Premium', 'description' => null, 'composition' => null, 'category' => 'Formule déjeuner', 'kind' => 'individual', 'price_mad' => '75.00', 'price_eur' => null, 'price_basis_mad' => 'reference', 'price_basis_eur' => 'reference', 'is_active' => true, 'is_available' => true, 'image_path' => null, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'PACK-BREAKFAST', 'name' => 'Pack Petit Déjeuner', 'description' => null, 'composition' => null, 'category' => 'Formule petit déjeuner', 'kind' => 'individual', 'price_mad' => '36.00', 'price_eur' => null, 'price_basis_mad' => 'reference', 'price_basis_eur' => 'reference', 'is_active' => true, 'is_available' => true, 'image_path' => null, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'COCKTAIL-NETWORKING', 'name' => 'Cocktail de Networking', 'description' => 'Prestation de groupe facturée par personne.', 'composition' => null, 'category' => 'Cocktail', 'kind' => 'group', 'price_mad' => '300.00', 'price_eur' => null, 'price_basis_mad' => 'HT', 'price_basis_eur' => 'reference', 'is_active' => true, 'is_available' => true, 'image_path' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        if ((Schema::hasTable('catering_orders') && DB::table('catering_orders')->exists())
            || (Schema::hasTable('catering_products') && DB::table('catering_products')->exists())
            || (Schema::hasTable('catering_settings') && DB::table('catering_settings')->exists())) {
            throw new RuntimeException('Rollback Catering refusé : il supprimerait le catalogue, les paramètres ou les précommandes.');
        }

        Schema::dropIfExists('catering_order_events');
        Schema::dropIfExists('catering_order_items');
        Schema::dropIfExists('catering_orders');
        Schema::dropIfExists('catering_products');
        Schema::dropIfExists('catering_settings');
    }
};
