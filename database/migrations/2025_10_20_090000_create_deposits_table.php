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
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_desc');
            $table->string('deposit_code')->nullable();
            // NULL = deposito general (local). Un camion tiene el funcionario responsable.
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->boolean('deposit_is_main')->default(false);
            $table->boolean('deposit_is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
