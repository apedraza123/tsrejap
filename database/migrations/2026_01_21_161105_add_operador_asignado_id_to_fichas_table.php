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
        $table->unsignedBigInteger('operador_asignado_id')->nullable();  // Asegúrate de que pueda ser nulo si la ficha no está asignada aún
        $table->foreign('operador_asignado_id')->references('id')->on('users');  // Suponiendo que 'users' es la tabla de operadores
    });
}

public function down()
{
    Schema::table('fichas', function (Blueprint $table) {
        $table->dropColumn('operador_asignado_id');
    });
}

};
