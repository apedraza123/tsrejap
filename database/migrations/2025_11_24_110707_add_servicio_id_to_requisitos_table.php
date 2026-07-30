<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddServicioIdToRequisitosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
{
    Schema::table('requisitos', function (Blueprint $table) {
        if (!Schema::hasColumn('requisitos', 'servicio_id')) {
            $table->foreignId('servicio_id')->constrained('servicios')->onDelete('cascade');
        }
    });
}


    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('requisitos', function (Blueprint $table) {
            $table->dropColumn('servicio_id'); // Elimina la columna servicio_id
        });
    }
}
