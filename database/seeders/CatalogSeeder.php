<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Product;


class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            'Sándwiches',
            'Embutidos',
            'Bebidas',
            'Otros'
        ];
        $catIds = [];
        foreach ($cats as $c) {
            $catIds[$c] = Category::firstOrCreate(['name' => $c])->id;
        }
        // Precios de ejemplo (en centavos COP). Ajusta luego en el panel.
        $products = [
            ['Sándwiches', 'Sándwich de pavo', 1800000, 0], // $18.000
            ['Sándwiches', 'Sándwich Criollo', 1700000, 0],
            ['Sándwiches', 'Sándwich Mexicano', 1900000, 0],
            ['Sándwiches', 'Sándwich Ranchero', 1950000, 0],
            ['Embutidos', 'Chorizo', 1000000, 0],
            ['Embutidos', 'Butifarra', 900000, 0],
            ['Bebidas', 'Jugos', 800000, 0],
            ['Bebidas', 'Gaseosas', 600000, 0],
        ];
        foreach ($products as [$cat, $name, $price, $tax]) {
            Product::firstOrCreate(
                ['name' => $name],
                [
                    'category_id' => $catIds[$cat],
                    'price_pesos' => $price,
                    'tax_percent' => $tax,
                    'is_active' => true
                ]
            );
        }
    }
}
