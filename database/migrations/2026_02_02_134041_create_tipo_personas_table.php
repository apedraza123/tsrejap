<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   
    public function up()
{
    Schema::create('tipos_personas', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');       // Ejemplo: "Adulto Mayor"
        $table->string('sigla', 2);     // Guardaremos 'N', 'A', 'D', 'M' para el script de traducción
        $table->integer('prioridad');   // Aquí el administrador pondrá 1, 2, 3... el número más bajo se atiende primero
        $table->string('color_badge');  // Ejemplo: '#fef3c7' o el CSS del color
        $table->boolean('activo')->default(true);
        $table->timestamps();
    });
}
};
