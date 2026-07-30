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
        Schema::table('servicios', function (Blueprint $table) {
            // Añade la columna 'descripcion'
            // Usamos text() ya que generalmente una descripción es larga y no se necesita un límite de 255 (string)
            $table->text('descripcion')->after('nombre'); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            // Elimina la columna 'descripcion' si se revierte la migración
            $table->dropColumn('descripcion');
        });
    }
};