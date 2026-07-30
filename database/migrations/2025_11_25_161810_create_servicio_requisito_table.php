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
        // 1. Crear la tabla servicio_requisito
        Schema::create('servicio_requisito', function (Blueprint $table) {
            // 2. Definir las claves foráneas
            $table->foreignId('servicio_id')->constrained('servicios')->onDelete('cascade');
            $table->foreignId('requisito_id')->constrained('requisitos')->onDelete('cascade');
            
            // 3. Establecer la clave primaria compuesta (para asegurar que la combinación sea única)
            $table->primary(['servicio_id', 'requisito_id']);

            // 4. Marcas de tiempo (opcional, pero buena práctica si se definen en la relación del modelo)
            $table->timestamps(); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicio_requisito');
    }
};