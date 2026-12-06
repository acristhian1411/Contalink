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
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->string('t_transfer_number');
            $table->foreignId('origin_id')->constrained('deposits');
            $table->foreignId('destiny_id')->constrained('deposits');
            $table->date('t_transfer_date');
            // El funcionario responsable del deposito de origen
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('t_transfer_obs')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('t_transfer_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
