<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos minimos para las pruebas E2E de Playwright.
 * Corre sobre la base contalink_e2e, aislada de la de desarrollo.
 */
class E2ESeeder extends Seeder
{
    public function run(): void
    {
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
