<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_auditorias', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pre_reserva_id')
                  ->constrained('pre_reservas')
                  ->cascadeOnDelete();

            $table->enum('resultado', [
                'VALIDO',
                'INVALIDO',
                'EXPIRADO',
                'BLOQUEADO',
                'REENVIADO',
            ]);

            $table->string('motivo', 255);

            $table->unsignedTinyInteger('numero_intento');

            $table->string('ip_address', 45)->nullable();
            $table->char('device_fingerprint', 64)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['pre_reserva_id', 'resultado']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_auditorias');
    }
};