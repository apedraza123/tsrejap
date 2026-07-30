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
        Schema::create('estados_pre_reserva', function (Blueprint $table) {
            $table->id();

            // Código interno estable (no debe cambiar)
            $table->string('codigo', 30)->unique();

            // Nombre visible para el usuario
            $table->string('nombre', 100);

            // Descripción opcional
            $table->string('descripcion', 255)->nullable();

            // Permite desactivar estados sin eliminarlos
            $table->boolean('activo')->default(true);

            // Orden para listas
            $table->unsignedTinyInteger('orden')->default(1);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('estados_pre_reserva');
    }
};