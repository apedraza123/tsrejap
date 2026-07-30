<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            // solo si NO existe aún la columna
            if (!Schema::hasColumn('requisitos', 'servicio_id')) {
                $table->foreignId('servicio_id')
                      ->nullable()
                      ->constrained('servicios')
                      ->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            // eliminar primero la FK y luego la columna
            if (Schema::hasColumn('requisitos', 'servicio_id')) {
                $table->dropForeign(['servicio_id']);
                $table->dropColumn('servicio_id');
            }
        });
    }
};
