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
    Schema::table('requisitos', function (Blueprint $table) {
        $table->boolean('activo')->default(true);  // Agrega la columna "activo" con valor por defecto true
    });
}

public function down(): void
{
    Schema::table('requisitos', function (Blueprint $table) {
        $table->dropColumn('activo');  // Elimina la columna "activo"
    });
}

};
