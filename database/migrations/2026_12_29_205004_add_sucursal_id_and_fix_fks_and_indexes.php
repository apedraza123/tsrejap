<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asegurar sucursal por defecto (Cochabamba) para backfill seguro de registros existentes
        $sucursalId = $this->ensureDefaultSucursalAndInitialRules();

        // 2. Añadir sucursal_id (nullable primero para poblar filas históricas sin violar FK)
        if (! Schema::hasColumn('fichas', 'sucursal_id')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->unsignedBigInteger('sucursal_id')->nullable()->after('id');
            });
        }

        if (! Schema::hasColumn('pre_reservas', 'sucursal_id')) {
            Schema::table('pre_reservas', function (Blueprint $table) {
                $table->unsignedBigInteger('sucursal_id')->nullable()->after('uuid');
            });
        }

        if (! Schema::hasColumn('ficha_counters', 'sucursal_id')) {
            Schema::table('ficha_counters', function (Blueprint $table) {
                $table->unsignedBigInteger('sucursal_id')->nullable()->after('id');
            });
        }

        if (! Schema::hasColumn('users', 'sucursal_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('sucursal_id')->nullable()->after('id');
            });
        }

        // Backfill de registros históricos
        DB::table('fichas')->whereNull('sucursal_id')->update(['sucursal_id' => $sucursalId]);
        DB::table('pre_reservas')->whereNull('sucursal_id')->update(['sucursal_id' => $sucursalId]);
        DB::table('ficha_counters')->whereNull('sucursal_id')->update(['sucursal_id' => $sucursalId]);

        // Hacer NOT NULL en fichas, pre_reservas y ficha_counters (SQL nativo compatible con MariaDB 10.4 sin doctrine/dbal)
        DB::statement('ALTER TABLE `fichas` MODIFY `sucursal_id` BIGINT(20) UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE `pre_reservas` MODIFY `sucursal_id` BIGINT(20) UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE `ficha_counters` MODIFY `sucursal_id` BIGINT(20) UNSIGNED NOT NULL');

        // Añadir FKs de sucursal_id
        if (! $this->hasForeignKey('fichas', 'fichas_sucursal_id_foreign')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->foreign('sucursal_id', 'fichas_sucursal_id_foreign')
                    ->references('id')
                    ->on('sucursales')
                    ->restrictOnDelete();
            });
        }

        if (! $this->hasForeignKey('pre_reservas', 'pre_reservas_sucursal_id_foreign')) {
            Schema::table('pre_reservas', function (Blueprint $table) {
                $table->foreign('sucursal_id', 'pre_reservas_sucursal_id_foreign')
                    ->references('id')
                    ->on('sucursales')
                    ->restrictOnDelete();
            });
        }

        if (! $this->hasForeignKey('ficha_counters', 'ficha_counters_sucursal_id_foreign')) {
            Schema::table('ficha_counters', function (Blueprint $table) {
                $table->foreign('sucursal_id', 'ficha_counters_sucursal_id_foreign')
                    ->references('id')
                    ->on('sucursales')
                    ->cascadeOnDelete();
            });
        }

        if (! $this->hasForeignKey('users', 'users_sucursal_id_foreign')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('sucursal_id', 'users_sucursal_id_foreign')
                    ->references('id')
                    ->on('sucursales')
                    ->nullOnDelete();
            });
        }

        // Actualizar índice único de ficha_counters para incluir sucursal_id
        if (! $this->hasIndex('ficha_counters', 'uniq_counters_sucursal_full')) {
            Schema::table('ficha_counters', function (Blueprint $table) {
                $table->unique(
                    ['sucursal_id', 'fecha', 'servicio_id', 'tipo_persona'],
                    'uniq_counters_sucursal_full'
                );
            });
        }

        if ($this->hasIndex('ficha_counters', 'uniq_counters_full')) {
            Schema::table('ficha_counters', function (Blueprint $table) {
                $table->dropUnique('uniq_counters_full');
            });
        }

        // 3. Corregir FKs riesgosas en fichas (horario_id -> NULL + ON DELETE SET NULL; operador_asignado_id -> ON DELETE SET NULL)
        if ($this->hasForeignKey('fichas', 'fichas_horario_id_foreign')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->dropForeign('fichas_horario_id_foreign');
            });
        }
        DB::statement('ALTER TABLE `fichas` MODIFY `horario_id` BIGINT(20) UNSIGNED NULL');
        Schema::table('fichas', function (Blueprint $table) {
            $table->foreign('horario_id', 'fichas_horario_id_foreign')
                ->references('id')
                ->on('horarios')
                ->nullOnDelete();
        });

        if ($this->hasForeignKey('fichas', 'fichas_operador_asignado_id_foreign')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->dropForeign('fichas_operador_asignado_id_foreign');
            });
        }
        DB::statement('ALTER TABLE `fichas` MODIFY `operador_asignado_id` BIGINT(20) UNSIGNED NULL');
        Schema::table('fichas', function (Blueprint $table) {
            $table->foreign('operador_asignado_id', 'fichas_operador_asignado_id_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        // 4. Corregir FK destructiva en otp_auditorias (pre_reserva_id -> NULL + ON DELETE SET NULL para preservar auditoría forense)
        if ($this->hasForeignKey('otp_auditorias', 'otp_auditorias_pre_reserva_id_foreign')) {
            Schema::table('otp_auditorias', function (Blueprint $table) {
                $table->dropForeign('otp_auditorias_pre_reserva_id_foreign');
            });
        }
        DB::statement('ALTER TABLE `otp_auditorias` MODIFY `pre_reserva_id` BIGINT(20) UNSIGNED NULL');
        Schema::table('otp_auditorias', function (Blueprint $table) {
            $table->foreign('pre_reserva_id', 'otp_auditorias_pre_reserva_id_foreign')
                ->references('id')
                ->on('pre_reservas')
                ->nullOnDelete();
        });

        // 5. Asegurar pre_reservas.tipo_documento_id NOT NULL con FK restrictiva
        $defaultTipoDocId = DB::table('tipo_documentos')->orderBy('id')->value('id');
        if ($defaultTipoDocId) {
            DB::table('pre_reservas')
                ->whereNull('tipo_documento_id')
                ->update(['tipo_documento_id' => $defaultTipoDocId]);

            if ($this->hasForeignKey('pre_reservas', 'pre_reservas_tipo_documento_id_foreign')) {
                Schema::table('pre_reservas', function (Blueprint $table) {
                    $table->dropForeign('pre_reservas_tipo_documento_id_foreign');
                });
            }

            DB::statement('ALTER TABLE `pre_reservas` MODIFY `tipo_documento_id` BIGINT(20) UNSIGNED NOT NULL');

            Schema::table('pre_reservas', function (Blueprint $table) {
                $table->foreign('tipo_documento_id', 'pre_reservas_tipo_documento_id_foreign')
                    ->references('id')
                    ->on('tipo_documentos')
                    ->restrictOnDelete();
            });
        }

        // 6. Añadir índices críticos faltantes en fichas, pre_reservas, otp_auditorias y ficha_requisito
        if ($this->hasIndex('fichas', 'uniq_fichas_prioridad')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->dropUnique('uniq_fichas_prioridad');
            });
        }

        Schema::table('fichas', function (Blueprint $table) {
            if (! $this->hasIndex('fichas', 'uniq_fichas_correlativo')) {
                $table->unique(
                    ['sucursal_id', 'servicio_id', 'fecha_reserva', 'tipo_persona', 'numero_ficha'],
                    'uniq_fichas_correlativo'
                );
            }
            if (! $this->hasIndex('fichas', 'idx_fichas_fecha_estado_operador')) {
                $table->index(
                    ['fecha_reserva', 'estado_id', 'operador_asignado_id'],
                    'idx_fichas_fecha_estado_operador'
                );
            }
            if (! $this->hasIndex('fichas', 'idx_fichas_persona_estado_fecha')) {
                $table->index(
                    ['persona_id', 'estado_id', 'fecha_reserva'],
                    'idx_fichas_persona_estado_fecha'
                );
            }
            if (! $this->hasIndex('fichas', 'idx_fichas_codigo_apostilla')) {
                $table->index('codigo_apostilla', 'idx_fichas_codigo_apostilla');
            }
            if (! $this->hasIndex('fichas', 'idx_fichas_created_at')) {
                $table->index('created_at', 'idx_fichas_created_at');
            }
        });

        Schema::table('pre_reservas', function (Blueprint $table) {
            if (! $this->hasIndex('pre_reservas', 'idx_prereservas_fecha_estado_expires')) {
                $table->index(
                    ['fecha', 'estado_id', 'expires_at'],
                    'idx_prereservas_fecha_estado_expires'
                );
            }
            if (! $this->hasIndex('pre_reservas', 'idx_prereservas_ci_created_estado')) {
                $table->index(
                    ['ci', 'created_at', 'estado_id'],
                    'idx_prereservas_ci_created_estado'
                );
            }
            if (! $this->hasIndex('pre_reservas', 'idx_prereservas_apostilla_estado_expires')) {
                $table->index(
                    ['codigo_apostilla', 'estado_id', 'expires_at'],
                    'idx_prereservas_apostilla_estado_expires'
                );
            }
        });

        Schema::table('otp_auditorias', function (Blueprint $table) {
            if (! $this->hasIndex('otp_auditorias', 'idx_otp_auditorias_resultado_created')) {
                $table->index(['resultado', 'created_at'], 'idx_otp_auditorias_resultado_created');
            }
            if (! $this->hasIndex('otp_auditorias', 'idx_otp_auditorias_ip_created')) {
                $table->index(['ip_address', 'created_at'], 'idx_otp_auditorias_ip_created');
            }
        });

        // Deduplicar pares (ficha_id, requisito_id) antes de crear UNIQUE en ficha_requisito
        DB::statement('
            DELETE fr1 FROM `ficha_requisito` fr1
            INNER JOIN `ficha_requisito` fr2
                ON fr1.ficha_id = fr2.ficha_id
               AND fr1.requisito_id = fr2.requisito_id
               AND fr1.id > fr2.id
        ');

        if (! $this->hasIndex('ficha_requisito', 'uniq_ficha_requisito_par')) {
            Schema::table('ficha_requisito', function (Blueprint $table) {
                $table->unique(['ficha_id', 'requisito_id'], 'uniq_ficha_requisito_par');
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('ficha_requisito', 'uniq_ficha_requisito_par')) {
            Schema::table('ficha_requisito', function (Blueprint $table) {
                $table->dropUnique('uniq_ficha_requisito_par');
            });
        }

        Schema::table('otp_auditorias', function (Blueprint $table) {
            if ($this->hasIndex('otp_auditorias', 'idx_otp_auditorias_resultado_created')) {
                $table->dropIndex('idx_otp_auditorias_resultado_created');
            }
            if ($this->hasIndex('otp_auditorias', 'idx_otp_auditorias_ip_created')) {
                $table->dropIndex('idx_otp_auditorias_ip_created');
            }
        });

        Schema::table('pre_reservas', function (Blueprint $table) {
            if ($this->hasIndex('pre_reservas', 'idx_prereservas_fecha_estado_expires')) {
                $table->dropIndex('idx_prereservas_fecha_estado_expires');
            }
            if ($this->hasIndex('pre_reservas', 'idx_prereservas_ci_created_estado')) {
                $table->dropIndex('idx_prereservas_ci_created_estado');
            }
            if ($this->hasIndex('pre_reservas', 'idx_prereservas_apostilla_estado_expires')) {
                $table->dropIndex('idx_prereservas_apostilla_estado_expires');
            }
        });

        Schema::table('fichas', function (Blueprint $table) {
            if ($this->hasIndex('fichas', 'uniq_fichas_correlativo')) {
                $table->dropUnique('uniq_fichas_correlativo');
            }
            if ($this->hasIndex('fichas', 'idx_fichas_fecha_estado_operador')) {
                $table->dropIndex('idx_fichas_fecha_estado_operador');
            }
            if ($this->hasIndex('fichas', 'idx_fichas_persona_estado_fecha')) {
                $table->dropIndex('idx_fichas_persona_estado_fecha');
            }
            if ($this->hasIndex('fichas', 'idx_fichas_codigo_apostilla')) {
                $table->dropIndex('idx_fichas_codigo_apostilla');
            }
            if ($this->hasIndex('fichas', 'idx_fichas_created_at')) {
                $table->dropIndex('idx_fichas_created_at');
            }
        });

        if (! $this->hasIndex('ficha_counters', 'uniq_counters_full')) {
            Schema::table('ficha_counters', function (Blueprint $table) {
                $table->unique(['fecha', 'servicio_id', 'tipo_persona'], 'uniq_counters_full');
            });
        }
        if ($this->hasIndex('ficha_counters', 'uniq_counters_sucursal_full')) {
            Schema::table('ficha_counters', function (Blueprint $table) {
                $table->dropUnique('uniq_counters_sucursal_full');
            });
        }

        foreach ([
            'fichas'         => 'fichas_sucursal_id_foreign',
            'pre_reservas'   => 'pre_reservas_sucursal_id_foreign',
            'ficha_counters' => 'ficha_counters_sucursal_id_foreign',
            'users'          => 'users_sucursal_id_foreign',
        ] as $tableName => $fkName) {
            if ($this->hasForeignKey($tableName, $fkName)) {
                Schema::table($tableName, function (Blueprint $table) use ($fkName) {
                    $table->dropForeign($fkName);
                });
            }
            if (Schema::hasColumn($tableName, 'sucursal_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('sucursal_id');
                });
            }
        }
    }

    private function ensureDefaultSucursalAndInitialRules(): int
    {
        $existingId = DB::table('sucursales')
            ->where('codigo', 'CBBA-CENTRAL')
            ->value('id') ?? DB::table('sucursales')->orderBy('id')->value('id');

        $cfg = Schema::hasTable('configuraciones')
            ? DB::table('configuraciones')->orderBy('id')->first()
            : null;

        $ahora = now();

        if (! $existingId) {
            $existingId = (int) DB::table('sucursales')->insertGetId([
                'codigo'                => 'CBBA-CENTRAL',
                'nombre'                => 'Oficina Central Cochabamba',
                'departamento'          => 'Cochabamba',
                'direccion'             => 'Consejo de la Magistratura - Cochabamba',
                'timezone'              => config('app.timezone', 'America/La_Paz'),
                'hora_apertura_reserva' => $cfg->hora_apertura_reserva ?? '07:00:00',
                'hora_cierre_reserva'   => $cfg->hora_cierre_reserva ?? '18:30:00',
                'dias_habiles_visibles' => $cfg->dias_habiles_visibles ?? 5,
                'ratio_preferencial'    => 2,
                'activo'                => true,
                'created_at'            => $ahora,
                'updated_at'            => $ahora,
            ]);
        }

        // Poblar capacidades semanales iniciales si la tabla capacidades aún está vacía
        if (Schema::hasTable('capacidades') && DB::table('capacidades')->where('sucursal_id', $existingId)->count() === 0) {
            $cupoGlobal = (int) ($cfg->capacidad_global ?? 150);
            $horaInicio = $cfg->hora_inicio_global ?? '08:00:00';
            $horaFin    = $cfg->hora_corte_global ?? '15:30:00';

            $mapaDias = [
                'Domingo'   => 0,
                'Lunes'     => 1,
                'Martes'    => 2,
                'Miércoles' => 3,
                'Miercoles' => 3,
                'Jueves'    => 4,
                'Viernes'   => 5,
                'Sábado'    => 6,
                'Sabado'    => 6,
            ];

            $horarios = Schema::hasTable('horarios')
                ? DB::table('horarios')->get()
                : collect();

            $diasInsertados = [];
            foreach ($horarios as $h) {
                $dow = $mapaDias[$h->dia_semana] ?? null;
                if ($dow === null || isset($diasInsertados[$dow])) {
                    continue;
                }
                $diasInsertados[$dow] = true;

                DB::table('capacidades')->insert([
                    'sucursal_id'      => $existingId,
                    'procedimiento_id' => null,
                    'dia_semana'       => $dow,
                    'fecha_especifica' => null,
                    'hora_inicio'      => $horaInicio,
                    'hora_fin'         => $horaFin,
                    'cupo_maximo'      => $cupoGlobal,
                    'activo'           => (bool) $h->horario_disponible,
                    'created_at'       => $ahora,
                    'updated_at'       => $ahora,
                ]);
            }

            for ($dow = 0; $dow <= 6; $dow++) {
                if (! isset($diasInsertados[$dow])) {
                    DB::table('capacidades')->insert([
                        'sucursal_id'      => $existingId,
                        'procedimiento_id' => null,
                        'dia_semana'       => $dow,
                        'fecha_especifica' => null,
                        'hora_inicio'      => $horaInicio,
                        'hora_fin'         => $horaFin,
                        'cupo_maximo'      => $cupoGlobal,
                        'activo'           => in_array($dow, [1, 2, 3, 4, 5], true),
                        'created_at'       => $ahora,
                        'updated_at'       => $ahora,
                    ]);
                }
            }
        }

        return (int) $existingId;
    }

    private function hasForeignKey(string $table, string $constraintName): bool
    {
        $db = DB::getDatabaseName();

        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $db)
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraintName)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $db = DB::getDatabaseName();

        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $db)
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $indexName)
            ->exists();
    }
};
