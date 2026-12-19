<?php

namespace Tests\Unit;

use App\Http\Controllers\TillsProcess\TillsProcessController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TillsProcessTest extends TestCase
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

        // SQLite no aplica claves foraneas por defecto; hay que activarlas
        // para reproducir el fallo real de PostgreSQL.
        Schema::enableForeignKeyConstraints();

        Schema::create('till_types', function (Blueprint $table) {
            $table->id();
            $table->string('till_type_desc');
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

        Schema::create('account_plans', function (Blueprint $table) {
            $table->id();
            $table->string('account_desc');
            $table->string('account_code');
            $table->timestamps();
        });

        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            $table->string('person_fname');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('till_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('till_id');
            $table->unsignedBigInteger('person_id');
            $table->unsignedBigInteger('account_p_id');
            $table->string('td_desc');
            $table->string('td_amount');
            $table->date('td_date');
            $table->boolean('td_type');
            $table->unsignedBigInteger('ref_id')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('person_id')->references('id')->on('persons');
            $table->foreign('account_p_id')->references('id')->on('account_plans');
        });

        Schema::create('till_detail_proof_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('till_detail_id');
            $table->unsignedBigInteger('proof_payment_id');
            $table->string('td_pr_desc');
            $table->timestamps();
        });

        Schema::create('proof_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_type_id');
            $table->timestamps();
        });

        DB::table('account_plans')->insert([
            ['id' => 1, 'account_desc' => 'Activo', 'account_code' => 'A'],
        ]);
        DB::table('persons')->insert(['id' => 1, 'person_fname' => 'Juan']);
        DB::table('proof_payments')->insert(['id' => 1, 'payment_type_id' => 1]);
        DB::table('tills')->insert([
            'id' => 1,
            'till_name' => 'Caja 1',
            'till_status' => null,
            't_type_id' => 1,
            'created_at' => '2026-01-01 08:00:00',
            'updated_at' => '2026-01-01 08:00:00',
        ]);
    }

    /**
     * La caja debe quedar abierta y con su movimiento de apertura persistido.
     */
    public function test_cash_opening_persists_the_till_status_and_the_detail(): void
    {
        $response = $this->openTill();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue((bool) DB::table('tills')->where('id', 1)->value('till_status'));
        $this->assertSame(1, DB::table('till_details')->where('td_desc', 'Apertura de Caja')->count());
        $this->assertSame(1, DB::table('till_detail_proof_payments')->count());
    }

    /**
     * account_p_id debe apuntar a un account_plan existente: el id 0 no existe
     * y provocaba un fallo de FK que PostgreSQL usaba para abortar la
     * transaccion, dejando la caja sin abrir pese al mensaje de exito.
     */
    public function test_cash_opening_uses_an_existing_account_plan(): void
    {
        $this->openTill();

        $this->assertSame(
            1,
            (int) DB::table('till_details')->value('account_p_id'),
            'El movimiento de caja debe usar un account_plan existente.'
        );
    }

    /**
     * Si el movimiento falla, la transaccion debe revertirse y la solicitud
     * Inertia debe volver al formulario con errores.
     */
    public function test_cash_opening_rolls_back_when_the_detail_cannot_be_saved(): void
    {
        // person_id 999 no existe -> viola la FK de till_details.person_id
        $request = Request::create('/tills/1/open', 'POST', [
            'till_id' => 1,
            'td_amount' => 150000,
            'person_id' => 999,
        ]);
        $request->headers->set('X-Inertia', 'true');
        $request->headers->set('Accept', 'text/html, application/xhtml+xml');

        $response = (new TillsProcessController())->cashOpening($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertNull(DB::table('tills')->where('id', 1)->value('till_status'));
        $this->assertSame(0, DB::table('till_details')->count());
        $this->assertSame(0, DB::table('till_detail_proof_payments')->count());
    }

    /**
     * Las solicitudes Inertia deben seguir el flujo de redireccion y flash de
     * Laravel, no recibir JSON que el adaptador no puede procesar.
     */
    public function test_inertia_requests_redirect_after_successful_cash_opening(): void
    {
        $response = $this->openTill();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue((bool) DB::table('tills')->where('id', 1)->value('till_status'));
    }

    public function test_json_requests_keep_a_json_response(): void
    {
        $request = Request::create('/tills/1/open', 'POST', [
            'till_id' => 1,
            'td_amount' => 150000,
            'person_id' => 1,
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = (new TillsProcessController())->cashOpening($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Caja abierta', $response->getContent());
    }

    private function openTill()
    {
        $request = Request::create('/tills/1/open', 'POST', [
            'till_id' => 1,
            'td_amount' => 150000,
            'person_id' => 1,
        ]);
        $request->headers->set('X-Inertia', 'true');
        $request->headers->set('Accept', 'text/html, application/xhtml+xml');

        return (new TillsProcessController())->cashOpening($request);
    }
}
