<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up()
{
    Schema::table('personas', function (Blueprint $table) {
        // Agregar campos de apellido
        $table->string('apellido_paterno')->nullable()->after('nombre');
        $table->string('apellido_materno')->nullable()->after('apellido_paterno');
    });
}

public function down()
{
    Schema::table('personas', function (Blueprint $table) {
        // Eliminar los campos si se revierte la migración
        $table->dropColumn(['apellido_paterno', 'apellido_materno']);
    });
}

};
