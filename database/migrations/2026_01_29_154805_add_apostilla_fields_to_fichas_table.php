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
        Schema::table('fichas', function (Blueprint $table) {
            // Agregamos los campos después de verify_code para mantener orden
            $table->string('codigo_apostilla', 50)->nullable()->after('verify_code');
            $table->dateTime('fecha_emision_apostilla')->nullable()->after('codigo_apostilla');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fichas', function (Blueprint $table) {
            // En caso de rollback, eliminamos las columnas
            $table->dropColumn(['codigo_apostilla', 'fecha_emision_apostilla']);
        });
    }
};
