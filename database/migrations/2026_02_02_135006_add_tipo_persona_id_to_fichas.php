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
        // La creamos nullable() para que los registros de hace 2 meses (que no tienen nada)
        // y los de la semana pasada (que tienen letra) no den error.
        $table->foreignId('tipo_persona_id')
              ->nullable()
              ->after('tipo_persona') // La ponemos al lado de la vieja para comparar
              ->constrained('tipos_personas')
              ->onDelete('set null');
    });
}
};
