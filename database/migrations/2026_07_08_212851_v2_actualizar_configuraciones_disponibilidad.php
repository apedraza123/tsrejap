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
            // Hora de apertura del sistema
            $table->time('hora_inicio_global')
                  ->default('08:00:00')
                  ->after('capacidad_global');

            // 0 = Tradicional
            // 1 = Horizonte corto
            // Escalable para futuros modos (Ej: 2 = Mismo día, 3 = Campaña, etc.)
            $table->unsignedTinyInteger('modo_reserva')
                  ->default(0)
                  ->after('hora_corte_global');

            // Cantidad de días hábiles visibles en el calendario (Solo aplica si el modo es 0)
            $table->unsignedTinyInteger('dias_habiles_visibles')
                  ->default(5)
                  ->after('modo_reserva');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropColumn([
                'hora_inicio_global',
                'modo_reserva',
                'dias_habiles_visibles'
            ]);
        });
    }
};