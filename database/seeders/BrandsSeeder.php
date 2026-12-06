<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandsSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $brands = [
            ['name' => 'Arroz San Juan', 'desc' => 'Arroz y granos'],
            ['name' => 'Molinos del Plata', 'desc' => 'Harinas y granos'],
            ['name' => 'Fideos del Sur', 'desc' => 'Pastas y fideos'],
            ['name' => 'Lácteos La Pradera', 'desc' => 'Leche, quesos y yogures'],
            ['name' => 'Carnes del Chaco', 'desc' => 'Carnes frescas y embutidos'],
            ['name' => 'Granjeros del Norte', 'desc' => 'Pollo yhuevos'],
            ['name' => 'Sodas del Este', 'desc' => 'Bebidas gaseosas y energizantes'],
            ['name' => 'Cerveza Austral', 'desc' => 'Cervezas lager y artesanales'],
            ['name' => 'Aguas Termales', 'desc' => 'Agua mineral y bebidas isotónicas'],
            ['name' => 'Café de la Montaña', 'desc' => 'Café, té y sugaros'],
            ['name' => 'Snacks Crujientes', 'desc' => 'Galletas, papas y confites'],
            ['name' => 'Salsas del Chef', 'desc' => 'Condimentos y salsas'],
            ['name' => 'Congelados del Sur', 'desc' => 'Helados y precongelados'],
            ['name' => 'Limpieza Brillo', 'desc' => 'Productos de limpieza del hogar'],
            ['name' => 'Higiene Personal', 'desc' => 'Cuidado personal'],
            ['name' => 'Mascotas Felices', 'desc' => 'Alimento y accesorios para mascotas'],
            ['name' => 'Panadería del Barrio', 'desc' => 'Pan, galletitas y pastries'],
            ['name' => 'Pinturas.Color', 'desc' => 'Pinturas, barnices y accesorios'],
            ['name' => 'Frutas del Huerto', 'desc' => 'Frutas, verduras y legumbres'],
            ['name' => 'Tienda Todo', 'desc' => 'Varios'],
        ];

        foreach ($brands as $brand) {
            Brand::firstOrCreate(
                ['brand_name' => $brand['name']],
                ['brand_desc' => $brand['desc']]
            );
        }
    }
}
