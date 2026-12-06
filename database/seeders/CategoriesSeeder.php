<?php

namespace Database\Seeders;

use App\Models\Categories;
use Illuminate\Database\Seeder;

class CategoriesSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = [
            'Almacen',
            'Bebidas',
            'Bebidas Alcoholicas',
            'Bebidas no Alcoholicas',
            'Carnes',
            'Cereales',
            'Condimentos',
            'Congelados',
            'Embutidos',
            'Frutas y Verduras',
            'Granos',
            'Lacteos',
            'Limpieza',
            'Mascotas',
            'Panaderia',
            'Pastas y Fideos',
            'Perfumeria',
            'Pollo',
            'Snacks',
            'Tienda',
        ];

        foreach ($categories as $category) {
            Categories::firstOrCreate(['cat_desc' => $category]);
        }
    }
}
