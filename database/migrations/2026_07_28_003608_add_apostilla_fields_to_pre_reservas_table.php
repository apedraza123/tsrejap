<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecuta las migraciones.
     */
    public function up(): void
    {
        Schema::table('pre_reservas', function (Blueprint $table) {

            $table->string('codigo_apostilla', 50)
                  ->nullable()
                  ->after('email');

            $table->dateTime('fecha_emision_apostilla')
                  ->nullable()
                  ->after('codigo_apostilla');

        });
    }

    /**
     * Revierte las migraciones.
     */
    public function down(): void
    {
        Schema::table('pre_reservas', function (Blueprint $table) {

            $table->dropColumn([
                'codigo_apostilla',
                'fecha_emision_apostilla',
            ]);

        });
    }
};