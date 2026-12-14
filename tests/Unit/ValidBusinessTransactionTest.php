<?php

namespace Tests\Unit;

use App\Rules\ValidBusinessTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * sd_amount / pd_amount son el precio UNITARIO de la linea, no su total.
 * El total de la linea es amount * quantity (asi lo calculan el dashboard,
 * los reportes y el frontend). La regla debe comparar contra el precio
 * unitario y sumar amount * quantity para el total de la transaccion.
 */
class ValidBusinessTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->decimal('product_selling_price', 12, 2)->default(0);
            $table->decimal('product_cost_price', 12, 2)->default(0);
            $table->decimal('product_quantity', 12, 3)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('measurement_units', function (Blueprint $table) {
            $table->id();
            $table->string('unit_name');
            $table->boolean('allows_decimals')->default(true);
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_number')->unique();
            $table->date('sale_date');
            $table->unsignedBigInteger('person_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number')->unique();
            $table->date('purchase_date');
            $table->unsignedBigInteger('person_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tills', function (Blueprint $table) {
            $table->id();
            $table->string('till_name');
            $table->boolean('till_status')->nullable();
            $table->unsignedBigInteger('t_type_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('products')->insert([
            'id' => 4,
            'product_name' => 'Arroz Largo Fino 10 kg',
            'product_selling_price' => 10500,
            'product_cost_price' => 7800,
            'product_quantity' => 120,
        ]);
    }

    /**
     * El payload real que envia el formulario de ventas: sd_amount es el
     * precio unitario (10500) y el pago es el total de la linea (21000).
     */
    public function test_sale_accepts_unit_price_with_total_payment(): void
    {
        $validator = $this->validateSale($this->salePayload());

        $this->assertFalse($validator->fails(), $this->errorsOf($validator));
    }

    /**
     * La regla debe rechazar el total de la linea en el campo de precio
     * unitario: es el bug que rompia el guardado de ventas.
     */
    public function test_sale_rejects_line_total_sent_as_unit_price(): void
    {
        $payload = $this->salePayload();
        $payload['sale_details'][0]['sd_amount'] = 21000;

        $validator = $this->validateSale($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString(
            'parece incorrecto',
            $this->errorsOf($validator)
        );
    }

    public function test_sale_rejects_payment_below_the_line_total(): void
    {
        $payload = $this->salePayload();
        $payload['proofPayments'][0]['amount'] = '15000';

        $validator = $this->validateSale($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString(
            'no puede ser menor al total',
            $this->errorsOf($validator)
        );
    }

    public function test_sale_rejects_payment_above_the_line_total(): void
    {
        $payload = $this->salePayload();
        $payload['proofPayments'][0]['amount'] = '30000';

        $validator = $this->validateSale($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString(
            'no puede superar el total',
            $this->errorsOf($validator)
        );
    }

    /**
     * Cuando una linea es invalida no debe aparecer un error de pagos
     * calculado sobre un total que todavia no es valido.
     */
    public function test_sale_reports_only_the_relevant_error(): void
    {
        $payload = $this->salePayload();
        // 5000 esta fuera del 10% de tolerancia del precio unitario (10500)
        $payload['sale_details'][0]['sd_amount'] = 5000;

        $validator = $this->validateSale($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString(
            'parece incorrecto',
            $this->errorsOf($validator)
        );
        $this->assertStringNotContainsString(
            'La suma de los pagos',
            $this->errorsOf($validator)
        );
    }

    public function test_sale_rejects_duplicated_product(): void
    {
        $payload = $this->salePayload();
        $payload['sale_details'][] = [
            'product_id' => 4,
            'sd_qty' => 1,
            'sd_amount' => 10500,
        ];
        $payload['proofPayments'][0]['amount'] = '31500';

        $validator = $this->validateSale($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('duplicado', $this->errorsOf($validator));
    }

    public function test_sale_rejects_unknown_product(): void
    {
        $payload = $this->salePayload();
        $payload['sale_details'][0]['product_id'] = 9999;

        $validator = $this->validateSale($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('no existe', $this->errorsOf($validator));
    }

    /**
     * Las compras usan el mismo criterio: pd_amount es el costo unitario.
     */
    public function test_purchase_accepts_unit_cost_price_with_total_payment(): void
    {
        $validator = $this->validatePurchase($this->purchasePayload());

        $this->assertFalse($validator->fails(), $this->errorsOf($validator));
    }

    public function test_purchase_rejects_line_total_sent_as_unit_price(): void
    {
        $payload = $this->purchasePayload();
        $payload['purchase_details'][0]['pd_amount'] = 15600;

        $validator = $this->validatePurchase($payload);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString(
            'parece incorrecto',
            $this->errorsOf($validator)
        );
    }

    /**
     * El saldo de la caja no lo verifica la regla sino PurchasesController,
     * que usa showTillAmount (el unico calculo valido del efectivo). La regla
     * no debe inventar un saldo: usaba till_amount, que no existe.
     */
    public function test_purchase_does_not_block_on_an_unknown_till_balance(): void
    {
        $validator = $this->validatePurchase($this->purchasePayload());

        $this->assertFalse($validator->fails(), $this->errorsOf($validator));
    }

    private function salePayload(): array
    {
        return [
            'person_id' => 6,
            'sale_date' => '2026-12-06',
            'sale_number' => 'VTA-202612061836500278',
            'till_id' => 2,
            'sale_details' => [
                ['product_id' => 4, 'sd_qty' => 2, 'sd_amount' => 10500],
            ],
            'proofPayments' => [
                ['label' => 'Ninguno', 'paymentTypeDesc' => 'Efectivo', 'value' => 1, 'amount' => '21000', 'td_pr_desc' => ''],
            ],
        ];
    }

    private function purchasePayload(): array
    {
        return [
            'person_id' => 6,
            'purchase_date' => '2026-12-06',
            'purchase_number' => 'COM-202612061836500278',
            'till_id' => 2,
            'purchase_details' => [
                ['product_id' => 4, 'pd_qty' => 2, 'pd_amount' => 7800],
            ],
            'proofPayments' => [
                ['label' => 'Ninguno', 'paymentTypeDesc' => 'Efectivo', 'value' => 1, 'amount' => '15600', 'td_pr_desc' => ''],
            ],
        ];
    }

    private function validateSale(array $payload)
    {
        return $this->validate($payload, 'sale_details', 'sale');
    }

    private function validatePurchase(array $payload)
    {
        return $this->validate($payload, 'purchase_details', 'purchase');
    }

    private function validate(array $payload, string $field, string $type)
    {
        // La regla lee request()->all(), asi que hace falta una request real.
        app()->instance('request', Request::create('/x', 'POST', $payload));
        app()->make('Illuminate\Contracts\Http\Kernel')->bootstrap();

        return Validator::make($payload, [
            $field => [new ValidBusinessTransaction($type)],
        ]);
    }

    private function errorsOf($validator): string
    {
        return implode(' | ', array_merge(...array_values($validator->errors()->toArray())));
    }
}
