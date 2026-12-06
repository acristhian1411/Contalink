<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Controllers\Sales\SalesController;
use App\Models\Products;
use App\Models\Brand;
use App\Models\Categories;
use App\Models\MeasurementUnit;
use App\Models\Sales;
use App\Models\SalesDetails;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;

class SalesControllerTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test that the SalesController can be instantiated
     */
    public function test_controller_can_be_instantiated()
    {
        $controller = new SalesController();
        $this->assertInstanceOf(SalesController::class, $controller);
    }

    /**
     * Test that measurement unit validation works correctly
     */
    public function test_measurement_unit_validation_in_stock_reversal()
    {
        // La unidad ya viene sembrada, se reutiliza en vez de duplicarla
        $unit = MeasurementUnit::where('unit_name', '=', 'Kilogramo')->firstOrFail();

        // Create a product with this measurement unit
        $product = $this->createProduct('Test Product', 100.5, $unit->id);

        // Verify the product has the correct measurement unit relationship
        $this->assertEquals('Kilogramo', $product->measurementUnit->unit_name);
        $this->assertTrue($product->measurementUnit->allows_decimals);

        // Test that the product can handle decimal quantities
        $this->assertEquals(100.5, $product->product_quantity);
    }

    /**
     * Test that integer-only units work correctly
     */
    public function test_integer_only_unit_validation()
    {
        // La unidad ya viene sembrada, se reutiliza en vez de duplicarla
        $unit = MeasurementUnit::where('unit_name', '=', 'Unidad')->firstOrFail();

        // Create a product with this measurement unit
        $product = $this->createProduct('Test Product Units', 50, $unit->id);

        // Verify the product has the correct measurement unit relationship
        $this->assertEquals('Unidad', $product->measurementUnit->unit_name);
        $this->assertFalse($product->measurementUnit->allows_decimals);

        // Test that the product has integer quantity
        $this->assertEquals(50, $product->product_quantity);
        $this->assertTrue(is_int($product->product_quantity) || floor($product->product_quantity) == $product->product_quantity);
    }

    /**
     * products.category_id y products.brand_id son FK, y no hay seeders para
     * esas tablas, asi que se crean los registros que necesita el test.
     */
    private function createProduct(string $name, float|int $quantity, int $measurementUnitId): Products
    {
        $category = Categories::firstOrCreate(['cat_desc' => 'Categoria de prueba']);
        $brand = Brand::firstOrCreate(
            ['brand_name' => 'Marca de prueba'],
            ['brand_desc' => 'Marca de prueba']
        );

        return Products::create([
            'product_name' => $name,
            'product_desc' => 'Test Description',
            'product_cost_price' => 10.00,
            'product_quantity' => $quantity,
            'product_selling_price' => 15.00,
            'category_id' => $category->id,
            'iva_type_id' => 1,
            'brand_id' => $brand->id,
            'measurement_unit_id' => $measurementUnitId,
        ]);
    }
}
