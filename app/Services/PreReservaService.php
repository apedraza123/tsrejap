<?php

declare(strict_types=1);

namespace App\Services;

// Modelos y DTOs
use App\Models\Ficha;
use App\Models\PreReserva;
use App\Models\EstadoPreReserva;
use App\Models\Configuracion;
use App\DTOs\OtpGenerado;

// Contratos e interfaces
use App\Contracts\OtpServiceInterface;
use Illuminate\Database\Eloquent\Builder;

// Excepciones
use App\Exceptions\CupoNoDisponibleException;
use App\Exceptions\PreReservaExistenteException;
use App\Exceptions\UsuarioBloqueoTemporalException;

// Evento
use App\Events\PreReservaCreada;

// Laravel
use Illuminate\Support\Facades\DB;

class PreReservaService
{
    public function __construct(
        protected OtpServiceInterface $otpService,
        protected DayPolicy $dayPolicy,
    ) {}

    /**
     * Orquesta el flujo completo de creación de una Pre-Reserva.
     */
    public function crear(array $datos): PreReserva
    {
        $config = Configuracion::firstOrFail();

        // 1. VALIDACIONES "BARATAS" (Fuera de la transacción)
        // Evitamos abrir transacciones si el usuario ya está bloqueado o el día está lleno.
       $this->validarBloqueoUsuario($datos['ci'], $config);
        $this->validarFichaActiva($datos['ci']);
        $this->validarDisponibilidad($datos['fecha']);
        // 2. INICIO DE TRANSACCIÓN ATÓMICA
        return DB::transaction(function () use ($datos, $config): PreReserva {
            
            // 3. VALIDACIÓN CONCURRENTE (Previene Race Conditions / TOCTOU)
            $this->validarPreReservaExistente($datos);
            
            $estado = $this->obtenerEstadoPendiente();
            $expiraciones = $this->calcularExpiraciones($config);
            $otpInfo = $this->otpService->generar();

            $datosPersistencia = $this->prepararDatosPersistencia(
                $datos,
                $estado,
                $otpInfo, 
                $expiraciones
            );

            $preReserva = $this->crearPreReserva($datosPersistencia);

            event(new PreReservaCreada($preReserva, $otpInfo->codigoPlano));

            return $preReserva;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Validaciones de Negocio
    |--------------------------------------------------------------------------
    */

    private function validarDisponibilidad(string $fecha): void 
    {
        $estadoDia = $this->dayPolicy->forDate($fecha);

        if (!$estadoDia['abierto'] || $estadoDia['cupos_disponibles'] <= 0) {
            throw new CupoNoDisponibleException(
                $estadoDia['motivo'] ?? 'No existen cupos disponibles para la fecha seleccionada.'
            );
        }
    }

   private function validarPreReservaExistente(array $datos): void
{
    // RN-PR-01:
    // Un ciudadano solo puede tener una PreReserva activa simultáneamente,
    // independientemente de la fecha seleccionada.
    $existeCiActivo = PreReserva::activas()
        ->pendientesOtp()
        ->where('ci', $datos['ci'])
        ->exists();

    if ($existeCiActivo) {
        throw new PreReservaExistenteException(
            'Ya tiene una pre-reserva en proceso. Debe completar la validación OTP o esperar a que expire para iniciar una nueva solicitud.'
        );
    }

    // 2. Validar Código de Apostilla
    if (!empty($datos['codigo_apostilla'])) {

        $apostillaEnProceso = PreReserva::activas()
        ->pendientesOtp()
        ->where('codigo_apostilla', $datos['codigo_apostilla'])
        ->exists();

        if ($apostillaEnProceso) {
            throw new PreReservaExistenteException(
                'El código de apostilla ingresado ya se encuentra en proceso de reserva.'
            );
        }

        $apostillaUsada = Ficha::where('codigo_apostilla', $datos['codigo_apostilla'])->exists();

        if ($apostillaUsada) {
            throw new PreReservaExistenteException(
                'El código de apostilla ingresado ya fue utilizado en una reserva confirmada.'
            );
        }
    }
}

    private function validarBloqueoUsuario(string $ci, Configuracion $config): void
    {
        $umbralHoras = $config->horas_bloqueo_temporal;
        $maxIntentos = $config->max_prereservas_vencidas;

        $ahora = now();
        $umbralTiempo = $ahora->copy()->subHours($umbralHoras);

        $conteoExpiradas = PreReserva::where('ci', $ci)
            ->where('created_at', '>=', $umbralTiempo)
            ->where(function (Builder $query) use ($ahora) {
                $query->whereHas('estado', function (Builder $q) {
                    $q->where('codigo', EstadoPreReserva::EXPIRADA);
                })
                ->orWhere(function (Builder $q) use ($ahora) {
                    $q->whereHas('estado', function (Builder $qq) {
                        $qq->pendienteOtp();
                    })
                    ->where('expires_at', '<', $ahora); 
                });
            })
            ->count();

        if ($conteoExpiradas >= $maxIntentos) {
            throw new UsuarioBloqueoTemporalException(
                "Has superado el límite de pre-reservas no confirmadas. Tu cuenta ha sido bloqueada temporalmente por {$umbralHoras} horas."
            );
        }
    }

    //Validacion de ficha

private function validarFichaActiva(string $ci): void
{
    
    $estadosBloqueantes = [
        'Pendiente',
        'Revision',
    ];

    $tieneFichaActiva = Ficha::whereHas('persona', function ($query) use ($ci) {
            $query->where('ci', $ci);
        })
        ->whereHas('estado', function ($query) use ($estadosBloqueantes) {
            $query->whereIn('nombre', $estadosBloqueantes);
        })
        ->exists();

    if ($tieneFichaActiva) {
        throw new PreReservaExistenteException(
            'Usted ya tiene una ficha activa. Debe concluir ese trámite antes de generar una nueva reserva.'
        );
    }
}


    /*
    |--------------------------------------------------------------------------
    | Helpers de Negocio y Trazabilidad
    |--------------------------------------------------------------------------
    */

    private function obtenerEstadoPendiente(): EstadoPreReserva
    {
        return EstadoPreReserva::pendienteOtp()->firstOrFail();
    }

    private function calcularExpiraciones(Configuracion $config): array
    {
        $ttlPreReserva = $config->ttl_prereserva;
        $ttlOtp        = $config->ttl_otp;
        $ahora         = now();

        return [
            'preReservaExpiresAt' => $ahora->copy()->addMinutes($ttlPreReserva),
            'otpExpiresAt'        => $ahora->copy()->addMinutes($ttlOtp),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers de Persistencia
    |--------------------------------------------------------------------------
    */

    private function prepararDatosPersistencia(
        array $datos,
        EstadoPreReserva $estado,
        OtpGenerado $otp, 
        array $expiraciones
    ): array {
        return [
            'servicio_id'             => $datos['servicio_id'],
            'fecha'                   => $datos['fecha'],
            'created_from'            => PreReserva::ORIGEN_WEB, 
            
            // Evolucionado al catálogo de base de datos
            'tipo_documento_id'       => $datos['tipo_documento_id'],
            'tipo_persona_id'         => $datos['tipo_persona_id'], 
            
            'ci'                      => $datos['ci'],
            'ci_ext'                  => $datos['ci_ext'] ?? null,
            'nombre'                  => $datos['nombre'],
            'apellido_paterno'        => $datos['apellido_paterno'],
            'apellido_materno'        => $datos['apellido_materno'] ?? null,
            'email'                   => $datos['email'],
            
            // Datos de Apostilla
            'codigo_apostilla'        => $datos['codigo_apostilla'] ?? null,
            'fecha_emision_apostilla' => $datos['fecha_emision_apostilla'] ?? null,

            // Huella y Estado
            'device_fingerprint'      => $datos['device_fingerprint'] ?? null,
            'estado_id'               => $estado->id,
            
            // Seguridad OTP
            'otp_hash'                => $otp->hash, 
            'otp_expires_at'          => $expiraciones['otpExpiresAt'],
            'otp_attempts'            => 0,
            
            // Auditoría y Vida de la Pre-Reserva
            'ip_address'              => $datos['ip_address']?? null, 
            'user_agent'              => $datos['user_agent']?? null,
            'expires_at'              => $expiraciones['preReservaExpiresAt'],
        ];
    }

    private function crearPreReserva(array $datos): PreReserva
    {
        return PreReserva::create($datos);
    }
}