<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call([
            CountrySeeder::class,
            AccountPlanSeeder::class,
            IvaTypeSeeder::class,
            PersonTypeSeeder::class,
            ContactTypeSeeder::class,
            PaymentTypeSeeder::class,
            ProofPaymentSeeder::class,
            MeasurementUnitsSeeder::class,
            CategoriesSeeder::class,
            BrandsSeeder::class,
            ProductsSeeder::class,
            PermissionsSeeder::class,
            PersonSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            AssignPermissionSeeder::class,
            DepositsSeeder::class,
        ]);
    }
}
