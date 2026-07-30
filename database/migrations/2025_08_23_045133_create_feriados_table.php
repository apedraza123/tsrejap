<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('feriados', function (Blueprint $table) {
            $table->id();
            $table->date('fecha'); // Si quieres soportar feriados móviles (con año)
            $table->string('nombre');
            $table->boolean('recurrente')->default(false); // Si es el mismo día todos los años
            $table->string('region')->nullable(); // Ejemplo: "nacional", "departamental"
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('feriados');
    }
};

