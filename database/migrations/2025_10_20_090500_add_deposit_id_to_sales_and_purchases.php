<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            // El deposito del que salio la venta (NULL = venta sin deposito)
            $table->foreignId('deposit_id')->nullable()->constrained('deposits')->nullOnDelete();
        });

        Schema::table('purchases', function (Blueprint $table) {
            // El deposito al que entro la compra (NULL = compra sin deposito)
            $table->foreignId('deposit_id')->nullable()->constrained('deposits')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_id');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_id');
        });
    }
};
