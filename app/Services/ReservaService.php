<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Estado;
use App\Models\Ficha;
use App\Models\Horario;
use App\Models\Persona;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use App\Models\TipoPersona;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReservaService
{
    public function __construct(
        protected DayPolicy $dayPolicy
    ) {}

    /**
     * MÉTODO 1: Flujo directo / administrativo con transacción atómica y bloqueo de fila.
     */
    public function registrar(array $data): array
    {
        $fechaRaw   = $data['fecha'] ?? '';
        $servicioId = isset($data['servicio_id']) ? (int) $data['servicio_id'] : 0;
        $ci         = str_replace(' ', '', strtoupper(trim((string) ($data['ci'] ?? ''))));

        if (! $fechaRaw || $servicioId <= 0 || $ci === '') {
            return ['status' => 'error', 'message' => 'Datos incompletos.'];
        }

        $sucursal = ! empty($data['sucursal_id'])
            ? Sucursal::find((int) $data['sucursal_id'])
            : Sucursal::porDefecto();

        if (! $sucursal || ! $sucursal->activo) {
            return ['status' => 'error', 'message' => 'La sucursal seleccionada no está disponible.'];
        }

        $servicioModel = Servicio::find($servicioId);
        if (! $servicioModel || ! $servicioModel->activo) {
            return ['status' => 'error', 'message' => 'El servicio seleccionado no está disponible.'];
        }

        $tz       = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');
        $fechaStr = $this->normalizarFechaStr($fechaRaw, $tz);

        $tipoDocumentoObj = $this->resolverTipoDocumento($data);
        if (! $tipoDocumentoObj) {
            return ['status' => 'error', 'message' => 'Tipo de documento no válido.'];
        }

        $tipoDocumentoId = (int) $tipoDocumentoObj->id;
        $esCi            = strtoupper($tipoDocumentoObj->sigla) === 'CI';

        $nombre = trim((string) ($data['nombre'] ?? ''));
        $ap     = trim((string) ($data['apellido_paterno'] ?? ''));
        $am     = trim((string) ($data['apellido_materno'] ?? ''));
        $ciExtClean = str_replace(' ', '', strtoupper(trim((string) ($data['ci_ext'] ?? ''))));
        $ciExt      = ($esCi && $ciExtClean !== '') ? $ciExtClean : '';

        $idCategoria = (int) ($data['tipo_persona_id'] ?? 5);
        $categoria   = TipoPersona::find($idCategoria);

        if (! $categoria || ! $categoria->activo) {
            return ['status' => 'error', 'message' => 'La categoría seleccionada no está disponible.'];
        }

        // Validación parametrizada del código externo (reemplaza las 120h y 12:00 hardcoded)
        $validacionCodigo = $this->validarYFormatearCodigoExterno(
            $servicioModel,
            $data['codigo_apostilla'] ?? null,
            $data['fecha_emision_apostilla'] ?? null,
            $fechaStr,
            $tz
        );

        if ($validacionCodigo['status'] !== 'ok') {
            return $validacionCodigo;
        }

        return DB::transaction(function () use (
            $data,
            $sucursal,
            $servicioModel,
            $categoria,
            $tipoDocumentoId,
            $ci,
            $ciExt,
            $nombre,
            $ap,
            $am,
            $fechaStr,
            $validacionCodigo
        ): array {
            $policy = $this->dayPolicy->forDate(
                date: $fechaStr,
                sucursalId: $sucursal->id,
                procedimientoId: $servicioModel->id,
                forUpdate: true
            );

            if (! $policy['abierto'] || $policy['cupos_disponibles'] <= 0) {
                return [
                    'status'  => 'error',
                    'message' => $policy['motivo'] ?: 'No existen cupos disponibles para esta fecha.',
                ];
            }

            $codigoApostilla = $validacionCodigo['codigo_apostilla'];

            if ($codigoApostilla !== null) {
                $codigoUsado = Ficha::query()
                    ->where('codigo_apostilla', $codigoApostilla)
                    ->whereHas('estado', function (Builder $q) {
                        $q->whereRaw("LOWER(TRIM(nombre)) NOT IN ('cancelado', 'anulado')");
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($codigoUsado) {
                    return ['status' => 'error', 'message' => 'Este código de apostilla ya está en uso.'];
                }
            }

            $persona = Persona::query()
                ->where('tipo_documento_id', $tipoDocumentoId)
                ->where('ci', $ci)
                ->where('ci_ext', $ciExt)
                ->lockForUpdate()
                ->first();

            if ($persona) {
                $fichaBloqueante = Ficha::query()
                    ->where('persona_id', $persona->id)
                    ->whereHas('estado', function (Builder $q) {
                        $q->whereRaw("LOWER(TRIM(nombre)) IN ('pendiente', 'revision', 'revisión')");
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($fichaBloqueante) {
                    return [
                        'status'  => 'error',
                        'message' => 'El ciudadano ya tiene una reserva activa pendiente de atención.',
                    ];
                }
            } else {
                $persona = new Persona([
                    'tipo_documento_id' => $tipoDocumentoId,
                    'ci'                => $ci,
                    'ci_ext'            => $ciExt,
                ]);
            }

            $persona->tipo_documento_id = $tipoDocumentoId;
            $persona->nombre            = $nombre;
            $persona->apellido_paterno  = $ap;
            $persona->apellido_materno  = $am !== '' ? $am : null;
            $persona->ci_ext            = $ciExt;
            if (! empty($data['email']) && empty($persona->email)) {
                $persona->email = strtolower(trim((string) $data['email']));
            }
            $persona->save();

            $payload = array_merge($data, [
                'sucursal_id'             => $sucursal->id,
                'servicio_id'             => $servicioModel->id,
                'fecha'                   => $fechaStr,
                'codigo_apostilla'        => $codigoApostilla,
                'fecha_emision_calculada' => $validacionCodigo['fecha_emision_calculada'],
                'created_from'            => $data['created_from'] ?? PreReserva::ORIGEN_ADMIN,
            ]);

            return $this->crearReservaAtomica(
                $persona,
                $sucursal,
                $servicioModel,
                $categoria,
                $payload,
                $policy
            );
        });
    }

    /**
     * MÉTODO 2: Conversión atómica desde PreReserva tras validar OTP.
     * Se ejecuta dentro de la transacción activa de ValidarOtpService (o abre una propia con savepoint).
     */
    public function convertirPreReserva(PreReserva $preReserva): array
    {
        return DB::transaction(function () use ($preReserva): array {
            $sucursal = $preReserva->sucursal
                ?? ($preReserva->sucursal_id ? Sucursal::find($preReserva->sucursal_id) : null)
                ?? Sucursal::porDefecto();

            if (! $sucursal || ! $sucursal->activo) {
                return [
                    'status'  => 'error',
                    'message' => 'La sucursal asociada a la pre-reserva no se encuentra activa.',
                ];
            }

            $servicioModel = $preReserva->servicio ?? Servicio::find($preReserva->servicio_id);
            if (! $servicioModel || ! $servicioModel->activo) {
                return [
                    'status'  => 'error',
                    'message' => 'El trámite asociado a la pre-reserva no se encuentra activo.',
                ];
            }

            $categoria = $preReserva->tipoPersona;
            if (! $categoria || ! $categoria->activo) {
                return [
                    'status'  => 'error',
                    'message' => 'La categoría de la pre-reserva no es válida o se encuentra inactiva.',
                ];
            }

            $tz       = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');
            $fechaStr = $this->normalizarFechaStr($preReserva->fecha, $tz);

            // Bloqueo pesimista de capacidad ignorando el cupo ya retenido por esta misma PreReserva
            // y omitiendo el cierre de ventana general porque el ciudadano ingresó dentro de horario y con TTL vigente.
            $policy = $this->dayPolicy->forDate(
                date: $fechaStr,
                sucursalId: $sucursal->id,
                procedimientoId: $servicioModel->id,
                forUpdate: true,
                ignorarPreReservaId: $preReserva->id,
                validarVentanaReserva: false
            );

            if (! $policy['abierto'] || $policy['cupos_disponibles'] <= 0) {
                return [
                    'status'  => 'error',
                    'message' => $policy['motivo'] ?? 'Lo sentimos, los cupos para este día se agotaron.',
                ];
            }

            $validacionCodigo = $this->validarYFormatearCodigoExterno(
                $servicioModel,
                $preReserva->codigo_apostilla,
                $preReserva->fecha_emision_apostilla,
                $fechaStr,
                $tz
            );

            if ($validacionCodigo['status'] !== 'ok') {
                return $validacionCodigo;
            }

            $codigoApostilla = $validacionCodigo['codigo_apostilla'];

            if ($codigoApostilla !== null) {
                $codigoUsado = Ficha::query()
                    ->where('codigo_apostilla', $codigoApostilla)
                    ->whereHas('estado', function (Builder $q) {
                        $q->whereRaw("LOWER(TRIM(nombre)) NOT IN ('cancelado', 'anulado')");
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($codigoUsado) {
                    return [
                        'status'  => 'error',
                        'message' => 'El código de apostilla ingresado ya fue utilizado en una reserva confirmada.',
                    ];
                }
            }

            $ci              = str_replace(' ', '', strtoupper(trim((string) $preReserva->ci)));
            $tipoDocumentoId = (int) $preReserva->tipo_documento_id;
            $correo          = strtolower(trim((string) $preReserva->email));
            $tipoDocObjPre   = TipoDocumento::find($tipoDocumentoId);
            $esCiPre         = $tipoDocObjPre && strtoupper(trim((string) $tipoDocObjPre->sigla)) === 'CI';
            $ciExtClean      = str_replace(' ', '', strtoupper(trim((string) ($preReserva->ci_ext ?? ''))));
            $ciExtPre        = ($esCiPre && $ciExtClean !== '') ? $ciExtClean : '';

            $persona = Persona::query()
                ->where('tipo_documento_id', $tipoDocumentoId)
                ->where('ci', $ci)
                ->where('ci_ext', $ciExtPre)
                ->lockForUpdate()
                ->first();

            if (! $persona) {
                $correoDeOtro = Persona::query()
                    ->whereRaw('LOWER(email) = ?', [$correo])
                    ->lockForUpdate()
                    ->exists();

                if ($correoDeOtro) {
                    return [
                        'status'  => 'error',
                        'message' => 'El correo electrónico proporcionado ya se encuentra vinculado a otro documento de identidad.',
                    ];
                }

                $persona                    = new Persona();
                $persona->tipo_documento_id = $tipoDocumentoId;
                $persona->ci                = $ci;
                $persona->ci_ext            = $ciExtPre;
                $persona->email             = $correo;
            } else {
                if (empty($persona->email)) {
                    $correoDeOtro = Persona::query()
                        ->where('id', '!=', $persona->id)
                        ->whereRaw('LOWER(email) = ?', [$correo])
                        ->lockForUpdate()
                        ->exists();

                    if ($correoDeOtro) {
                        return [
                            'status'  => 'error',
                            'message' => 'El correo electrónico proporcionado ya se encuentra vinculado a otro documento de identidad.',
                        ];
                    }

                    $persona->email = $correo;
                } elseif (strcasecmp(trim($persona->email), $correo) !== 0) {
                    return [
                        'status'  => 'error',
                        'message' => 'No fue posible validar la información del documento de identidad con el correo electrónico proporcionado. Si requiere asistencia, comuníquese con el administrador del sistema.',
                    ];
                }

                $fichaActiva = Ficha::query()
                    ->where('persona_id', $persona->id)
                    ->whereHas('estado', function (Builder $q) {
                        $q->whereRaw("LOWER(TRIM(nombre)) IN ('pendiente', 'revision', 'revisión')");
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($fichaActiva) {
                    return [
                        'status'  => 'error',
                        'message' => 'Usted ya cuenta con una ficha activa pendiente de atención.',
                    ];
                }
            }

            $persona->tipo_documento_id = $tipoDocumentoId;
            $persona->nombre            = trim((string) $preReserva->nombre);
            $persona->apellido_paterno  = trim((string) $preReserva->apellido_paterno);
            $persona->apellido_materno  = ! empty($preReserva->apellido_materno)
                ? trim((string) $preReserva->apellido_materno)
                : null;
            $persona->ci_ext = $ciExtPre;
            $persona->save();

            $datos = [
                'sucursal_id'             => $sucursal->id,
                'servicio_id'             => $servicioModel->id,
                'fecha'                   => $fechaStr,
                'ci'                      => $ci,
                'codigo_apostilla'        => $codigoApostilla,
                'fecha_emision_calculada' => $validacionCodigo['fecha_emision_calculada'],
                'ip_address'              => $preReserva->ip_address,
                'user_agent'              => $preReserva->user_agent,
                'created_from'            => $preReserva->created_from ?: PreReserva::ORIGEN_WEB,
            ];

            return $this->crearReservaAtomica(
                $persona,
                $sucursal,
                $servicioModel,
                $categoria,
                $datos,
                $policy
            );
        });
    }

    /**
     * Reemplazo transaccional nativo de `CALL generar_ficha(...)`:
     * - Debe invocarse siempre dentro de DB::transaction() con la fila de capacidad bloqueada.
     * - Asigna el correlativo bloqueando `ficha_counters` con `SELECT ... FOR UPDATE`.
     * - Calcula `fecha_entrega` y `hora_atencion` desde las columnas parametrizables de `servicios`.
     */
    private function crearReservaAtomica(
        Persona $persona,
        Sucursal $sucursal,
        Servicio $servicioModel,
        TipoPersona $categoria,
        array $data,
        array $policy
    ): array {
        $fechaStr         = (string) $data['fecha'];
        $letraParaSistema = $categoria->sigla;
        $tz               = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');

        $estadoPendienteId = Estado::query()
            ->whereRaw("LOWER(TRIM(nombre)) = 'pendiente'")
            ->value('id');

        if (! $estadoPendienteId) {
            return [
                'status'  => 'error',
                'message' => 'Configuración incompleta: no existe el estado Pendiente.',
            ];
        }

        // Resolver horario_id opcional por compatibilidad con reportes legacy (columna ahora nullable)
        $fechaCarbon = Carbon::parse($fechaStr, $tz);
        $diaSemanaEs = ucfirst($fechaCarbon->copy()->locale('es')->isoFormat('dddd'));
        $horarioId   = Horario::query()
            ->where('dia_semana', $diaSemanaEs)
            ->orderBy('id')
            ->value('id');

        // Garantizar fila de contador por (sucursal_id, fecha, servicio_id, tipo_persona) y bloquearla FOR UPDATE
        DB::statement(
            'INSERT INTO `ficha_counters` (`sucursal_id`, `fecha`, `servicio_id`, `tipo_persona`, `last_number`, `created_at`, `updated_at`)
             VALUES (?, ?, ?, ?, 0, NOW(), NOW())
             ON DUPLICATE KEY UPDATE `updated_at` = VALUES(`updated_at`)',
            [$sucursal->id, $fechaStr, $servicioModel->id, $letraParaSistema]
        );

        $counter = DB::table('ficha_counters')
            ->where('sucursal_id', $sucursal->id)
            ->where('fecha', $fechaStr)
            ->where('servicio_id', $servicioModel->id)
            ->where('tipo_persona', $letraParaSistema)
            ->lockForUpdate()
            ->first();

        $maxEnFichas = (int) Ficha::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('servicio_id', $servicioModel->id)
            ->where('fecha_reserva', $fechaStr)
            ->where('tipo_persona', $letraParaSistema)
            ->lockForUpdate()
            ->max('numero_ficha');

        $numeroFicha = max((int) ($counter->last_number ?? 0), $maxEnFichas) + 1;

        DB::table('ficha_counters')
            ->where('id', $counter->id)
            ->update([
                'last_number' => $numeroFicha,
                'updated_at'  => now(),
            ]);

        // Parametrización desde el procedimiento (`servicios`)
        $minutosPorFicha = max(1, (int) ($servicioModel->minutos_por_ficha ?: 2));
        $diasEntrega     = max(0, (int) ($servicioModel->dias_entrega ?? 3));

        $ahoraSucursal = Carbon::now($tz);
        $horaInicioCfg = Carbon::parse($fechaStr . ' ' . $policy['hora_inicio'], $tz);

        if ($fechaCarbon->isSameDay($ahoraSucursal) && $ahoraSucursal->greaterThan($horaInicioCfg)) {
            $horaBase = $ahoraSucursal->copy()->startOfMinute();
        } else {
            $horaBase = $horaInicioCfg;
        }

        $horaAtencion = $horaBase->copy()->addMinutes(
            max(0, $numeroFicha - 1) * $minutosPorFicha
        );

        $ficha = Ficha::create([
            'sucursal_id'             => $sucursal->id,
            'persona_id'              => $persona->id,
            'servicio_id'             => $servicioModel->id,
            'horario_id'              => $horarioId ? (int) $horarioId : null,
            'estado_id'               => (int) $estadoPendienteId,
            'tipo_persona'            => $letraParaSistema,
            'tipo_persona_id'         => $categoria->id,
            'numero_ficha'            => $numeroFicha,
            'fecha_reserva'           => $fechaStr,
            'fecha_entrega'           => $fechaCarbon->copy()->addDays($diasEntrega)->toDateString(),
            'hora_atencion'           => $horaAtencion->format('H:i:s'),
            'codigo_apostilla'        => $data['codigo_apostilla'] ?? null,
            'fecha_emision_apostilla' => $data['fecha_emision_calculada'] ?? null,
            'ip_address'              => $data['ip_address'] ?? request()->ip(),
            'user_agent'              => $data['user_agent'] ?? request()->userAgent(),
            'created_from'            => $data['created_from'] ?? PreReserva::ORIGEN_WEB,
        ]);

        $ficha->load([
            'persona.tipoDocumento',
            'estado',
            'servicio',
            'tipoPersona',
            'sucursal',
        ]);

        DayPolicy::flushCache($sucursal->id, $fechaStr);

        return [
            'status'         => 'ok',
            'ficha'          => $ficha,
            'numeroFicha'    => $ficha->codigo_completo,
            'servicio'       => $ficha->servicio->nombre ?? $servicioModel->nombre,
            'fecha'          => Carbon::parse($fechaStr, $tz),
            'persona'        => $persona,
            'tipo_doc_sigla' => $persona->tipoDocumento->sigla ?? 'CI',
            'nombre'         => trim(($persona->nombre ?? '') . ' ' . ($persona->apellido_paterno ?? '')),
            'ci'             => $persona->ci ?? $data['ci'],
            'verify_code'    => $ficha->verify_code ?? 'N/A',
            'verificar_url'  => $ficha->verify_code
                ? route('verificar.show', ['code' => $ficha->verify_code])
                : null,
        ];
    }

    private function resolverTipoDocumento(array $data): ?TipoDocumento
    {
        if (! empty($data['tipo_documento_id'])) {
            return TipoDocumento::find((int) $data['tipo_documento_id']);
        }

        $raw = trim((string) ($data['tipo_documento'] ?? 'CI'));

        if (ctype_digit($raw)) {
            return TipoDocumento::find((int) $raw);
        }

        return TipoDocumento::where('sigla', strtoupper($raw))->first()
            ?? TipoDocumento::orderBy('id')->first();
    }

    private function normalizarFechaStr(DateTimeInterface|string $fecha, string $timezone): string
    {
        if ($fecha instanceof DateTimeInterface) {
            return Carbon::parse($fecha->format('Y-m-d'), $timezone)->toDateString();
        }

        return Carbon::parse((string) $fecha, $timezone)->toDateString();
    }

    private function validarYFormatearCodigoExterno(
        Servicio $servicio,
        mixed $codigoRaw,
        mixed $fechaEmisionRaw,
        string $fechaCitaStr,
        string $timezone
    ): array {
        $codigo = $codigoRaw !== null ? strtoupper(trim((string) $codigoRaw)) : '';
        $codigo = $codigo !== '' ? $codigo : null;

        if ($servicio->requiere_codigo_externo && ($codigo === null || empty($fechaEmisionRaw))) {
            return [
                'status'  => 'error',
                'message' => 'Este trámite requiere el código de verificación y su fecha de emisión.',
            ];
        }

        if ($codigo !== null) {
            if ($servicio->codigo_min_len && strlen($codigo) < $servicio->codigo_min_len) {
                return [
                    'status'  => 'error',
                    'message' => "El código debe tener al menos {$servicio->codigo_min_len} caracteres.",
                ];
            }
            if ($servicio->codigo_max_len && strlen($codigo) > $servicio->codigo_max_len) {
                return [
                    'status'  => 'error',
                    'message' => "El código no puede exceder {$servicio->codigo_max_len} caracteres.",
                ];
            }
        }

        if (empty($fechaEmisionRaw)) {
            return [
                'status'                  => 'ok',
                'codigo_apostilla'        => $codigo,
                'fecha_emision_calculada' => null,
            ];
        }

        $ahora = Carbon::now($timezone);
        $emisionDia = $fechaEmisionRaw instanceof DateTimeInterface
            ? $fechaEmisionRaw->format('Y-m-d')
            : Carbon::parse((string) $fechaEmisionRaw, $timezone)->toDateString();

        $dtEmision = ($emisionDia === $ahora->toDateString())
            ? $ahora->copy()
            : Carbon::parse($emisionDia . ' 23:59:59', $timezone);

        $dtCita = Carbon::parse($fechaCitaStr, $timezone)->startOfDay();

        if ($dtEmision->copy()->startOfDay()->gt($ahora->copy()->startOfDay())) {
            return ['status' => 'error', 'message' => 'La fecha de emisión no puede ser futura.'];
        }

        if ($dtCita->lt($dtEmision->copy()->startOfDay())) {
            return ['status' => 'error', 'message' => 'La cita no puede ser anterior a la emisión del código.'];
        }

        if ($servicio->vigencia_codigo_horas) {
            $horasVigencia = (int) $servicio->vigencia_codigo_horas;
            $horaLimite    = $servicio->hora_limite_codigo ?: '12:00:00';

            $muerteCodigo = $dtEmision->copy()->addHours($horasVigencia);
            $corteCita    = Carbon::parse($fechaCitaStr . ' ' . $horaLimite, $timezone);

            if ($muerteCodigo->lessThan($corteCita)) {
                return [
                    'status'  => 'error',
                    'message' => "El código vencerá antes de su atención (Máximo {$horasVigencia}h).",
                ];
            }
        }

        return [
            'status'                  => 'ok',
            'codigo_apostilla'        => $codigo,
            'fecha_emision_calculada' => $dtEmision,
        ];
    }
}
