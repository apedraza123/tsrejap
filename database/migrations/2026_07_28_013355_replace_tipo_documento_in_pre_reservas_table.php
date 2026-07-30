<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pre_reservas', function (Blueprint $table) {
            $table->dropColumn('tipo_documento');
        });

        Schema::table('pre_reservas', function (Blueprint $table) {
            $table->foreignId('tipo_documento_id')
                ->nullable()
                ->after('estado_id')
                ->constrained('tipo_documentos');
        });
    }

    public function down(): void
    {
        Schema::table('pre_reservas', function (Blueprint $table) {
            $table->dropForeign(['tipo_documento_id']);
            $table->dropColumn('tipo_documento_id');
        });

        Schema::table('pre_reservas', function (Blueprint $table) {
            $table->string('tipo_documento', 20)
                ->after('created_from');
        });
    }
};