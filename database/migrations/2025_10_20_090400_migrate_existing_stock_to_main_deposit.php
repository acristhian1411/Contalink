<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Mueve el stock existente (products.product_quantity) al deposito principal.
     * A partir de aqui la fuente de verdad del stock es deposit_products.
     */
    public function up(): void
    {
        $mainDeposit = DB::table('deposits')->where('deposit_is_main', true)->first();

        if (!$mainDeposit) {
            $mainDepositId = DB::table('deposits')->insertGetId([
                'deposit_desc' => 'Local',
                'deposit_code' => 'LOC',
                'person_id' => null,
                'deposit_is_main' => true,
                'deposit_is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $mainDepositId = $mainDeposit->id;
        }

        $products = DB::table('products')
            ->whereNotNull('product_quantity')
            ->where('product_quantity', '>', 0)
            ->select('id', 'product_quantity')
            ->get();

        foreach ($products as $product) {
            DB::table('deposit_products')->updateOrInsert(
                ['deposit_id' => $mainDepositId, 'product_id' => $product->id],
                [
                    'dp_quantity' => $product->product_quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // El stock no se puede reconstruir sin informacion historica.
        // No se borra deposit_products porque tiene su propia migracion.
        DB::table('deposits')->where('deposit_code', 'LOC')->delete();
    }
};
