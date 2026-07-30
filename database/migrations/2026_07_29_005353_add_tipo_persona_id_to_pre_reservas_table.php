<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pre_reservas', function (Blueprint $table) {
            if (! Schema::hasColumn('pre_reservas', 'tipo_persona_id')) {
                $table->foreignId('tipo_persona_id')
                      ->after('servicio_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pre_reservas', function (Blueprint $table) {
            if (Schema::hasColumn('pre_reservas', 'tipo_persona_id')) {
                $table->dropColumn('tipo_persona_id');
            }
        });
    }
};