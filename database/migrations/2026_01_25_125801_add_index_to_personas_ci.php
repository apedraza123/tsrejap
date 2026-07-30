<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            // Creamos un índice en la columna CI para búsquedas instantáneas
            $table->index('ci'); 
            // Si también buscas mucho por el nombre, podemos indexar el nombre
            $table->index('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropIndex(['ci']);
            $table->dropIndex(['nombre']);
        });
    }
};