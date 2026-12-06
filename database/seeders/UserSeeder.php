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
    }
}
