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
    Schema::create('tipo_documentos', function (Blueprint $table) {
        $table->id();
        $table->string('nombre'); // Ej: Carnet de Identidad, Pasaporte
        $table->string('sigla', 10)->unique(); // Ej: CI, PAS, CE
        $table->boolean('activo')->default(true);
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tipo_documentos');
    }
};
