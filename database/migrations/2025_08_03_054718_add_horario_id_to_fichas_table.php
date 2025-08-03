<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
 public function up()
{
    Schema::table('fichas', function (Blueprint $table) {
        $table->foreignId('horario_id')->after('servicio_id')->constrained('horarios')->onDelete('cascade');
    });
}

public function down()
{
    Schema::table('fichas', function (Blueprint $table) {
        $table->dropForeign(['horario_id']);
        $table->dropColumn('horario_id');
    });
}
};
