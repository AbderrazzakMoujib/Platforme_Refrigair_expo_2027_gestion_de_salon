<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $images = [
        'BOX-LUNCH-CLASSIC' => 'assets/catering/images/box-dejeuner-classique.webp',
        'BOX-LUNCH-PREMIUM' => 'assets/catering/images/box-dejeuner-premium.webp',
        'PACK-BREAKFAST' => 'assets/catering/images/pack-petit-dejeuner.webp',
        'COCKTAIL-NETWORKING' => 'assets/catering/images/cocktail-networking.webp',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('catering_products') || ! Schema::hasColumn('catering_products', 'image_path')) {
            return;
        }

        foreach ($this->images as $code => $path) {
            DB::table('catering_products')
                ->where('code', $code)
                ->whereNull('image_path')
                ->update(['image_path' => $path]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('catering_products') || ! Schema::hasColumn('catering_products', 'image_path')) {
            return;
        }

        foreach ($this->images as $code => $path) {
            DB::table('catering_products')
                ->where('code', $code)
                ->where('image_path', $path)
                ->update(['image_path' => null]);
        }
    }
};
