<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Persons;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // person_id es FK: tiene que existir en persons
        $person = Persons::where('person_idnumber', '=', '123456789')->first();

        $user = User::firstOrCreate(
            ['email' => 'juan@perez.com'],
            [
                'name' => 'Juan Perez',
                'password' => '123456',
                'person_id' => $person->id,
            ]
        );
        $user->assignRole('Admin');

        // Usuario de las pruebas E2E de Playwright. Usa el rol Root, que tiene
        // todos los permisos, para poder navegar todos los modulos.
        // Solo se crea en el entorno e2e: en cualquier otro seed no debe existir
        // una cuenta de administrador con credenciales conocidas.
        if (app()->environment('e2e')) {
            $e2eUser = User::firstOrCreate(
                ['email' => 'e2e@contalink.test'],
                [
                    'name' => 'E2E Test',
                    'password' => 'password123',
                    'person_id' => $person->id,
                ]
            );
            $e2eUser->assignRole('Root');
        }
    }
}
