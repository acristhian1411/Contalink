<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Única base de datos que los tests tienen permiso de tocar.
     * Cualquier otra (incluida la de desarrollo) queda bloqueada.
     */
    protected const ALLOWED_TEST_DATABASE = 'contalink_test';

    /**
     * La preparación de la base de datos solo corre una vez por proceso.
     */
    protected static bool $testDatabasePrepared = false;

    /**
     * Intercepta el arranque de los traits de base de datos para validar la
     * base de datos ANTES de que cualquier trait ejecute migrate:fresh.
     */
    protected function setUpTraits()
    {
        $this->guardTestDatabase();

        // La base de datos se prepara antes de que DatabaseTransactions abra
        // la transaccion: si se migrara dentro, el rollback desharia el DDL.
        $this->prepareTestDatabase();

        return parent::setUpTraits();
    }

    /**
     * Evita que los tests borren la base de datos de desarrollo.
     */
    protected function guardTestDatabase(): void
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($database !== self::ALLOWED_TEST_DATABASE) {
            $this->fail(
                "Los tests solo pueden usar la base de datos '".self::ALLOWED_TEST_DATABASE."', ".
                "pero apuntan a '{$database}'. Revisa DB_DATABASE en phpunit.xml."
            );
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Prepara la base de datos de tests una sola vez por proceso:
     * la crea si no existe, la migra y la siembra con los datos de referencia.
     * Así los tests nunca necesitan ejecutar migrate:fresh y jamás tocan la
     * base de datos de desarrollo.
     */
    protected function prepareTestDatabase(): void
    {
        if (self::$testDatabasePrepared) {
            return;
        }

        self::$testDatabasePrepared = true;

        // Se migra si falta alguna tabla o si hay migraciones pendientes
        $pending = str_contains(Artisan::call('migrate:status'), 'Pending');

        if ($pending || ! Schema::hasTable('contact_types') || DB::table('contact_types')->count() === 0) {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
        }
    }
}
