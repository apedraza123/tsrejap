<?php

// database/migrations/xxxx_xx_xx_create_eventos_calendario_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEventoCalendarioTable extends Migration
{
    public function up()
    {
        Schema::create('eventos_calendario', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->enum('tipo', ['bloqueo', 'desbloqueo', 'feriado']); // bloqueo = cerrado, desbloqueo = apertura forzada
            $table->string('motivo')->nullable(); // Opcional: descripción corta
            $table->unsignedBigInteger('usuario_id')->nullable(); // Opcional: quién lo hizo
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('eventos_calendario');
    }
}
