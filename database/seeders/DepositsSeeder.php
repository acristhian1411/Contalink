<?php

namespace Database\Seeders;

use App\Models\Deposit;
use App\Models\DepositProduct;
use App\Models\Persons;
use App\Models\Products;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DepositsSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Crea el deposito general (local) y dos camiones con el responsable
     * asignado, y reparte el stock de los productos ya sembrados entre ellos.
     */
    public function run(): void
    {
        $local = Deposit::firstOrCreate(
            ['deposit_code' => 'LOC'],
            [
                'deposit_desc' => 'Local Central',
                'person_id' => null,
                'deposit_is_main' => true,
                'deposit_is_active' => true,
            ]
        );

        // Si ya habia un deposito principal, se queda como tal
        if (!$local->deposit_is_main) {
            Deposit::where('deposit_is_main', true)->update(['deposit_is_main' => false]);
            $local->update(['deposit_is_main' => true]);
        }

        $trucks = [
            ['code' => 'CAM1', 'desc' => 'Camion 1', 'driver' => ['Carlos', 'Mendoza', '0981230001']],
            ['code' => 'CAM2', 'desc' => 'Camion 2', 'driver' => ['Luis', 'Benitez', '0981230002']],
        ];

        foreach ($trucks as $truck) {
            $person = $this->driverPerson($truck['driver']);

            Deposit::firstOrCreate(
                ['deposit_code' => $truck['code']],
                [
                    'deposit_desc' => $truck['desc'],
                    'person_id' => $person->id,
                    'deposit_is_main' => false,
                    'deposit_is_active' => true,
                ]
            );
        }

        $this->distributeStock($local);
    }

    /**
     * Funcionario responsable del camion.
     */
    private function driverPerson(array $data): Persons
    {
        [$fname, $lname, $phone] = $data;

        $person = Persons::firstOrCreate(
            ['person_idnumber' => $phone],
            [
                'person_fname' => $fname,
                'person_lastname' => $lname,
                'person_corpname' => "{$fname} {$lname}",
                'person_birtdate' => '1990-05-15',
                'person_address' => '',
                'p_type_id' => 0,
                'country_id' => \App\Models\Countries::first()?->id,
                'city_id' => \App\Models\Cities::first()?->id,
            ]
        );

        // El celular queda registrado como contacto del funcionario
        $contactType = \App\Models\ContactType::where('cont_type_desc', 'Celular')->first();

        if ($contactType) {
            $person->contacts()->firstOrCreate([
                'contact_type_id' => $contactType->id,
                'contact_value' => $phone,
            ]);
        }

        return $person;
    }

    /**
     * Reparte el stock de los productos entre el local y los camiones.
     * El local queda con la mayor parte y cada camion con una porcion
     * representativa de la mercaderia.
     *
     * Se reinicia el stock de los depositos para que el seed sea idempotente.
     */
    private function distributeStock(Deposit $local): void
    {
        $products = Products::all();

        if ($products->isEmpty()) {
            return;
        }

        $trucks = Deposit::where('deposit_code', 'LIKE', 'CAM%')->get();

        // Se limpia el stock anterior de todos los depositos
        DepositProduct::withTrashed()->get()->each(function ($stock) {
            $stock->forceDelete();
        });

        foreach ($products as $product) {
            // Stock base en el local, segun la unidad de medida
            $localQty = $this->baseQuantity($product);

            if ($localQty <= 0) {
                continue;
            }

            StockService::setQuantity($local->id, $product->id, $localQty);

            // Se reparte una parte entre los camiones
            foreach ($trucks as $truck) {
                $truckQty = $this->truckQuantity($product, $truck->id);

                if ($truckQty > 0) {
                    StockService::setQuantity($truck->id, $product->id, $truckQty);
                }
            }
        }
    }

    /**
     * Cantidad inicial en el local.
     */
    private function baseQuantity(Products $product): float
    {
        $unit = $product->measurementUnit?->unit_name ?? 'Unidad';

        return match ($unit) {
            'Kilogramo' => 120,
            'Gramo' => 80,
            'Litro' => 90,
            'Mililitro' => 60,
            'Caja' => 25,
            'Paquete' => 70,
            default => 150,
        };
    }

    /**
     * Cantidad que se carga en cada camion. Varia por producto para que
     * los despachos no sean todos iguales.
     */
    private function truckQuantity(Products $product, int $truckId): float
    {
        // Deterministic para que el seed sea reproducible
        $variation = (crc32($product->product_name . '|' . $truckId) % 4) + 1; // 1..4

        $base = match ($product->measurementUnit?->unit_name ?? 'Unidad') {
            'Kilogramo' => 12,
            'Gramo' => 8,
            'Litro' => 10,
            'Mililitro' => 6,
            'Caja' => 3,
            'Paquete' => 8,
            default => 15,
        };

        return $base * $variation;
    }
}
