<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visibility_options', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 191);
            $table->text('description');
            $table->decimal('price_ht', 12, 2);
            $table->char('currency', 3)->default('MAD');
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        $now = now();
        DB::table('visibility_options')->insertOrIgnore([
            [
                'slug' => 'insertion-catalogue',
                'name' => 'Insertion catalogue',
                'description' => 'Insertion de votre entreprise dans le catalogue du Salon.',
                'price_ht' => '5000.00',
                'currency' => 'MAD',
                'image_path' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'affiche-balisage-exterieur',
                'name' => 'Affiche au niveau du balisage extérieur du Salon',
                'description' => 'Affichage d’une affiche au niveau du balisage extérieur du Salon.',
                'price_ht' => '10000.00',
                'currency' => 'MAD',
                'image_path' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'logo-tv-geantes-halls',
                'name' => 'Affichage du logo sur les TV géantes des 3 HALLS',
                'description' => 'Affichage du logo sur les TV géantes des 3 HALLS.',
                'price_ht' => '8000.00',
                'currency' => 'MAD',
                'image_path' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('order_items')
            && Schema::hasColumn('order_items', 'visibility_option_id')
            && DB::table('order_items')->whereNotNull('visibility_option_id')->exists()) {
            throw new RuntimeException('Refus de supprimer le catalogue d’options de visibilité référencé par des commandes.');
        }

        Schema::dropIfExists('visibility_options');
    }
};
