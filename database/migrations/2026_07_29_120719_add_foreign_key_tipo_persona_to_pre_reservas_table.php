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
    Schema::table('pre_reservas', function (Blueprint $table) {
        $table->foreign('tipo_persona_id')
              ->references('id')
              ->on('tipos_personas')
              ->restrictOnDelete();
    });
}

public function down(): void
{
    Schema::table('pre_reservas', function (Blueprint $table) {
        $table->dropForeign(['tipo_persona_id']);
    });
}
};
