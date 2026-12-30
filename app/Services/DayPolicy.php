<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bloqueo;
use App\Models\Capacidad;
use App\Models\Estado;
use App\Models\EstadoPreReserva;
use App\Models\Ficha;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Sucursal;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DayPolicy
{
    private const MOTIVO_SUCURSAL_INACTIVA   = 'La sucursal seleccionada no se encuentra habilitada.';
    private const MOTIVO_SERVICIO_INACTIVO   = 'El trámite seleccionado no se encuentra disponible.';
    private const MOTIVO_SIN_CAPACIDAD_CFG   = 'No existe configuración de horario o capacidad para este día.';
    private const MOTIVO_NO_HABILITADO       = 'Las reservas no están habilitadas para los ';
    private const MOTIVO_BLOQUEADO_ADMIN     = 'Día bloqueado por administración.';
    private const MOTIVO_FERIADO             = 'La fecha corresponde a un feriado.';
    private const MOTIVO_CERRADO_ADMIN       = 'Fecha cerrada por configuración administrativa.';
    private const MOTIVO_SIN_CUPOS           = 'No existen cupos disponibles.';
    private const MOTIVO_AUN_NO_ABIERTO      = 'Las reservas todavía no fueron habilitadas.';
    private const MOTIVO_YA_FINALIZO         = 'El horario para reservar ya finalizó.';

    private Sucursal $sucursal;
    private ?Servicio $procedimiento = null;
    private ?Capacidad $capacidad = null;

    private Carbon $fecha;
    private Carbon $ahora;

    private bool $abierto = true;
    private ?string $motivo = null;
    private bool $desbloqueoManual = false;
    private bool $cerradoPorHorarioBase = false;

    private string $horaAperturaReserva = '07:00:00';
    private string $horaCierreReserva = '18:30:00';
    private string $horaInicio = '08:00:00';
    private string $horaCorte = '15:30:00';
    private int $capacidadTotal = 0;

    private int $fichasConfirmadas = 0;
    private int $preReservasActivas = 0;
    private int $cuposOcupados = 0;

    /**
     * Invalida de forma inmediata la caché de políticas y disponibilidad
     * en cualquier driver de caché (file, redis, array, memcached).
     */
    public static function flushCache(?int $sucursalId = null, ?string $fecha = null): void
    {
        $nextVersion = ((int) Cache::get('day_policy:version', 1)) + 1;
        Cache::forever('day_policy:version', $nextVersion);

        Cache::forget('configuracion_global');
        Cache::forget('horarios_semanales');

        if ($fecha !== null) {
            Cache::forget("workday_{$fecha}");
        }
    }

    /**
     * Evalúa disponibilidad, bloqueos, feriados, capacidad y ventana horaria para una fecha.
     *
     * Cuando $forUpdate = true (dentro de DB::transaction()), adquiere bloqueo pesimista
     * (SELECT ... FOR UPDATE) sobre la fila efectiva de `capacidades` (o `sucursales` como fallback)
     * para serializar la asignación de cupos sin condiciones de carrera.
     */
    public function forDate(
        DateTimeInterface|string $date,
        ?int $sucursalId = null,
        ?int $procedimientoId = null,
        bool $forUpdate = false,
        ?int $ignorarPreReservaId = null,
        bool $validarVentanaReserva = true
    ): array {
        $this->inicializar($date, $sucursalId, $procedimientoId, $forUpdate);

        if (! $this->estaAbierto()) {
            return $this->respuesta();
        }

        $this->aplicarCapacidadConfigurada($forUpdate);
        $this->aplicarBloqueos();

        if (! $this->estaAbierto()) {
            return $this->respuesta();
        }

        $this->calcularCapacidad($ignorarPreReservaId, $forUpdate);

        if (! $this->estaAbierto()) {
            return $this->respuesta();
        }

        $this->validarHorarioActual($validarVentanaReserva);

        return $this->respuesta();
    }

    /**
     * Calcula hasta `$diasHabilesVisibles` días hábiles abiertos hacia adelante a partir de hoy
     * (omitiendo fines de semana/días cerrados semanalmente, feriados, bloqueos y hoy si ya pasó el corte).
     *
     * @return array{fechas_habiles: array<int, string>, max_fecha_horizonte: string, dias_habiles: int}
     */
    public function resolverHorizonteCalendario(
        ?int $sucursalId = null,
        ?int $procedimientoId = null,
        ?int $diasHabilesVisibles = null,
        int $maxDiasCalendario = 90
    ): array {
        $sucursal = $sucursalId !== null
            ? Sucursal::find($sucursalId)
            : Sucursal::porDefecto();

        $tz           = $sucursal?->timezone ?: config('app.timezone', 'America/La_Paz');
        $ahora        = Carbon::now($tz);
        $hoyStr       = $ahora->toDateString();
        $diasHabiles  = max(1, (int) ($diasHabilesVisibles ?? $sucursal?->dias_habiles_visibles ?? 5));
        $fechasHabiles = [];

        if (! $sucursal || ! $sucursal->activo) {
            return [
                'fechas_habiles'      => [],
                'max_fecha_horizonte' => $hoyStr,
                'dias_habiles'        => $diasHabiles,
            ];
        }

        $cursor = $ahora->copy()->startOfDay();
        for ($i = 0; $i < $maxDiasCalendario && count($fechasHabiles) < $diasHabiles; $i++) {
            $fechaStr = $cursor->toDateString();

            // Evaluar día omitiendo la ventana global (00:15-22:00) para calcular los días hábiles reales
            // incluso si se consulta fuera de horario; sí respeta el corte de ventanilla si es HOY.
            $policy = $this->forDate(
                date: $fechaStr,
                sucursalId: $sucursal->id,
                procedimientoId: $procedimientoId,
                forUpdate: false,
                ignorarPreReservaId: null,
                validarVentanaReserva: false
            );

            if ($policy['abierto']) {
                $fechasHabiles[] = $fechaStr;
            }

            $cursor->addDay();
        }

        return [
            'fechas_habiles'      => $fechasHabiles,
            'max_fecha_horizonte' => ! empty($fechasHabiles) ? $fechasHabiles[count($fechasHabiles) - 1] : $hoyStr,
            'dias_habiles'        => $diasHabiles,
        ];
    }

    /**
     * Resuelve la fecha asignada automáticamente en Modo Siguiente Día Hábil Automático (modo_reserva = 1).
     * - Fines de semana (sábado/domingo): no se permite sacar fichas.
     * - Ventana global cerrada (antes de apertura o después de cierre): bloqueado.
     * - Lunes a viernes dentro de ventana: asigna HOY si está antes del corte y tiene cupo;
     *   caso contrario busca el siguiente día hábil (saltando fines de semana, feriados, bloqueos y días llenos).
     *
     * @return array{permitido: bool, fecha: ?string, motivo: ?string, cupos_disponibles: int, cupo_maximo: int, hora_inicio: ?string, hora_fin: ?string}
     */
    public function resolverSiguienteDiaHabilAutomatico(
        ?int $sucursalId = null,
        ?int $procedimientoId = null,
        int $maxDiasBusqueda = 60
    ): array {
        $sucursal = $sucursalId !== null
            ? Sucursal::find($sucursalId)
            : Sucursal::porDefecto();

        if (! $sucursal || ! $sucursal->activo) {
            return [
                'permitido'         => false,
                'fecha'             => null,
                'motivo'            => self::MOTIVO_SUCURSAL_INACTIVA,
                'cupos_disponibles' => 0,
                'cupo_maximo'       => 0,
                'hora_inicio'       => null,
                'hora_fin'          => null,
            ];
        }

        $tz         = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');
        $ahora      = Carbon::now($tz);
        $horaActual = $ahora->format('H:i:s');

        if ($ahora->isWeekend()) {
            return [
                'permitido'         => false,
                'fecha'             => null,
                'motivo'            => 'Las reservas no están habilitadas en fin de semana.',
                'cupos_disponibles' => 0,
                'cupo_maximo'       => 0,
                'hora_inicio'       => null,
                'hora_fin'          => null,
            ];
        }

        if ($horaActual < $sucursal->hora_apertura_reserva) {
            return [
                'permitido'         => false,
                'fecha'             => null,
                'motivo'            => self::MOTIVO_AUN_NO_ABIERTO,
                'cupos_disponibles' => 0,
                'cupo_maximo'       => 0,
                'hora_inicio'       => null,
                'hora_fin'          => null,
            ];
        }

        if ($horaActual >= $sucursal->hora_cierre_reserva) {
            return [
                'permitido'         => false,
                'fecha'             => null,
                'motivo'            => self::MOTIVO_YA_FINALIZO,
                'cupos_disponibles' => 0,
                'cupo_maximo'       => 0,
                'hora_inicio'       => null,
                'hora_fin'          => null,
            ];
        }

        $cursor = $ahora->copy()->startOfDay();
        for ($i = 0; $i < $maxDiasBusqueda; $i++) {
            if ($cursor->isWeekend()) {
                $cursor->addDay();
                continue;
            }

            $fechaStr = $cursor->toDateString();
            $policy   = $this->forDate(
                date: $fechaStr,
                sucursalId: $sucursal->id,
                procedimientoId: $procedimientoId,
                forUpdate: false,
                ignorarPreReservaId: null,
                validarVentanaReserva: true
            );

            if ($policy['abierto'] && $policy['cupos_disponibles'] > 0) {
                return [
                    'permitido'         => true,
                    'fecha'             => $fechaStr,
                    'motivo'            => null,
                    'cupos_disponibles' => (int) $policy['cupos_disponibles'],
                    'cupo_maximo'       => (int) $policy['capacidad'],
                    'hora_inicio'       => substr((string) $policy['hora_inicio'], 0, 5),
                    'hora_fin'          => substr((string) $policy['corte_hora'], 0, 5),
                ];
            }

            $cursor->addDay();
        }

        return [
            'permitido'         => false,
            'fecha'             => null,
            'motivo'            => 'No existen cupos ni días hábiles disponibles próximamente.',
            'cupos_disponibles' => 0,
            'cupo_maximo'       => 0,
            'hora_inicio'       => null,
            'hora_fin'          => null,
        ];
    }

    private function inicializar(
        DateTimeInterface|string $date,
        ?int $sucursalId,
        ?int $procedimientoId,
        bool $forUpdate
    ): void {
        $this->abrir();
        $this->desbloqueoManual = false;
        $this->cerradoPorHorarioBase = false;
        $this->procedimiento = null;
        $this->capacidad = null;

        $this->fichasConfirmadas = 0;
        $this->preReservasActivas = 0;
        $this->cuposOcupados = 0;
        $this->capacidadTotal = 0;

        $version = $this->cacheVersion();

        if ($forUpdate) {
            $query = Sucursal::query();
            $sucursal = $sucursalId !== null
                ? $query->whereKey($sucursalId)->first()
                : ($query->where('codigo', Sucursal::CODIGO_DEFAULT)->first()
                    ?? Sucursal::query()->orderBy('id')->first());
        } else {
            $cacheKey = "day_policy:v{$version}:sucursal:" . ($sucursalId ?? 'default');
            $sucursal = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($sucursalId) {
                return $sucursalId !== null
                    ? Sucursal::find($sucursalId)
                    : Sucursal::porDefecto();
            });
        }

        if (! $sucursal) {
            $this->ahora = now();
            $this->fecha = $this->normalizarFecha($date, config('app.timezone', 'America/La_Paz'));
            $this->cerrar(self::MOTIVO_SUCURSAL_INACTIVA);
            return;
        }

        $this->sucursal = $sucursal;
        $tz = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');

        $this->ahora = Carbon::now($tz);
        $this->fecha = $this->normalizarFecha($date, $tz);

        $this->horaAperturaReserva = $sucursal->hora_apertura_reserva;
        $this->horaCierreReserva = $sucursal->hora_cierre_reserva;

        if (! $sucursal->activo) {
            $this->cerrar(self::MOTIVO_SUCURSAL_INACTIVA);
            return;
        }

        if ($procedimientoId !== null) {
            $servicio = $forUpdate
                ? Servicio::find($procedimientoId)
                : Cache::remember(
                    "day_policy:v{$version}:servicio:{$procedimientoId}",
                    now()->addMinutes(10),
                    fn () => Servicio::find($procedimientoId)
                );

            if (! $servicio || ! $servicio->activo) {
                $this->cerrar(self::MOTIVO_SERVICIO_INACTIVO);
                return;
            }

            $this->procedimiento = $servicio;
        }
    }

    private function normalizarFecha(DateTimeInterface|string $date, string $timezone): Carbon
    {
        if ($date instanceof DateTimeInterface) {
            return Carbon::parse($date->format('Y-m-d'), $timezone)->startOfDay();
        }

        return Carbon::parse($date, $timezone)->startOfDay();
    }

    private function aplicarCapacidadConfigurada(bool $forUpdate): void
    {
        $fechaStr = $this->fecha->toDateString();
        $dow = $this->fecha->dayOfWeek; // 0 = Domingo .. 6 = Sábado
        $procId = $this->procedimiento?->id;
        $sucursalId = $this->sucursal->id;
        $version = $this->cacheVersion();

        $loader = function () use ($sucursalId, $procId, $fechaStr, $dow): Collection {
            return Capacidad::query()
                ->where('sucursal_id', $sucursalId)
                ->where(function ($q) use ($procId) {
                    if ($procId === null) {
                        $q->whereNull('procedimiento_id');
                    } else {
                        $q->whereNull('procedimiento_id')
                          ->orWhere('procedimiento_id', $procId);
                    }
                })
                ->where(function ($q) use ($fechaStr, $dow) {
                    $q->where('fecha_especifica', $fechaStr)
                      ->orWhere(function ($qq) use ($dow) {
                          $qq->whereNull('fecha_especifica')
                             ->where('dia_semana', $dow);
                      });
                })
                ->get();
        };

        $candidatas = $forUpdate
            ? $loader()
            : Cache::remember(
                "day_policy:v{$version}:cap:{$sucursalId}:" . ($procId ?? 'global') . ":{$fechaStr}",
                now()->addMinutes(5),
                $loader
            );

        // Cascada de precedencia: (fecha+proc) > (fecha+global) > (día_semana+proc) > (día_semana+global)
        $mejor = $candidatas
            ->sortByDesc(function (Capacidad $c) {
                $esFecha = $c->fecha_especifica !== null ? 2 : 0;
                $esProc  = $c->procedimiento_id !== null ? 1 : 0;

                return $esFecha + $esProc;
            })
            ->first();

        if (! $mejor) {
            // Fallback: si el día no tiene fila de capacidad configurada, serializar sobre la fila de sucursal
            if ($forUpdate) {
                Sucursal::whereKey($this->sucursal->id)->lockForUpdate()->first();
            }
            $this->cerrar(self::MOTIVO_SIN_CAPACIDAD_CFG);
            return;
        }

        // Candado pesimista exclusivo por PK sobre la fila efectiva de `capacidades`
        // para serializar verificaciones e inserciones concurrentes sin bloquear globalmente `sucursales`
        if ($forUpdate) {
            $mejor = Capacidad::whereKey($mejor->id)->lockForUpdate()->first() ?? $mejor;
        }

        $this->capacidad = $mejor;
        $this->horaInicio = $mejor->hora_inicio;
        $this->horaCorte = $mejor->hora_fin;
        $this->capacidadTotal = (int) $mejor->cupo_maximo;

        if (! $mejor->activo) {
            $this->cerradoPorHorarioBase = true;
            if ($mejor->fecha_especifica !== null) {
                $this->cerrar(self::MOTIVO_CERRADO_ADMIN);
            } else {
                $diaSemana = ucfirst($this->fecha->copy()->locale('es')->isoFormat('dddd'));
                $this->cerrar(self::MOTIVO_NO_HABILITADO . $diaSemana . '.');
            }
        }
    }

    private function aplicarBloqueos(): void
    {
        if (! isset($this->sucursal) || ($this->capacidad === null && ! $this->estaAbierto())) {
            return;
        }

        $fechaStr = $this->fecha->toDateString();
        $sucursalId = $this->sucursal->id;
        $procId = $this->procedimiento?->id;
        $version = $this->cacheVersion();

        $bloqueos = Cache::remember(
            "day_policy:v{$version}:bloq:{$sucursalId}:" . ($procId ?? 'global') . ":{$fechaStr}",
            now()->addMinutes(5),
            fn () => Bloqueo::query()
                ->vigentesPara($this->fecha, $sucursalId, $procId)
                ->orderBy('id', 'asc')
                ->get()
        );

        if ($bloqueos->isEmpty()) {
            return;
        }

        $diaCompleto = $bloqueos->filter(
            fn (Bloqueo $b) => $b->hora_inicio === null && $b->hora_fin === null
        );

        // Última excepción administrativa manual (BLOQUEO o HABILITACION) prevalece sobre horario semanal y feriado
        $ultimoOverride = $diaCompleto
            ->whereIn('tipo', [Bloqueo::TIPO_BLOQUEO, Bloqueo::TIPO_HABILITACION])
            ->sortBy(fn (Bloqueo $b) => sprintf(
                '%d-%d-%010d',
                $b->sucursal_id !== null ? 1 : 0,
                $b->procedimiento_id !== null ? 1 : 0,
                $b->id
            ))
            ->last();

        if ($ultimoOverride) {
            if ($ultimoOverride->tipo === Bloqueo::TIPO_BLOQUEO) {
                $this->abierto = true; // Permite fijar el motivo explícito del bloqueo administrativo
                $this->cerrar($ultimoOverride->motivo ?: self::MOTIVO_BLOQUEADO_ADMIN);
                return;
            }

            if ($ultimoOverride->tipo === Bloqueo::TIPO_HABILITACION) {
                $this->abrir();
                $this->desbloqueoManual = true;
            }
        }

        if (! $this->desbloqueoManual) {
            $feriado = $diaCompleto->firstWhere('tipo', Bloqueo::TIPO_FERIADO);
            if ($feriado) {
                $this->abierto = true;
                $this->cerrar($feriado->motivo ?: self::MOTIVO_FERIADO);
                return;
            }
        }

        // Bloqueos parciales por rango horario en la fecha consultada
        $parciales = $bloqueos->filter(
            fn (Bloqueo $b) => $b->tipo === Bloqueo::TIPO_BLOQUEO
                && $b->hora_inicio !== null
                && $b->hora_fin !== null
        );

        foreach ($parciales as $parcial) {
            if ($parcial->hora_inicio <= $this->horaInicio && $parcial->hora_fin >= $this->horaCorte) {
                $this->cerrar($parcial->motivo ?: self::MOTIVO_BLOQUEADO_ADMIN);
                return;
            }

            if ($this->fecha->isSameDay($this->ahora)) {
                $horaActual = $this->ahora->format('H:i:s');
                if ($horaActual >= $parcial->hora_inicio && $horaActual < $parcial->hora_fin) {
                    $this->cerrar($parcial->motivo ?: self::MOTIVO_BLOQUEADO_ADMIN);
                    return;
                }
            }
        }
    }

    private function calcularCapacidad(?int $ignorarPreReservaId = null, bool $forUpdate = false): void
    {
        $this->contarFichas($forUpdate);
        $this->contarPreReservas($ignorarPreReservaId, $forUpdate);

        $this->cuposOcupados = $this->fichasConfirmadas + $this->preReservasActivas;

        if ($this->cuposOcupados >= $this->capacidadTotal) {
            $this->cerrar(self::MOTIVO_SIN_CUPOS);
        }
    }

    /**
     * Cuenta fichas activas/atendidas de la fecha excluyendo estados Cancelado/Anulado.
     * Cuando $forUpdate = true usa lectura actual (FOR UPDATE) para evitar snapshots obsoletos
     * bajo REPEATABLE-READ cuando no se bloquea globalmente la fila de `sucursales`.
     */
    private function contarFichas(bool $forUpdate = false): void
    {
        $fechaStr = $this->fecha->toDateString();
        $idsExcluidos = $this->estadosFichaCanceladosIds();
        $procScope = $this->capacidad?->procedimiento_id;

        $this->fichasConfirmadas = Ficha::query()
            ->where('sucursal_id', $this->sucursal->id)
            ->where('fecha_reserva', $fechaStr)
            ->when($procScope !== null, fn ($q) => $q->where('servicio_id', $procScope))
            ->when(! empty($idsExcluidos), function ($q) use ($idsExcluidos) {
                $q->where(function ($sub) use ($idsExcluidos) {
                    $sub->whereNull('estado_id')
                        ->orWhereNotIn('estado_id', $idsExcluidos);
                });
            })
            ->when($forUpdate, fn ($q) => $q->lockForUpdate())
            ->count();
    }

    /**
     * Cuenta pre-reservas vigentes que mantienen cupo retenido (PENDIENTE_OTP u OTP_VALIDADO y no expiradas).
     * Cuando $forUpdate = true usa lectura actual (FOR UPDATE) para evitar snapshots obsoletos
     * bajo REPEATABLE-READ.
     */
    private function contarPreReservas(?int $ignorarPreReservaId = null, bool $forUpdate = false): void
    {
        $fechaStr = $this->fecha->toDateString();
        $idsRetienenCupo = $this->estadosPreReservaActivosIds();
        $procScope = $this->capacidad?->procedimiento_id;

        if (empty($idsRetienenCupo)) {
            $this->preReservasActivas = 0;
            return;
        }

        $this->preReservasActivas = PreReserva::query()
            ->where('sucursal_id', $this->sucursal->id)
            ->where('fecha', $fechaStr)
            ->whereIn('estado_id', $idsRetienenCupo)
            ->where('expires_at', '>', now())
            ->when($procScope !== null, fn ($q) => $q->where('servicio_id', $procScope))
            ->when($ignorarPreReservaId !== null, fn ($q) => $q->where('id', '!=', $ignorarPreReservaId))
            ->when($forUpdate, fn ($q) => $q->lockForUpdate())
            ->count();
    }

    private function validarHorarioActual(bool $validarVentanaReserva = true): void
    {
        $horaActual = $this->ahora->format('H:i:s');

        if ($validarVentanaReserva) {
            if ($horaActual < $this->horaAperturaReserva) {
                $this->cerrar(self::MOTIVO_AUN_NO_ABIERTO);
                return;
            }

            if ($horaActual >= $this->horaCierreReserva) {
                $this->cerrar(self::MOTIVO_YA_FINALIZO);
                return;
            }
        }

        if ($this->fecha->isSameDay($this->ahora) && $horaActual >= $this->horaCorte) {
            $this->cerrar(self::MOTIVO_YA_FINALIZO);
        }
    }

    /**
     * @return array<int, int>
     */
    private function estadosFichaCanceladosIds(): array
    {
        $version = $this->cacheVersion();

        return Cache::remember("day_policy:v{$version}:estados_cancelados", now()->addHours(1), function () {
            return Estado::query()
                ->whereRaw("LOWER(TRIM(nombre)) IN ('cancelado', 'anulado')")
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        });
    }

    /**
     * @return array<int, int>
     */
    private function estadosPreReservaActivosIds(): array
    {
        $version = $this->cacheVersion();

        return Cache::remember("day_policy:v{$version}:estados_prereserva_cupo", now()->addHours(1), function () {
            return EstadoPreReserva::query()
                ->whereIn('codigo', [
                    EstadoPreReserva::PENDIENTE_OTP,
                    EstadoPreReserva::OTP_VALIDADO,
                ])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        });
    }

    private function cacheVersion(): int
    {
        return (int) Cache::get('day_policy:version', 1);
    }

    private function cerrar(string $motivo): void
    {
        if (! $this->abierto) {
            return;
        }

        $this->abierto = false;
        $this->motivo = $motivo;
    }

    private function abrir(): void
    {
        $this->abierto = true;
        $this->motivo = null;
    }

    private function estaAbierto(): bool
    {
        return $this->abierto;
    }

    private function respuesta(): array
    {
        $cuposCalculados = $this->abierto ? max(0, $this->capacidadTotal - $this->cuposOcupados) : 0;

        return [
            'abierto'                  => $this->abierto,
            'motivo'                   => $this->motivo,
            'cupos'                    => $cuposCalculados,
            'capacidad'                => $this->capacidadTotal,
            'sucursal_id'              => $this->sucursal->id ?? null,
            'procedimiento_id'         => $this->procedimiento?->id,
            'dias_habiles_visibles'    => $this->sucursal->dias_habiles_visibles ?? 5,

            // 1. Horarios efectivos de la Ventana de Reserva
            'hora_apertura_reserva'    => $this->horaAperturaReserva,
            'hora_cierre_reserva'      => $this->horaCierreReserva,

            // 2. Horarios efectivos de Atención en ventanilla
            'hora'                     => $this->horaInicio,
            'hora_inicio'              => $this->horaInicio,
            'corte_hora'               => $this->horaCorte,

            // Métricas de capacidad
            'cupos_ocupados'           => $this->cuposOcupados,
            'cupos_disponibles'        => $cuposCalculados,
            'fichas_confirmadas'       => $this->fichasConfirmadas,
            'pre_reservas_activas'     => $this->preReservasActivas,
            'capacidad_total_dinamica' => $this->capacidadTotal,
        ];
    }
}
