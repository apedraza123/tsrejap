<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fichas', function (Blueprint $table) {
            // Evita duplicados por servicio + fecha + numero
            $table->unique(['servicio_id', 'fecha_reserva', 'numero_ficha'], 'uniq_fichas_servicio_fecha_numero');
        });
    }

    public function down(): void
    {
        Schema::table('fichas', function (Blueprint $table) {
            $table->dropUnique('uniq_fichas_servicio_fecha_numero');
        });
    }
};
