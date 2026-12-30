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
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->time('hora_apertura_reserva')
                ->default('07:00:00')
                ->after('capacidad_global');

            $table->time('hora_cierre_reserva')
                ->default('18:30:00')
                ->after('hora_corte_global');
        });

        Schema::table('workday_rules', function (Blueprint $table) {
            $table->time('hora_apertura_reserva')
                ->nullable()
                ->after('abierto');

            $table->time('hora_cierre_reserva')
                ->nullable()
                ->after('corte_hora');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropColumn([
                'hora_apertura_reserva',
                'hora_cierre_reserva',
            ]);
        });

        Schema::table('workday_rules', function (Blueprint $table) {
            $table->dropColumn([
                'hora_apertura_reserva',
                'hora_cierre_reserva',
            ]);
        });
    }
};