<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ficha_counters', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->foreignId('servicio_id')->constrained('servicios')->onDelete('cascade');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            // Un contador por (fecha, servicio)
            $table->unique(['fecha', 'servicio_id'], 'uniq_ficha_counters_fecha_servicio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ficha_counters');
    }
};
