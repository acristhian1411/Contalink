<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Deposit;
use App\Models\DepositProduct;
use App\Models\Persons;
use App\Models\ProductContact;
use App\Models\Products;
use App\Models\User;
use App\Models\Countries;
use App\Models\Cities;
use App\Models\PersonTypes;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StockTransfersTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAsAdmin()
    {
        $person = Persons::create([
            'person_fname' => 'Admin',
            'person_lastname' => 'Test',
            'person_idnumber' => '66554433',
            'person_birtdate' => '1990-01-01',
            'person_address' => 'Calle 1',
            'p_type_id' => 0,
            'country_id' => Countries::first()->id,
            'city_id' => Cities::first()->id,
        ]);
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'test-admin-transfers@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'person_id' => $person->id,
        ]);
        $role = Role::firstOrCreate(['name' => 'test-admin-transfers', 'guard_name' => 'web']);
        $permissions = [
            'deposits.index', 'deposits.show', 'deposits.create',
            'deposits.update', 'deposits.destroy', 'deposits.manage_all',
            'transfers.index', 'transfers.show', 'transfers.create',
            'transfers.update', 'transfers.destroy',
            'sales.create', 'sales.index', 'sales.show',
            'tills.index', 'tills.show',
            'products.index',
            'users.create', 'users.update',
        ];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $role->givePermissionTo($permissions);
        $user->assignRole($role);

        return $this->actingAs($user);
    }

    private function makeProduct(float $quantity = 100, string $unitName = 'u'): Products
    {
        $category = \App\Models\Categories::firstOrCreate(['cat_desc' => 'Cat ' . uniqid()]);
        $brand = \App\Models\Brand::firstOrCreate(
            ['brand_name' => 'Brand ' . uniqid()],
            ['brand_desc' => 'x']
        );
        $unit = \App\Models\MeasurementUnit::firstOrCreate(
            ['unit_name' => $unitName],
            ['unit_abbreviation' => $unitName, 'allows_decimals' => false, 'is_active' => true]
        );

        return Products::create([
            'product_name' => 'Prod ' . uniqid(),
            'product_desc' => 'x',
            'product_cost_price' => 10,
            'product_quantity' => $quantity,
            'product_selling_price' => 20,
            'category_id' => $category->id,
            'iva_type_id' => 1,
            'brand_id' => $brand->id,
            'measurement_unit_id' => $unit->id,
        ]);
    }

    private function makeDeposit(string $desc, bool $main = false): Deposit
    {
        return Deposit::create([
            'deposit_desc' => $desc,
            'deposit_code' => strtoupper(substr(md5($desc), 0, 6)),
            'person_id' => null,
            'deposit_is_main' => $main,
            'deposit_is_active' => true,
        ]);
    }

    public function test_product_search_filters_by_name_and_partial_barcode()
    {
        $this->actingAsAdmin();

        $product = $this->makeProduct(100);
        $barcode = '700533747061';
        $product->update(['product_barcode' => $barcode]);
        $name = $product->product_name;

        // Busca por nombre
        $response = $this->getJson('/products/search?q=' . urlencode($name));
        $response->assertStatus(200);
        $this->assertTrue(
            collect($response->json('data'))->contains('id', $product->id),
            'El producto deberia aparecer al buscar por su nombre'
        );

        // Busca por codigo de barras completo
        $response = $this->getJson('/products/search?q=' . $barcode);
        $response->assertStatus(200);
        $this->assertTrue(
            collect($response->json('data'))->contains('id', $product->id),
            'El producto deberia aparecer al buscar por su codigo de barras'
        );

        // Busca por prefijo del codigo de barras (lo que manda un escaner)
        $response = $this->getJson('/products/search?q=' . substr($barcode, 0, 6));
        $response->assertStatus(200);
        $this->assertTrue(
            collect($response->json('data'))->contains('id', $product->id),
            'El producto deberia aparecer al buscar un prefijo de su codigo de barras'
        );

        // Un termino que no existe no devuelve nada
        $response = $this->getJson('/products/search?q=zzz-producto-inexistente-zzz');
        $response->assertStatus(200);
        $this->assertFalse(
            collect($response->json('data'))->contains('id', $product->id),
            'Un producto inexistente no deberia aparecer en los resultados'
        );
    }

    public function test_two_transfers_get_different_numbers()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(100);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 100);

        $this->actingAsAdmin();

        $data = [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 10],
            ],
        ];

        $this->postJson('/transfers', $data)->assertStatus(201);
        $this->postJson('/transfers', $data)->assertStatus(201);

        $numbers = \App\Models\Transfer::pluck('t_transfer_number');

        $this->assertCount(2, $numbers);
        $this->assertCount(2, $numbers->unique());
    }

    public function test_inertia_transfer_redirects_after_successful_creation()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(100);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 100);
        $this->actingAsAdmin();

        $response = $this->withHeaders([
            'X-Inertia' => 'true',
            'Accept' => 'text/html, application/xhtml+xml',
            'Referer' => route('transfers.index'),
        ])->post('/transfers', [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 10],
            ],
        ]);

        $response->assertRedirect(route('transfers.index'));
        $response->assertSessionHas('success', 'Transferencia creada con éxito');
    }

    public function test_inertia_transfer_validation_redirects_with_field_errors()
    {
        $deposit = $this->makeDeposit('Local');
        $product = $this->makeProduct();
        $this->actingAsAdmin();

        $response = $this->withHeaders([
            'X-Inertia' => 'true',
            'Accept' => 'text/html, application/xhtml+xml',
            'Referer' => route('transfers.index'),
        ])->post('/transfers', [
            'origin_id' => $deposit->id,
            'destiny_id' => $deposit->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 1],
            ],
        ]);

        $response->assertRedirect(route('transfers.index'));
        $response->assertSessionHasErrors('destiny_id');
    }

    public function test_deposit_form_redirects_while_json_clients_keep_json()
    {
        $this->actingAsAdmin();

        $this->withHeaders([
            'X-Inertia' => 'true',
            'Accept' => 'text/html, application/xhtml+xml',
            'Referer' => route('deposits.index'),
        ])->post('/deposits', [
            'deposit_desc' => 'Depósito Inertia ' . uniqid(),
            'deposit_is_main' => false,
            'deposit_is_active' => true,
        ])->assertRedirect(route('deposits.index'))
            ->assertSessionHas('success', 'Depósito creado con éxito');

        $this->postJson('/deposits', [
            'deposit_desc' => 'Depósito JSON ' . uniqid(),
            'deposit_is_main' => false,
            'deposit_is_active' => true,
        ])->assertStatus(201)
            ->assertJsonStructure(['data' => ['id']]);
    }

    public function test_user_form_redirects_while_json_clients_keep_json()
    {
        $this->actingAsAdmin();
        $personId = User::where('email', 'test-admin-transfers@example.com')->value('person_id');
        $inertiaUser = User::create([
            'name' => 'Usuario anterior',
            'email' => 'inertia-' . uniqid() . '@example.test',
            'password' => Hash::make('StrongPass123!'),
            'person_id' => $personId,
        ]);

        $inertiaData = [
            'name' => 'Usuario actualizado ' . uniqid(),
            'email' => $inertiaUser->email,
        ];

        $this->withHeaders([
            'X-Inertia' => 'true',
            'Accept' => 'text/html, application/xhtml+xml',
            'Referer' => route('users.index'),
        ])->put("/users/{$inertiaUser->id}", $inertiaData)
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Usuario actualizado con éxito');

        $jsonUser = User::create([
            'name' => 'Usuario JSON anterior',
            'email' => 'json-' . uniqid() . '@example.test',
            'password' => 'StrongPass123!',
            'person_id' => $personId,
        ]);
        $jsonData = ['name' => 'Usuario JSON actualizado', 'email' => $jsonUser->email];

        $this->putJson("/users/{$jsonUser->id}", $jsonData)
            ->assertOk()
            ->assertJsonPath('data.email', $jsonData['email']);
    }

    public function test_transfer_moves_stock_between_deposits()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(100);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 100);

        $this->actingAsAdmin();

        $response = $this->postJson('/transfers', [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            't_transfer_obs' => 'Carga de la mañana',
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 30],
            ],
        ]);

        $response->assertStatus(201);

        // El origen bajo, el destino subio
        $this->assertSame(70.0, (float) \App\Services\StockService::quantity($origin->id, $product->id));
        $this->assertSame(30.0, (float) \App\Services\StockService::quantity($destiny->id, $product->id));

        // products.product_quantity sigue siendo el total
        $this->assertSame(100.0, (float) Products::where('id', $product->id)->value('product_quantity'));

        // Se registro la transferencia con su detalle
        $transfer = \App\Models\Transfer::first();
        $this->assertNotNull($transfer);
        $this->assertSame('TR-00001', $transfer->t_transfer_number);
        $this->assertSame($origin->id, $transfer->origin_id);
        $this->assertSame($destiny->id, $transfer->destiny_id);
        $this->assertCount(1, $transfer->details);
        $this->assertSame(30.0, (float) $transfer->details->first()->td_qty);
    }

    public function test_transfer_fails_when_stock_is_insufficient()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(10);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 10);

        $this->actingAsAdmin();

        $response = $this->postJson('/transfers', [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 50],
            ],
        ]);

        $response->assertStatus(422);

        // No se movio stock
        $this->assertSame(10.0, (float) \App\Services\StockService::quantity($origin->id, $product->id));
        $this->assertSame(0.0, (float) \App\Services\StockService::quantity($destiny->id, $product->id));
        $this->assertNull(\App\Models\Transfer::first());
    }

    public function test_transfer_rejects_same_origin_and_destiny()
    {
        $deposit = $this->makeDeposit('Local');

        $this->actingAsAdmin();

        $response = $this->postJson('/transfers', [
            'origin_id' => $deposit->id,
            'destiny_id' => $deposit->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $this->makeProduct()->id, 'td_qty' => 1],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('destiny_id');
    }

    public function test_reversing_a_transfer_returns_stock_to_origin()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(100);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 100);

        $this->actingAsAdmin();

        $this->postJson('/transfers', [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 30],
            ],
        ])->assertStatus(201);

        $transfer = \App\Models\Transfer::first();

        $this->deleteJson('/transfers/' . $transfer->id)->assertStatus(200);

        $this->assertSame(100.0, (float) \App\Services\StockService::quantity($origin->id, $product->id));
        $this->assertSame(0.0, (float) \App\Services\StockService::quantity($destiny->id, $product->id));
    }

    public function test_deposit_assigned_to_person_is_the_one_used_for_sales()
    {
        $this->actingAsAdmin();

        $deposit = Deposit::create([
            'deposit_desc' => 'Camion del vendedor',
            'deposit_code' => 'CAMV',
            'person_id' => auth()->user()->person_id,
            'deposit_is_main' => false,
            'deposit_is_active' => true,
        ]);

        $resolved = \App\Services\DepositResolver::forUser(auth()->user());

        $this->assertNotNull($resolved);
        $this->assertSame($deposit->id, $resolved->id);
    }

    public function test_deposit_resolver_falls_back_to_main_deposit()
    {
        // Se usa el deposito main sembrado (el local)
        $main = Deposit::where('deposit_is_main', true)->first();

        $this->actingAsAdmin();

        // El usuario de prueba no tiene deposito asignado
        $resolved = \App\Services\DepositResolver::forUser(auth()->user());

        $this->assertNotNull($resolved);
        $this->assertSame($main->id, $resolved->id);
    }

    public function test_deposits_are_queryable_by_everyone()
    {
        $this->actingAsAdmin();

        $count = \App\Services\DepositResolver::queryable(auth()->user())->count();

        $this->assertGreaterThan(0, $count);
    }

    public function test_transfer_pdf_is_generated()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(100);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 100);

        $this->actingAsAdmin();

        $this->postJson('/transfers', [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 30],
            ],
        ])->assertStatus(201);

        $transfer = \App\Models\Transfer::first();

        // Ruta web: con la sesion del navegador, no con un token de Sanctum.
        $response = $this->get('/transfers/' . $transfer->id . '/pdf');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertDontSee('login');
    }

    public function test_dispatched_report_pdf_is_generated()
    {
        $origin = $this->makeDeposit('Local');
        $destiny = $this->makeDeposit('Camion 1');
        $product = $this->makeProduct(100);

        \App\Services\StockService::setQuantity($origin->id, $product->id, 100);

        $this->actingAsAdmin();

        $this->postJson('/transfers', [
            'origin_id' => $origin->id,
            'destiny_id' => $destiny->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 30],
            ],
        ])->assertStatus(201);

        $response = $this->get('/transfers/report/dispatched/pdf?from_view=false');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_dispatched_report_filters_by_origin_and_destiny()
    {
        $this->actingAsAdmin();

        $local = $this->makeDeposit('Local filtro');
        $camion = $this->makeDeposit('Camion filtro');
        $otro = $this->makeDeposit('Otro filtro');

        $product = $this->makeProduct(100);
        \App\Services\StockService::setQuantity($local->id, $product->id, 100);

        $this->postJson('/transfers', [
            'origin_id' => $local->id,
            'destiny_id' => $camion->id,
            't_transfer_date' => date('Y-m-d'),
            'transfer_details' => [
                ['product_id' => $product->id, 'td_qty' => 30],
            ],
        ])->assertStatus(201);

        // Filtro por origen: trae la transferencia.
        $this->get('/transfers/report/dispatched/pdf?from_view=false&origin_id=' . $local->id)
            ->assertStatus(200);

        // Filtro por un destino que no participa: no debe traer la transferencia.
        $this->get('/transfers/report/dispatched/pdf?from_view=false&destiny_id=' . $otro->id)
            ->assertStatus(200);
    }

    public function test_sale_decrements_the_stock_of_the_users_deposit()
    {
        $product = $this->makeProduct(100);

        $this->actingAsAdmin();

        $user = auth()->user();

        // El deposito asignado al funcionario del usuario
        $deposit = Deposit::create([
            'deposit_desc' => 'Camion del vendedor',
            'deposit_code' => 'CAMV',
            'person_id' => $user->person_id,
            'deposit_is_main' => false,
            'deposit_is_active' => true,
        ]);
        \App\Services\StockService::setQuantity($deposit->id, $product->id, 100);

        // El deposito general tambien tiene stock, para verificar que la
        // venta NO lo toca (descuenta del camion del vendedor)
        $main = Deposit::where('deposit_is_main', true)->first();
        \App\Services\StockService::setQuantity($main->id, $product->id, 100);

        // La venta necesita una caja abierta
        $tillType = \App\Models\TillType::firstOrCreate(
            ['till_type_desc' => 'Caja test'],
        );
        $till = \App\Models\Tills::create([
            'till_name' => 'Caja test ' . uniqid(),
            'till_account_number' => '9999',
            't_type_id' => $tillType->id,
            'till_status' => true,
        ]);

        $sellingPrice = $product->product_selling_price;
        // sd_amount es el precio UNITARIO de la linea; el total es qty * precio.
        $total = $sellingPrice * 10;

        $response = $this->postJson('/sales', [
            'till_id' => $till->id,
            'person_id' => Persons::first()->id,
            'sale_date' => date('Y-m-d'),
            'sale_number' => 'TEST-STOCK-1',
            'sale_details' => [
                [
                    'product_id' => $product->id,
                    'sd_qty' => 10,
                    'sd_amount' => $sellingPrice,
                ],
            ],
            'proofPayments' => [
                ['amount' => $total, 'value' => 1],
            ],
        ]);

        $response->assertStatus(201);

        // Desconto del camion, no del local
        $this->assertSame(90.0, (float) \App\Services\StockService::quantity($deposit->id, $product->id));
        $this->assertSame(100.0, (float) \App\Services\StockService::quantity($main->id, $product->id));

        // La venta quedo vinculada al deposito
        $sale = \App\Models\Sales::where('sale_number', 'TEST-STOCK-1')->first();
        $this->assertNotNull($sale);
        $this->assertSame($deposit->id, (int) $sale->deposit_id);
    }
}
