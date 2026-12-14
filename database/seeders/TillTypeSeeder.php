<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TillType;
class TillTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        TillType::firstOrCreate([
            'till_type_desc' => 'Caja principal',
        ]);

        TillType::firstOrCreate([
            'till_type_desc' => 'Caja chica',
        ]);
    }
}
