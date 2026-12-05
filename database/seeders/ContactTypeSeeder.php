<?php

namespace Database\Seeders;

use App\Models\ContactType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContactTypeSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (ContactType::count() == 0) {
            ContactType::create([
                'id' => 1,

                'cont_type_desc' => 'Celular',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            ContactType::create([
                'id' => 2,
                'cont_type_desc' => 'Correo',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            ContactType::create([
                'id' => 3,
                'cont_type_desc' => 'Telefono',
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

    }
}
