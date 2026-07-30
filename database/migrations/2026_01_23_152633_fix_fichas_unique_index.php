<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('fichas', function (Blueprint $table) {
        // 1. Eliminamos el índice viejo que causa el error
        $table->dropUnique('uniq_fichas_servicio_fecha_numero');

        // 2. Creamos el nuevo índice que permite un "1" por cada tipo de persona
        $table->unique(['servicio_id', 'fecha_reserva', 'numero_ficha', 'tipo_persona'], 'uniq_fichas_prioridad');
    });
}

public function down()
{
    Schema::table('fichas', function (Blueprint $table) {
        $table->dropUnique('uniq_fichas_prioridad');
        $table->unique(['servicio_id', 'fecha_reserva', 'numero_ficha'], 'uniq_fichas_servicio_fecha_numero');
    });
}
};
