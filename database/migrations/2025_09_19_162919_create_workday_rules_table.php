<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_workday_rules_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('workday_rules', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->boolean('abierto')->default(true);
            $table->time('corte_hora')->nullable();      // ej. "14:00:00"
            $table->unsignedInteger('capacidad')->nullable(); // null = usa default
            $table->string('motivo')->nullable();
            $table->timestamps();
            $table->index(['fecha']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('workday_rules');
    }
};