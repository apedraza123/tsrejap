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
    Schema::table('personas', function (Blueprint $table) {
        // 1. Borramos la columna vieja que guardaba texto
        if (Schema::hasColumn('personas', 'tipo_documento')) {
            $table->dropColumn('tipo_documento');
        }
        
        // 2. Agregamos la nueva llave foránea
        $table->foreignId('tipo_documento_id')->nullable()->constrained('tipo_documentos');
    });
}

public function down(): void
{
    Schema::table('personas', function (Blueprint $table) {
        $table->dropForeign(['tipo_documento_id']);
        $table->dropColumn('tipo_documento_id');
        $table->string('tipo_documento')->nullable();
    });
}
};
