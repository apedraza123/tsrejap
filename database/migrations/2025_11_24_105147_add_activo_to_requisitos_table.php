<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddActivoToRequisitosTable extends Migration
{
    public function up(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            $table->boolean('activo')->default(true); // Agregar la columna 'activo'
        });
    }

    public function down(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            $table->dropColumn('activo'); // Eliminar la columna 'activo'
        });
    }
}