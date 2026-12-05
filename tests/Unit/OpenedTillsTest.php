<?php

namespace Tests\Unit;

use App\Models\Tills;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OpenedTillsTest extends TestCase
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

        Schema::create('till_types', function (Blueprint $table) {
            $table->id();
            $table->string('till_type_desc');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tills', function (Blueprint $table) {
            $table->id();
            $table->string('till_name');
            $table->boolean('till_status');
            $table->unsignedBigInteger('t_type_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('till_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('till_id');
            $table->unsignedBigInteger('person_id');
            $table->string('td_desc');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_returns_open_tills_whose_current_opening_belongs_to_the_person(): void
    {
        $this->addTill(1, true);
        $this->addEvent(1, 1, 10, 'Apertura de Caja', '2026-01-01 09:00:00');

        $this->addTill(2, true);
        $this->addEvent(2, 2, 10, 'Apertura de Caja', '2026-01-01 09:00:00');
        $this->addEvent(3, 2, 10, 'Cierre de Caja', '2026-01-01 10:00:00');
        $this->addEvent(4, 2, 20, 'Apertura de Caja', '2026-01-01 11:00:00');

        $this->addTill(3, false);
        $this->addEvent(5, 3, 10, 'Apertura de Caja', '2026-01-01 09:00:00');
        $this->addEvent(6, 3, 10, 'Cierre de Caja', '2026-01-01 10:00:00');

        $this->assertSame([1], Tills::openedByPerson(10)->orderBy('tills.id')->pluck('tills.id')->all());
    }

    /**
     * El person_id 0 es un id valido (primer registro de persons), no un valor
     * ausente: la caja debe aparecer igual que con cualquier otro id.
     */
    public function test_returns_open_tills_for_person_id_zero(): void
    {
        $this->addTill(1, true);
        $this->addEvent(1, 1, 0, 'Apertura de Caja', '2026-01-01 09:00:00');

        $this->addTill(2, true);
        $this->addEvent(2, 2, 5, 'Apertura de Caja', '2026-01-01 09:00:00');

        $this->assertSame([1], Tills::openedByPerson(0)->orderBy('tills.id')->pluck('tills.id')->all());
    }

    /**
     * La rama que decide si el usuario tiene persona asociada no debe tratar
     * el id 0 como ausente: con person_id = 0 debe buscar las cajas propias.
     */
    public function test_user_with_person_id_zero_gets_their_open_tills(): void
    {
        $this->addTill(1, true);
        $this->addEvent(1, 1, 0, 'Apertura de Caja', '2026-01-01 09:00:00');

        $controller = new class extends \App\Http\Controllers\Web\WebController
        {
            public function __construct()
            {
            }

            public function userTills($user): array
            {
                return $this->getUserTills($user);
            }
        };

        $user = new class
        {
            public $person_id = 0;
        };

        $tills = $controller->userTills($user);

        $this->assertCount(1, $tills);
        $this->assertSame('Caja 1', $tills[0]['till_name']);
    }

    private function addTill(int $id, bool $isOpen): void
    {
        DB::table('tills')->insert([
            'id' => $id,
            'till_name' => "Caja {$id}",
            'till_status' => $isOpen,
            'created_at' => '2026-01-01 08:00:00',
            'updated_at' => '2026-01-01 08:00:00',
        ]);
    }

    private function addEvent(int $id, int $tillId, int $personId, string $description, string $createdAt): void
    {
        DB::table('till_details')->insert([
            'id' => $id,
            'till_id' => $tillId,
            'person_id' => $personId,
            'td_desc' => $description,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
