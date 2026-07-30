<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('personas', function (Blueprint $table) {
            // 1. Agregamos la nueva columna para saber qué documento es
            $table->string('tipo_documento', 20)->default('CI')->after('id');
            
            // 2. Cambiamos el CI numérico a texto para que acepte letras y guiones
            $table->string('ci', 30)->change();
        });
    }

    public function down()
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropColumn('tipo_documento');
            // Nota: Revertir a INT puede causar errores si ya guardaste letras, 
            // por eso es importante tener cuidado en producción.
        });
    }
};