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
        Schema::create('pre_reservas', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | Identificación
            |--------------------------------------------------------------------------
            */

            $table->id();

            // Identificador público (nunca exponer el ID)
            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | Relaciones
            |--------------------------------------------------------------------------
            */

            $table->foreignId('servicio_id')
                ->constrained('servicios')
                ->restrictOnDelete();

            $table->foreignId('estado_id')
                ->constrained('estados_pre_reserva')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Auditoría
            |--------------------------------------------------------------------------
            */

            // WEB | API | ADMIN | CIUDADANIA_DIGITAL
            $table->string('created_from', 20)->default('WEB');

            /*
            |--------------------------------------------------------------------------
            | Datos del ciudadano
            |--------------------------------------------------------------------------
            */

            $table->string('tipo_documento', 20);

            $table->string('ci', 20);

            $table->string('ci_ext', 5)->nullable();

            $table->string('nombre', 100);

            $table->string('apellido_paterno', 100);

            $table->string('apellido_materno', 100)->nullable();

            $table->string('email', 150);

            /*
            |--------------------------------------------------------------------------
            | Reserva
            |--------------------------------------------------------------------------
            */

            $table->date('fecha');

            /*
            |--------------------------------------------------------------------------
            | Control de vigencia
            |--------------------------------------------------------------------------
            */

            // Expiración de la PreReserva
            $table->dateTime('expires_at');

            /*
            |--------------------------------------------------------------------------
            | Seguridad OTP
            |--------------------------------------------------------------------------
            */

            $table->string('otp_hash', 255);

            $table->dateTime('otp_expires_at');

            $table->unsignedTinyInteger('otp_attempts')->default(0);

            $table->dateTime('otp_locked_until')->nullable();

            $table->dateTime('last_otp_sent_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Device Fingerprinting (Fase 2)
            |--------------------------------------------------------------------------
            */

            $table->char('device_fingerprint', 64)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Auditoría Pasiva
            |--------------------------------------------------------------------------
            */

            $table->ipAddress('ip_address')->nullable();

            $table->text('user_agent')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            // Consulta rápida por identidad y estado
            $table->index([
                'ci',
                'estado_id'
            ]);

            // Limpieza automática de pre-reservas expiradas
            $table->index([
                'expires_at',
                'estado_id'
            ]);

            // Disponibilidad de cupos
            $table->index([
                'servicio_id',
                'fecha',
                'estado_id'
            ]);

            // Validaciones por ciudadano
            $table->index([
                'ci',
                'email'
            ]);

            // Device Fingerprinting
            $table->index([
                'device_fingerprint'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pre_reservas');
    }
};