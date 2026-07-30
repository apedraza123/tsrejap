<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
{
    Schema::table('ficha_counters', function (Blueprint $table) {
        $table->char('tipo_persona', 1)->default('N')->after('servicio_id');
        
        // Eliminamos el índice viejo que solo permitía un número por día/servicio
        $table->dropUnique('uniq_ficha_counters_fecha_servicio');
        
        // Creamos el nuevo índice que permite un contador por cada tipo de persona
        $table->unique(['fecha', 'servicio_id', 'tipo_persona'], 'uniq_counters_full');
    });
}

public function down()
{
    Schema::table('ficha_counters', function (Blueprint $table) {
        $table->dropUnique('uniq_counters_full');
        $table->dropColumn('tipo_persona');
        $table->unique(['fecha', 'servicio_id'], 'uniq_ficha_counters_fecha_servicio');
    });
}
};
