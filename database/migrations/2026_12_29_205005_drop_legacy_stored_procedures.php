<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS `generar_ficha`;');
        DB::unprepared('DROP PROCEDURE IF EXISTS `insertar_persona`;');
        DB::unprepared('DROP PROCEDURE IF EXISTS `obtener_fechas_llenas`;');
    }

    public function down(): void
    {
        // Los procedimientos legacy fueron reemplazados por lógica transaccional nativa en ReservaService / PreReservaService.
    }
};
