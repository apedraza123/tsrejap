<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_configurations', function (Blueprint $table) {
            $table->id();
            
            // Descripción interna para identificar el registro
            $table->string('description')->nullable();
            
            // Driver de envío validado con su índice
            $table->string('mailer', 50)->default('smtp')->index();
            
            // Credenciales del servidor
            $table->string('host');
            $table->integer('port');
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            
            // Algunos SMTP no usan cifrado, permitimos null
            $table->string('encryption', 10)->nullable();
            
            // Configuraciones de red, reintentos y seguridad
            $table->integer('timeout')->default(30);
            $table->boolean('authentication')->default(true);
            $table->integer('max_retries')->default(3);
            
            // Datos del remitente y respuestas
            $table->string('from_address');
            $table->string('from_name');
            $table->string('reply_to_address')->nullable();
            $table->string('reply_to_name')->nullable();
            
            // Estados del registro 
            $table->boolean('is_enabled')->default(true)->index();
            $table->boolean('is_default')->default(true)->index();
            
            // Auditoría de Pruebas Separada (Resultado vs Mensaje Largo)
            $table->timestamp('last_test_at')->nullable();
            $table->string('last_test_result', 20)->nullable()->index(); // SUCCESS, FAILED
            $table->text('last_test_message')->nullable(); // Mensajes de error completos
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_configurations');
    }
};