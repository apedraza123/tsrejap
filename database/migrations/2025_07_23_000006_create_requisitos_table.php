<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            // Añadir la columna servicio_id como foreign key
            $table->foreignId('servicio_id')->nullable()->constrained('servicios')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            // Si se revierte la migración, eliminar la columna servicio_id
            $table->dropForeign(['servicio_id']);
            $table->dropColumn('servicio_id');
        });
    }
};
