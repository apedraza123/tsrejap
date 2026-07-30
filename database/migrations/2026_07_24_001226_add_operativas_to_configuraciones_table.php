<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {

            // ==========================
            // TIEMPOS
            // ==========================

            $table->unsignedSmallInteger('ttl_prereserva')
                ->default(5)
                ->comment('Minutos de vigencia de la pre-reserva');

            $table->unsignedSmallInteger('ttl_otp')
                ->default(5)
                ->comment('Minutos de vigencia del código OTP');

            // ==========================
            // SEGURIDAD
            // ==========================

            $table->unsignedSmallInteger('max_intentos_otp')
                ->default(5)
                ->comment('Máximo de intentos fallidos del OTP');

            $table->unsignedSmallInteger('max_prereservas_vencidas')
                ->default(3)
                ->comment('Cantidad máxima de pre-reservas vencidas antes del bloqueo');

            $table->unsignedSmallInteger('horas_bloqueo_temporal')
                ->default(24)
                ->comment('Duración del bloqueo temporal en horas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {

            $table->dropColumn([
                'ttl_prereserva',
                'ttl_otp',
                'max_intentos_otp',
                'max_prereservas_vencidas',
                'horas_bloqueo_temporal',
            ]);
        });
    }
};