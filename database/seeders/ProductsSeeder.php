<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Categories;
use App\Models\IvaType;
use App\Models\MeasurementUnit;
use App\Models\Products;
use Illuminate\Database\Seeder;

class ProductsSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Productos de una distribuidora de abarrotes con precios de venta
     * aproximados al mercado paraguayo (en guaranies).
     */
    public function run(): void
    {
        $categories = Categories::pluck('id', 'cat_desc');
        $brands = Brand::pluck('id', 'brand_name');
        $units = MeasurementUnit::pluck('id', 'unit_name');
        $ivas = IvaType::pluck('id', 'iva_type_desc');

        if (empty($categories) || empty($brands) || empty($units)) {
            $this->command?->warn('Faltan categorias, marcas o unidades. Corré esos seeders primero.');
            return;
        }

        // category, brand, unit, iva, cost, selling, name, desc
        $products = [
            ['Granos', 'Arroz San Juan', 'Kilogramo', '10%', 4500, 6200, 'Arroz Largo Fino 1 kg', 'Arroz de grano largo, bolsa de 1 kg'],
            ['Granos', 'Arroz San Juan', 'Kilogramo', '10%', 4300, 5900, 'Arroz Largo Fino 5 kg', 'Arroz de grano largo, bolsa de 5 kg'],
            ['Granos', 'Arroz San Juan', 'Kilogramo', '10%', 7800, 10500, 'Arroz Largo Fino 10 kg', 'Arroz de grano largo, bolsa de 10 kg'],
            ['Cereales', 'Café de la Montaña', 'Gramo', '10%', 18000, 24500, 'Café Molido 500 g', 'Café torrado molido, bolsa de 500 g'],
            ['Cereales', 'Café de la Montaña', 'Gramo', '10%', 32000, 43000, 'Café Molido 1 kg', 'Café torrado molido, bolsa de 1 kg'],
            ['Pastas y Fideos', 'Fideos del Sur', 'Kilogramo', '10%', 3200, 4500, 'Fideos Espaguetis 500 g', 'Fideos de trigo durum, bolsa de 500 g'],
            ['Pastas y Fideos', 'Fideos del Sur', 'Kilogramo', '10%', 5500, 7600, 'Fideos Tirabuzones 1 kg', 'Fideos de trigo durum, bolsa de 1 kg'],
            ['Lacteos', 'Lácteos La Pradera', 'Litro', '10%', 5800, 7900, 'Lecha Entera 1 L', 'Lecha entera pasteurizada'],
            ['Lacteos', 'Lácteos La Pradera', 'Kilogramo', '10%', 22000, 29000, 'Queso Gauda 1 kg', 'Queso semisilo en feca'],
            ['Lacteos', 'Lácteos La Pradera', 'Unidad', '10%', 3500, 4800, 'Yogur Natural 1 L', 'Yogur natural sin azucar'],
            ['Lacteos', 'Lácteos La Pradera', 'Unidad', 'Exentas', 12000, 16000, 'Mantequilla 250 g', 'Mantequilla sin sal'],
            ['Carnes', 'Carnes del Chaco', 'Kilogramo', '10%', 32000, 42000, 'Carne Molida 1 kg', 'Carne bovina molida fresca'],
            ['Carnes', 'Carnes del Chaco', 'Kilogramo', '10%', 38000, 49000, 'Bistec de Chuck 1 kg', 'Bistec de res para freir'],
            ['Pollo', 'Granjeros del Norte', 'Kilogramo', '10%', 14000, 18500, 'Pollo Entero', 'Pollo entero limpio y eviscerado'],
            ['Pollo', 'Granjeros del Norte', 'Kilogramo', '10%', 16500, 22000, 'Pechuga de Pollo 1 kg', 'Pechuga de pollo sin hueso'],
            ['Pollo', 'Granjeros del Norte', 'Caja', '10%', 45000, 58000, 'Huevos Blancos x 30', 'Caja de 30 huevos blancos'],
            ['Embutidos', 'Carnes del Chaco', 'Kilogramo', '10%', 21000, 27500, 'Salchicha Frankfurt 1 kg', 'Salchichas frankfurt'],
            ['Embutidos', 'Carnes del Chaco', 'Kilogramo', '10%', 24000, 31000, 'Longaniza 1 kg', 'Longaniza de cerdo'],
            ['Bebidas no Alcoholicas', 'Sodas del Este', 'Litro', '10%', 2800, 4000, 'Gaseosa Cola 1.5 L', 'Gaseosa sabor cola'],
            ['Bebidas no Alcoholicas', 'Sodas del Este', 'Litro', '10%', 2600, 3800, 'Gaseosa Naranja 1.5 L', 'Gaseosa sabor naranja'],
            ['Bebidas no Alcoholicas', 'Sodas del Este', 'Litro', '10%', 2500, 3600, 'Gaseosa Limonada 1.5 L', 'Gaseosa sabor limonada'],
            ['Bebidas no Alcoholicas', 'Aguas Termales', 'Litro', '10%', 1800, 2800, 'Agua Mineral sin Gas 1 L', 'Agua mineral sin gas'],
            ['Bebidas no Alcoholicas', 'Aguas Termales', 'Litro', '10%', 1900, 2900, 'Agua Mineral con Gas 1 L', 'Agua mineral con gas'],
            ['Bebidas no Alcoholicas', 'Aguas Termales', 'Litro', '10%', 3500, 5000, 'Gaseosa isotónica 500 ml', 'Bebida isotónica'],
            ['Bebidas Alcoholicas', 'Cerveza Austral', 'Litro', '10%', 5500, 7500, 'Cerveza Lager 1 L', 'Cerveza lager en botella'],
            ['Bebidas Alcoholicas', 'Cerveza Austral', 'Litro', '10%', 6500, 8900, 'Cerveza Artesanal IPA 1 L', 'Cerveza rubia artesanal'],
            ['Snacks', 'Snacks Crujientes', 'Paquete', '10%', 3500, 5200, 'Papas Fritas 150 g', 'Papas fritas saladas'],
            ['Snacks', 'Snacks Crujientes', 'Paquete', '10%', 2800, 4200, 'Galletas de Agua 300 g', 'Galletas de agua saladas'],
            ['Snacks', 'Snacks Crujientes', 'Paquete', '10%', 1500, 2400, 'Chocolates en Barra 40 g', 'Tableta de chocolate'],
            ['Condimentos', 'Salsas del Chef', 'Unidad', '10%', 4200, 6000, 'Mayonesa 500 g', 'Mayonesa_light'],
            ['Condimentos', 'Salsas del Chef', 'Unidad', '10%', 3800, 5400, 'Mostaza 500 g', 'Mostaza amarilla'],
            ['Condimentos', 'Salsas del Chef', 'Litro', '10%', 7500, 10500, 'Vinagre de Alcohol 1 L', 'Vinagre de alcohol'],
            ['Condimentos', 'Salsas del Chef', 'Kilogramo', '10%', 9000, 12500, 'Sal de Mar 1 kg', 'Sal de mar refinada'],
            ['Congelados', 'Congelados del Sur', 'Paquete', '10%', 11000, 15000, 'Papas Prefritas 1 kg', 'Papas prefritas congeladas'],
            ['Congelados', 'Congelados del Sur', 'Paquete', '10%', 12500, 17000, 'Pizza Congelada 4 pzas', 'Pizza lista para hornear'],
            ['Congelados', 'Congelados del Sur', 'Litro', '10%', 18000, 24000, 'Helado Crema 1 L', 'Helado de crema'],
            ['Panaderia', 'Panadería del Barrio', 'Unidad', '10%', 1200, 2000, 'Pan Tipo Cake', 'Pan de molde tipo cake'],
            ['Panaderia', 'Panadería del Barrio', 'Paquete', '10%', 2500, 3800, 'Galletitas de Soda x 8', 'Paquete de 8 galletitas'],
            ['Frutas y Verduras', 'Frutas del Huerto', 'Kilogramo', 'Exentas', 3500, 5000, 'Tomate Perita 1 kg', 'Tomate fresco perita'],
            ['Frutas y Verduras', 'Frutas del Huerto', 'Kilogramo', 'Exentas', 2500, 3800, 'Papa 1 kg', 'Papa HYSA'],
            ['Frutas y Verduras', 'Frutas del Huerto', 'Kilogramo', 'Exentas', 2200, 3200, 'Cebolla 1 kg', 'Cebolla de cabeza'],
            ['Frutas y Verduras', 'Frutas del Huerto', 'Kilogramo', 'Exentas', 6000, 8500, 'Manzana 1 kg', 'Manzana roja'],
            ['Frutas y Verduras', 'Frutas del Huerto', 'Kilogramo', 'Exentas', 5000, 7200, 'Banana 1 kg', 'Banana de mercado'],            ['Limpieza', 'Limpieza Brillo', 'Unidad', '10%', 6500, 9000, 'Detergente Liquido 1 L', 'Detergente líquido concentrado'],
            ['Limpieza', 'Limpieza Brillo', 'Unidad', '10%', 3200, 4600, 'Cloro 1 L', 'Cloro concentrado'],
            ['Limpieza', 'Limpieza Brillo', 'Unidad', '10%', 1800, 2700, 'Lavavajillas 500 ml', 'Detergente de cocina'],
            ['Limpieza', 'Limpieza Brillo', 'Paquete', '10%', 4200, 6000, 'Papel Higienico x 4', 'Papel higiénico doble hoja'],
            ['Perfumeria', 'Higiene Personal', 'Unidad', '10%', 5500, 7800, 'Jabon Liquido 500 ml', 'Jabon líquido para manos'],
            ['Perfumeria', 'Higiene Personal', 'Unidad', '10%', 7000, 9800, 'Shampoo 300 ml', 'Shampoo para el cabello'],
            ['Mascotas', 'Mascotas Felices', 'Kilogramo', '10%', 12000, 16500, 'Alimento Perro Adulto 3 kg', 'Alimento seco para perros adultos'],
            ['Mascotas', 'Mascotas Felices', 'Unidad', '10%', 2800, 4200, 'Arena Sanitaria 4 kg', 'Arena sanitary para gatos'],
            ['Tienda', 'Pinturas.Color', 'Unidad', '10%', 35000, 46000, 'Pintura Latex 1 Galon', 'Pintura látex interior'],
            ['Tienda', 'Pinturas.Color', 'Unidad', '10%', 8000, 11500, 'Rodillo 9"', 'Rodillo de pintura con mango'],
            ['Tienda', 'Tienda Todo', 'Unidad', '10%', 1500, 2500, 'Vela Parafina', 'Vela de paraffin'],
        ];

        foreach ($products as $product) {
            [$category, $brand, $unit, $iva, $cost, $selling, $name, $desc] = $product;

            $categoryId = $categories[$category] ?? null;
            $brandId = $brands[$brand] ?? null;
            $unitId = $units[$unit] ?? null;
            $ivaId = $ivas[$iva] ?? null;

            if (!$categoryId || !$unitId) {
                continue;
            }

            Products::firstOrCreate(
                ['product_name' => $name],
                [
                    'product_desc' => $desc,
                    'product_barcode' => $this->barcode($name),
                    'product_cost_price' => $cost,
                    'product_selling_price' => $selling,
                    'product_quantity' => 0,
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'measurement_unit_id' => $unitId,
                    'iva_type_id' => $ivaId,
                ]
            );
        }
    }

    /**
     * Codigo de barras ficticio pero unico, derivado del nombre.
     */
    private function barcode(string $name): string
    {
        return '7' . str_pad((string) (crc32($name) % 100000000000), 11, '0', STR_PAD_LEFT);
    }
}
