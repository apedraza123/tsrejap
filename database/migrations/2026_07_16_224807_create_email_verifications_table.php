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
        Schema::create('email_verifications', function (Blueprint $table) {
            $table->id();
            
            // Identificación
            $table->string('ci', 30)->index();
            $table->string('email')->index();
            
            // Seguridad y Control OTP
            $table->string('otp_code', 10);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            
            // Auditoría y Trazabilidad
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            
            // Timestamps (created_at, updated_at)
            $table->timestamps();

            // Índice compuesto para buscar rápidamente el OTP activo del usuario
            $table->index(['ci', 'email', 'verified_at']);
            
            // Índice para optimizar la limpieza automática (Cron Job) y evitar Full Table Scans
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_verifications');
    }
};