<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\OtpServiceInterface;
use App\DTOs\OtpGenerado;
use App\Events\PreReservaCreada;
use App\Exceptions\CorreoNoCoincideException;
use App\Exceptions\CupoNoDisponibleException;
use App\Exceptions\PreReservaExistenteException;
use App\Exceptions\UsuarioBloqueoTemporalException;
use App\Models\Configuracion;
use App\Models\EstadoPreReserva;
use App\Models\Ficha;
use App\Models\Persona;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PreReservaService
{
    public function __construct(
        protected OtpServiceInterface $otpService,
        protected DayPolicy $dayPolicy,
    ) {}

    /**
     * Verifica en modo solo lectura (sin lockForUpdate) si un código de apostilla/externo
     * ya está retenido por una pre-reserva vigente o utilizado en una ficha no cancelada/anulada.
     *
     * @return array{codigo: string, message: string}|null
     */
    public function verificarCodigoApostilla(string $codigo): ?array
    {
        $codigoApostilla = strtoupper(trim($codigo));

        if ($codigoApostilla === '') {
            return null;
        }

        $apostillaEnProceso = PreReserva::activas()
            ->whereHas('estado', function (Builder $q) {
                $q->whereIn('codigo', [
                    EstadoPreReserva::PENDIENTE_OTP,
                    EstadoPreReserva::OTP_VALIDADO,
                ]);
            })
            ->where('codigo_apostilla', $codigoApostilla)
            ->exists();

        if ($apostillaEnProceso) {
            return [
                'codigo'  => 'APOSTILLA_EN_USO',
                'message' => 'El código de apostilla ingresado ya se encuentra en proceso de reserva.',
            ];
        }

        $apostillaUsada = Ficha::query()
            ->where('codigo_apostilla', $codigoApostilla)
            ->whereHas('estado', function (Builder $q) {
                $q->whereRaw("LOWER(TRIM(nombre)) NOT IN ('cancelado', 'anulado')");
            })
            ->exists();

        if ($apostillaUsada) {
            return [
                'codigo'  => 'APOSTILLA_EN_USO',
                'message' => 'El código de apostilla ingresado ya fue utilizado en una reserva confirmada.',
            ];
        }

        return null;
    }

    /**
     * Pre-chequeo de solo lectura para el Paso 3 del wizard (sin lockForUpdate).
     * Verifica únicamente:
     *   1) Bloqueo temporal por pre-reservas vencidas.
     *   2) Ficha activa por (tipo_documento_id, ci, ci_ext).
     *   3) Pre-reserva vigente por (tipo_documento_id, ci, ci_ext).
     *   4) Código de apostilla ya en proceso o utilizado en una ficha activa.
     *   5) Coincidencia / unicidad de correo electrónico (si se envía `email`), sin exponer datos personales.
     *
     * @return array{codigo: string, message: string}|null
     */
    public function verificarElegibilidadDocumento(array $datos): ?array
    {
        $config          = Configuracion::first();
        $tipoDocumentoId = (int) ($datos['tipo_documento_id'] ?? 0);
        $ci              = str_replace(' ', '', strtoupper(trim((string) ($datos['ci'] ?? ''))));

        if ($tipoDocumentoId <= 0 || $ci === '') {
            return null;
        }

        $ciExt = $this->normalizarCiExt($tipoDocumentoId, $datos['ci_ext'] ?? null);

        // 1. Bloqueo temporal por seguridad OTP vigente o límite de pre-reservas vencidas
        if ($config) {
            $bloqueoTemporal = $this->obtenerBloqueoTemporalDocumento($tipoDocumentoId, $ci, $ciExt, $config);
            if ($bloqueoTemporal !== null) {
                return $bloqueoTemporal;
            }
        }

        // 2. Ficha activa (índice único compuesto personas_tipo_ci_ext_unique)
        $persona = Persona::query()
            ->where('tipo_documento_id', $tipoDocumentoId)
            ->where('ci', $ci)
            ->where('ci_ext', $ciExt)
            ->first(['id']);

        if ($persona) {
            $tieneFichaActiva = Ficha::query()
                ->where('persona_id', $persona->id)
                ->whereHas('estado', function (Builder $query) {
                    $query->whereRaw("LOWER(TRIM(nombre)) IN ('pendiente', 'revision', 'revisión')");
                })
                ->exists();

            if ($tieneFichaActiva) {
                return [
                    'codigo'  => 'FICHA_ACTIVA',
                    'message' => 'Usted ya tiene una ficha activa. Debe concluir ese trámite antes de generar una nueva reserva.',
                ];
            }
        }

        // 3. Pre-reserva vigente
        $existeCiActivo = PreReserva::activas()
            ->whereHas('estado', function (Builder $q) {
                $q->whereIn('codigo', [
                    EstadoPreReserva::PENDIENTE_OTP,
                    EstadoPreReserva::OTP_VALIDADO,
                ]);
            })
            ->where('tipo_documento_id', $tipoDocumentoId)
            ->where('ci', $ci)
            ->when($ciExt === '', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereNull('ci_ext')
                        ->orWhere('ci_ext', '');
                });
            }, fn (Builder $q) => $q->where('ci_ext', $ciExt))
            ->exists();

        if ($existeCiActivo) {
            return [
                'codigo'  => 'PRERESERVA_ACTIVA',
                'message' => 'Ya tiene una pre-reserva en proceso. Debe completar la validación OTP o esperar a que expire para iniciar una nueva solicitud.',
            ];
        }

        // 4. Código de apostilla ya en proceso o utilizado en ficha activa
        if (! empty($datos['codigo_apostilla'])) {
            $bloqueoApostilla = $this->verificarCodigoApostilla((string) $datos['codigo_apostilla']);
            if ($bloqueoApostilla !== null) {
                return $bloqueoApostilla;
            }
        }

        // 5. Correo electrónico (misma regla que validarCorreoPersona, sin exponer datos personales)
        $correo = strtolower(trim((string) ($datos['email'] ?? '')));
        if ($correo !== '') {
            if ($persona !== null) {
                $correoPersona = DB::table('personas')
                    ->where('id', $persona->id)
                    ->value('email');

                if (! empty($correoPersona)) {
                    if (strcasecmp(trim((string) $correoPersona), $correo) !== 0) {
                        return [
                            'codigo'  => 'CORREO_NO_COINCIDE',
                            'message' => 'El correo electrónico no coincide con el registrado para este documento.',
                        ];
                    }
                } else {
                    $correoDeOtro = Persona::query()
                        ->where('id', '!=', $persona->id)
                        ->whereRaw('LOWER(email) = ?', [$correo])
                        ->exists();

                    if ($correoDeOtro) {
                        return [
                            'codigo'  => 'CORREO_EN_USO',
                            'message' => 'El correo electrónico ingresado ya se encuentra registrado para otro documento de identidad.',
                        ];
                    }
                }
            } else {
                $correoEnUso = Persona::query()
                    ->whereRaw('LOWER(email) = ?', [$correo])
                    ->exists();

                if ($correoEnUso) {
                    return [
                        'codigo'  => 'CORREO_EN_USO',
                        'message' => 'El correo electrónico ingresado ya se encuentra registrado para otro documento de identidad.',
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Orquesta la creación atómica de una Pre-Reserva bloqueando la fila de capacidad
     * y registros críticos dentro de una transacción para impedir condiciones de carrera.
     */
    public function crear(array $datos): PreReserva
    {
        $config = Configuracion::firstOrFail();

        $sucursal = ! empty($datos['sucursal_id'])
            ? Sucursal::findOrFail((int) $datos['sucursal_id'])
            : Sucursal::porDefecto();

        $servicio = Servicio::findOrFail((int) $datos['servicio_id']);

        if (! $servicio->activo) {
            throw new CupoNoDisponibleException('El trámite seleccionado no se encuentra disponible.');
        }

        $datos['sucursal_id'] = $sucursal->id;
        $datos['ci']          = str_replace(' ', '', strtoupper(trim((string) $datos['ci'])));
        $datos['email']       = strtolower(trim((string) $datos['email']));
        $tipoDocumentoId      = (int) $datos['tipo_documento_id'];
        $ciExt                = $this->normalizarCiExt($tipoDocumentoId, $datos['ci_ext'] ?? null);
        $datos['ci_ext']      = $ciExt;

        $modoReserva = (int) ($config->modo_reserva ?? 0);

        if ($modoReserva === 1) {
            // Modo Siguiente Día Hábil Automático: ignorar cualquier fecha enviada por el cliente
            // y aplicar estrictamente la fecha calculada por el servidor.
            $auto = $this->dayPolicy->resolverSiguienteDiaHabilAutomatico($sucursal->id, $servicio->id);

            if (! $auto['permitido'] || empty($auto['fecha'])) {
                throw new CupoNoDisponibleException(
                    $auto['motivo'] ?: 'No existen cupos ni días hábiles disponibles en este momento.'
                );
            }

            $datos['fecha'] = $auto['fecha'];
        } else {
            // Modo Calendario: impedir reservas más allá de dias_habiles_visibles por POST manipulado.
            $diasHabilesVisibles = max(1, (int) ($sucursal->dias_habiles_visibles ?: ($config->dias_habiles_visibles ?? 5)));
            $horizonte = $this->dayPolicy->resolverHorizonteCalendario(
                sucursalId: $sucursal->id,
                procedimientoId: $servicio->id,
                diasHabilesVisibles: $diasHabilesVisibles
            );

            if ((string) $datos['fecha'] > $horizonte['max_fecha_horizonte']) {
                throw new CupoNoDisponibleException(
                    "La fecha seleccionada supera el horizonte habilitado de {$horizonte['dias_habiles']} día(s) hábil(es)."
                );
            }
        }

        $this->validarVigenciaCodigoExterno($servicio, $datos, $sucursal->timezone);

        $otpPlano = null;

        $preReserva = DB::transaction(function () use ($datos, $config, $sucursal, $servicio, $tipoDocumentoId, $ciExt, &$otpPlano): PreReserva {
            // 1. Bloqueo pesimista de capacidad y verificación atómica de cupo disponible
            $this->validarDisponibilidadAtomica(
                (string) $datos['fecha'],
                $sucursal->id,
                $servicio->id
            );

            // 2. Validaciones concurrentes bajo la transacción activa
            $this->validarBloqueoUsuario($datos['ci'], $config, $tipoDocumentoId, $ciExt);
            $this->validarCorreoPersona($datos, $ciExt);
            $this->validarFichaActiva($datos['ci'], $tipoDocumentoId, $ciExt);
            $this->validarPreReservaExistente($datos, $ciExt);

            $estado       = $this->obtenerEstadoPendiente();
            $expiraciones = $this->calcularExpiraciones($config);
            $otpInfo      = $this->otpService->generar();
            $otpPlano     = $otpInfo->codigoPlano;

            $datosPersistencia = $this->prepararDatosPersistencia(
                $datos,
                $estado,
                $otpInfo,
                $expiraciones
            );

            $preReserva = $this->crearPreReserva($datosPersistencia);

            DayPolicy::flushCache($sucursal->id, (string) $datos['fecha']);

            return $preReserva;
        }, 3);

        // Disparar el evento fuera de la transacción para que el envío SMTP no retenga locks FOR UPDATE
        event(new PreReservaCreada($preReserva, (string) $otpPlano));

        return $preReserva;
    }

    /*
    |--------------------------------------------------------------------------
    | Validaciones de Negocio y Concurrencia
    |--------------------------------------------------------------------------
    */

    private function validarDisponibilidadAtomica(
        string $fecha,
        int $sucursalId,
        int $procedimientoId
    ): void {
        $estadoDia = $this->dayPolicy->forDate(
            date: $fecha,
            sucursalId: $sucursalId,
            procedimientoId: $procedimientoId,
            forUpdate: true
        );

        if (! $estadoDia['abierto'] || $estadoDia['cupos_disponibles'] <= 0) {
            throw new CupoNoDisponibleException(
                $estadoDia['motivo'] ?? 'No existen cupos disponibles para la fecha seleccionada.'
            );
        }
    }

    private function validarVigenciaCodigoExterno(
        Servicio $servicio,
        array $datos,
        ?string $timezone = null
    ): void {
        $tz          = $timezone ?: config('app.timezone', 'America/La_Paz');
        $codigo      = trim((string) ($datos['codigo_apostilla'] ?? ''));
        $fechaRaw    = trim((string) ($datos['fecha_emision_apostilla'] ?? ''));
        $fechaCitaIn = trim((string) ($datos['fecha'] ?? ''));

        if ($servicio->requiere_codigo_externo && ($codigo === '' || $fechaRaw === '')) {
            throw new PreReservaExistenteException(
                'Este trámite requiere ingresar el código de verificación y su fecha de emisión.'
            );
        }

        if ($codigo !== '') {
            if ($servicio->codigo_min_len && strlen($codigo) < $servicio->codigo_min_len) {
                throw new PreReservaExistenteException(
                    "El código de verificación debe tener al menos {$servicio->codigo_min_len} caracteres."
                );
            }
            if ($servicio->codigo_max_len && strlen($codigo) > $servicio->codigo_max_len) {
                throw new PreReservaExistenteException(
                    "El código de verificación no puede exceder {$servicio->codigo_max_len} caracteres."
                );
            }
        }

        if ($fechaRaw === '' || $fechaCitaIn === '') {
            return;
        }

        $ahora = Carbon::now($tz);
        $fechaSoloDia = Carbon::parse($fechaRaw, $tz)->toDateString();

        $dtEmision = ($fechaSoloDia === $ahora->toDateString())
            ? $ahora->copy()
            : Carbon::parse($fechaSoloDia . ' 23:59:59', $tz);

        $dtCita = Carbon::parse($fechaCitaIn, $tz)->startOfDay();

        if ($dtEmision->copy()->startOfDay()->gt($ahora->copy()->startOfDay())) {
            throw new CupoNoDisponibleException('La fecha de emisión del código no puede ser futura.');
        }

        if ($dtCita->lt($dtEmision->copy()->startOfDay())) {
            throw new CupoNoDisponibleException('La fecha de la cita no puede ser anterior a la emisión del código.');
        }

        if ($servicio->vigencia_codigo_horas) {
            $horasVigencia = (int) $servicio->vigencia_codigo_horas;
            $horaLimiteStr = $servicio->hora_limite_codigo ?: '12:00:00';

            $muerteCodigo = $dtEmision->copy()->addHours($horasVigencia);
            $corteCita    = Carbon::parse($dtCita->toDateString() . ' ' . $horaLimiteStr, $tz);

            if ($muerteCodigo->lessThan($corteCita)) {
                throw new CupoNoDisponibleException(
                    "El código vencerá antes de su atención (vigencia máxima de {$horasVigencia} horas)."
                );
            }
        }
    }

    private function validarPreReservaExistente(array $datos, string $ciExt): void
    {
        $tipoDocumentoId = (int) $datos['tipo_documento_id'];

        $existeCiActivo = PreReserva::activas()
            ->whereHas('estado', function (Builder $q) {
                $q->whereIn('codigo', [
                    EstadoPreReserva::PENDIENTE_OTP,
                    EstadoPreReserva::OTP_VALIDADO,
                ]);
            })
            ->where('tipo_documento_id', $tipoDocumentoId)
            ->where('ci', $datos['ci'])
            ->when($ciExt === '', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereNull('ci_ext')
                        ->orWhere('ci_ext', '');
                });
            }, fn (Builder $q) => $q->where('ci_ext', $ciExt))
            ->lockForUpdate()
            ->exists();

        if ($existeCiActivo) {
            throw new PreReservaExistenteException(
                'Ya tiene una pre-reserva en proceso. Debe completar la validación OTP o esperar a que expire para iniciar una nueva solicitud.'
            );
        }

        if (! empty($datos['codigo_apostilla'])) {
            $codigoApostilla = strtoupper(trim((string) $datos['codigo_apostilla']));

            $apostillaEnProceso = PreReserva::activas()
                ->whereHas('estado', function (Builder $q) {
                    $q->whereIn('codigo', [
                        EstadoPreReserva::PENDIENTE_OTP,
                        EstadoPreReserva::OTP_VALIDADO,
                    ]);
                })
                ->where('codigo_apostilla', $codigoApostilla)
                ->lockForUpdate()
                ->exists();

            if ($apostillaEnProceso) {
                throw new PreReservaExistenteException(
                    'El código de apostilla ingresado ya se encuentra en proceso de reserva.'
                );
            }

            // Excluir fichas canceladas o anuladas para permitir reutilizar códigos liberados
            $apostillaUsada = Ficha::query()
                ->where('codigo_apostilla', $codigoApostilla)
                ->whereHas('estado', function (Builder $q) {
                    $q->whereRaw("LOWER(TRIM(nombre)) NOT IN ('cancelado', 'anulado')");
                })
                ->lockForUpdate()
                ->exists();

            if ($apostillaUsada) {
                throw new PreReservaExistenteException(
                    'El código de apostilla ingresado ya fue utilizado en una reserva confirmada.'
                );
            }
        }
    }

    /**
     * Evalúa en una sola ruta reutilizable:
     *   - Regla A: bloqueo vigente por seguridad OTP (`BLOQUEADA_POR_SEGURIDAD` + `otp_locked_until > NOW()`).
     *   - Regla B: límite de pre-reservas vencidas dentro de `horas_bloqueo_temporal`.
     *
     * @return array{codigo: string, message: string}|null
     */
    private function obtenerBloqueoTemporalDocumento(
        int $tipoDocumentoId,
        string $ci,
        string $ciExt,
        Configuracion $config
    ): ?array {
        $ahora = now();

        // Regla A — Bloqueo por seguridad OTP vigente
        $bloqueadaPorSeguridad = PreReserva::query()
            ->where('tipo_documento_id', $tipoDocumentoId)
            ->where('ci', $ci)
            ->when($ciExt === '', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereNull('ci_ext')
                        ->orWhere('ci_ext', '');
                });
            }, fn (Builder $q) => $q->where('ci_ext', $ciExt))
            ->whereHas('estado', function (Builder $q) {
                $q->where('codigo', EstadoPreReserva::BLOQUEADA_POR_SEGURIDAD);
            })
            ->where('otp_locked_until', '>', $ahora)
            ->exists();

        if ($bloqueadaPorSeguridad) {
            return [
                'codigo'  => 'BLOQUEO_TEMPORAL',
                'message' => 'Tu documento se encuentra bloqueado temporalmente por seguridad debido a múltiples intentos fallidos de verificación. Intenta nuevamente más tarde.',
            ];
        }

        // Regla B — Límite de pre-reservas vencidas
        $umbralHoras  = (int) $config->horas_bloqueo_temporal;
        $maxIntentos  = (int) $config->max_prereservas_vencidas;
        $umbralTiempo = $ahora->copy()->subHours($umbralHoras);

        $conteoExpiradas = PreReserva::query()
            ->where('tipo_documento_id', $tipoDocumentoId)
            ->where('ci', $ci)
            ->when($ciExt === '', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereNull('ci_ext')
                        ->orWhere('ci_ext', '');
                });
            }, fn (Builder $q) => $q->where('ci_ext', $ciExt))
            ->where('created_at', '>=', $umbralTiempo)
            ->where(function (Builder $query) use ($ahora) {
                $query->whereHas('estado', function (Builder $q) {
                    $q->where('codigo', EstadoPreReserva::EXPIRADA);
                })->orWhere(function (Builder $q) use ($ahora) {
                    $q->whereHas('estado', function (Builder $qq) {
                        $qq->pendienteOtp();
                    })->where('expires_at', '<', $ahora);
                });
            })
            ->count();

        if ($conteoExpiradas >= $maxIntentos) {
            return [
                'codigo'  => 'BLOQUEO_TEMPORAL',
                'message' => "Has superado el límite de pre-reservas no confirmadas. Tu cuenta ha sido bloqueada temporalmente por {$umbralHoras} horas.",
            ];
        }

        return null;
    }

    private function validarBloqueoUsuario(string $ci, Configuracion $config, int $tipoDocumentoId, string $ciExt): void
    {
        $bloqueo = $this->obtenerBloqueoTemporalDocumento($tipoDocumentoId, $ci, $ciExt, $config);

        if ($bloqueo !== null) {
            throw new UsuarioBloqueoTemporalException($bloqueo['message']);
        }
    }

    private function validarFichaActiva(string $ci, int $tipoDocumentoId, string $ciExt): void
    {
        $persona = Persona::query()
            ->where('tipo_documento_id', $tipoDocumentoId)
            ->where('ci', $ci)
            ->where('ci_ext', $ciExt)
            ->lockForUpdate()
            ->first();

        if (! $persona) {
            return;
        }

        $tieneFichaActiva = Ficha::query()
            ->where('persona_id', $persona->id)
            ->whereHas('estado', function (Builder $query) {
                $query->whereRaw("LOWER(TRIM(nombre)) IN ('pendiente', 'revision', 'revisión')");
            })
            ->lockForUpdate()
            ->exists();

        if ($tieneFichaActiva) {
            throw new PreReservaExistenteException(
                'Usted ya tiene una ficha activa. Debe concluir ese trámite antes de generar una nueva reserva.'
            );
        }
    }

    private function validarCorreoPersona(array $datos, string $ciExt): void
    {
        $correo = strtolower(trim((string) $datos['email']));

        $persona = Persona::query()
            ->where('tipo_documento_id', (int) $datos['tipo_documento_id'])
            ->where('ci', $datos['ci'])
            ->where('ci_ext', $ciExt)
            ->lockForUpdate()
            ->first();

        if ($persona !== null) {
            if (! empty($persona->email) && strcasecmp(trim($persona->email), $correo) !== 0) {
                throw new CorreoNoCoincideException(
                    'El correo electrónico ingresado no coincide con el registrado para este ciudadano.'
                );
            }

            return;
        }

        $correoEnUso = Persona::query()
            ->whereRaw('LOWER(email) = ?', [$correo])
            ->lockForUpdate()
            ->exists();

        if ($correoEnUso) {
            throw new CorreoNoCoincideException(
                'El correo electrónico ingresado ya se encuentra registrado para otro documento de identidad.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers de Negocio y Persistencia
    |--------------------------------------------------------------------------
    */

    private function normalizarCiExt(int $tipoDocumentoId, mixed $ciExtRaw): string
    {
        $tipoDoc = TipoDocumento::find($tipoDocumentoId);
        $esCi    = $tipoDoc && strtoupper(trim((string) $tipoDoc->sigla)) === 'CI';
        $clean   = str_replace(' ', '', strtoupper(trim((string) $ciExtRaw)));

        return ($esCi && $clean !== '') ? $clean : '';
    }

    private function obtenerEstadoPendiente(): EstadoPreReserva
    {
        return EstadoPreReserva::pendienteOtp()->firstOrFail();
    }

    private function calcularExpiraciones(Configuracion $config): array
    {
        $ttlPreReserva = (int) $config->ttl_prereserva;
        $ttlOtp        = (int) config('reservas.otp.ttl_minutes', 5);
        $ahora         = now();

        return [
            'preReservaExpiresAt' => $ahora->copy()->addMinutes($ttlPreReserva),
            'otpExpiresAt'        => $ahora->copy()->addMinutes($ttlOtp),
        ];
    }

    private function prepararDatosPersistencia(
        array $datos,
        EstadoPreReserva $estado,
        OtpGenerado $otp,
        array $expiraciones
    ): array {
        return [
            'sucursal_id'             => (int) $datos['sucursal_id'],
            'servicio_id'             => (int) $datos['servicio_id'],
            'fecha'                   => $datos['fecha'],
            'created_from'            => $datos['created_from'] ?? PreReserva::ORIGEN_WEB,
            'tipo_documento_id'       => (int) $datos['tipo_documento_id'],
            'tipo_persona_id'         => (int) $datos['tipo_persona_id'],
            'ci'                      => $datos['ci'],
            'ci_ext'                  => ! empty($datos['ci_ext']) ? $datos['ci_ext'] : null,
            'nombre'                  => $datos['nombre'],
            'apellido_paterno'        => $datos['apellido_paterno'],
            'apellido_materno'        => $datos['apellido_materno'] ?? null,
            'email'                   => $datos['email'],
            'codigo_apostilla'        => ! empty($datos['codigo_apostilla']) ? $datos['codigo_apostilla'] : null,
            'fecha_emision_apostilla' => ! empty($datos['fecha_emision_apostilla']) ? $datos['fecha_emision_apostilla'] : null,
            'device_fingerprint'      => $datos['device_fingerprint'] ?? null,
            'estado_id'               => $estado->id,
            'otp_hash'                => $otp->hash,
            'otp_expires_at'          => $expiraciones['otpExpiresAt'],
            'otp_attempts'            => 0,
            'last_otp_sent_at'        => now(),
            'ip_address'              => $datos['ip_address'] ?? null,
            'user_agent'              => $datos['user_agent'] ?? null,
            'expires_at'              => $expiraciones['preReservaExpiresAt'],
        ];
    }

    private function crearPreReserva(array $datos): PreReserva
    {
        return PreReserva::create($datos);
    }

    /**
     * Regenera un nuevo código OTP respetando la vigencia de la pre-reserva.
     */
    public function regenerarOtp(PreReserva $preReserva): void
    {
        $ttlOtp = (int) config('reservas.otp.ttl_minutes', 5);
        $otpInfo = $this->otpService->generar();

        $nuevoOtpExpires = now()->addMinutes($ttlOtp);
        if ($preReserva->expires_at && $nuevoOtpExpires->greaterThan($preReserva->expires_at)) {
            $nuevoOtpExpires = $preReserva->expires_at->copy();
        }

        $preReserva->update([
            'otp_hash'         => $otpInfo->hash,
            'otp_expires_at'   => $nuevoOtpExpires,
            'last_otp_sent_at' => now(),
        ]);

        event(new PreReservaCreada(
            $preReserva->fresh(),
            $otpInfo->codigoPlano
        ));
    }
}
