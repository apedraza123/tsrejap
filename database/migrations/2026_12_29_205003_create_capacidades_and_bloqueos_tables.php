<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('capacidades')) {
            Schema::create('capacidades', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sucursal_id')
                    ->constrained('sucursales')
                    ->cascadeOnDelete();

                // NULL = cupo y horario global compartido por toda la sucursal
                $table->foreignId('procedimiento_id')
                    ->nullable()
                    ->constrained('servicios')
                    ->cascadeOnDelete();

                // 0 = Domingo .. 6 = Sábado (NULL cuando se usa fecha_especifica)
                $table->unsignedTinyInteger('dia_semana')->nullable();

                // Excepción puntual por fecha (NULL cuando es regla semanal recurrente)
                $table->date('fecha_especifica')->nullable();

                $table->time('hora_inicio')->default('08:00:00');
                $table->time('hora_fin')->default('15:30:00');
                $table->unsignedInteger('cupo_maximo')->default(150);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->unique(
                    ['sucursal_id', 'procedimiento_id', 'dia_semana'],
                    'uniq_capacidades_suc_proc_dia'
                );
                $table->unique(
                    ['sucursal_id', 'procedimiento_id', 'fecha_especifica'],
                    'uniq_capacidades_suc_proc_fecha'
                );
                $table->index(
                    ['sucursal_id', 'activo', 'fecha_especifica'],
                    'idx_capacidades_suc_activo_fecha'
                );
            });
        }

        if (! Schema::hasTable('bloqueos')) {
            Schema::create('bloqueos', function (Blueprint $table) {
                $table->id();

                // NULL = bloqueo o feriado de alcance nacional (todas las sucursales)
                $table->foreignId('sucursal_id')
                    ->nullable()
                    ->constrained('sucursales')
                    ->cascadeOnDelete();

                // NULL = afecta a todos los procedimientos de la sucursal
                $table->foreignId('procedimiento_id')
                    ->nullable()
                    ->constrained('servicios')
                    ->cascadeOnDelete();

                $table->enum('tipo', ['FERIADO', 'BLOQUEO', 'HABILITACION']);
                $table->date('fecha_inicio');
                $table->date('fecha_fin');
                $table->time('hora_inicio')->nullable();
                $table->time('hora_fin')->nullable();
                $table->boolean('recurrente_anual')->default(false);

                // Formato 'MM-DD' indexado para feriados anuales sin DATE_FORMAT()
                $table->char('dia_mes', 5)->nullable()->index('idx_bloqueos_dia_mes');

                $table->string('motivo', 255)->nullable();
                $table->foreignId('usuario_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(
                    ['activo', 'fecha_inicio', 'fecha_fin'],
                    'idx_bloqueos_activo_fechas'
                );
                $table->index(
                    ['sucursal_id', 'procedimiento_id', 'activo'],
                    'idx_bloqueos_alcance'
                );
                $table->index(
                    ['recurrente_anual', 'dia_mes', 'activo'],
                    'idx_bloqueos_recurrente_diames'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueos');
        Schema::dropIfExists('capacidades');
    }
};
