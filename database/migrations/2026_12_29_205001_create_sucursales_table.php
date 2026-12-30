<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sucursales')) {
            return;
        }

        Schema::create('sucursales', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            $table->string('departamento', 80)->index('idx_sucursales_departamento');
            $table->string('direccion', 255)->nullable();
            $table->string('timezone', 64)->default('America/La_Paz');
            $table->time('hora_apertura_reserva')->default('07:00:00');
            $table->time('hora_cierre_reserva')->default('18:30:00');
            $table->unsignedTinyInteger('dias_habiles_visibles')->default(5);
            $table->unsignedTinyInteger('ratio_preferencial')->default(2);
            $table->boolean('activo')->default(true)->index('idx_sucursales_activo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sucursales');
    }
};
