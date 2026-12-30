<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValidarOtpServiceInterface;
use App\Models\Configuracion;
use App\Models\EstadoPreReserva;
use App\Models\OtpAuditoria;
use App\Models\PreReserva;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ValidarOtpService implements ValidarOtpServiceInterface
{
    public function __construct(
        protected ReservaService $reservaService,
        protected OtpAuditoriaService $otpAuditoriaService,
        protected DayPolicy $dayPolicy
    ) {}

    /**
     * Valida el código OTP bajo bloqueo pesimista (FOR UPDATE) y convierte atómicamente
     * la PreReserva en una Ficha definitiva.
     *
     * - Si falla la validación del OTP o expiró la pre-reserva, persiste el intento/bloqueo/auditoría
     *   y lanza ValidationException.
     * - Si el OTP es válido pero falla la conversión a Ficha, lanza la excepción DENTRO de la
     *   transacción para forzar un ROLLBACK real (nunca deja una PreReserva huérfana en OTP_VALIDADO).
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function validar(string $uuid, string $codigoOtp): array
    {
        $preMeta = PreReserva::query()
            ->select(['id', 'uuid', 'sucursal_id', 'servicio_id', 'fecha'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $excepcionPrevia = null;

        $resultado = DB::transaction(function () use ($uuid, $codigoOtp, $preMeta, &$excepcionPrevia): array {
            $excepcionPrevia = null;

            // Orden canónico de adquisición de locks (alineado con PreReservaService::crear y ReservaService::registrar):
            // 1) Bloquear la fila efectiva de `capacidades` (o `sucursales` como fallback) antes de `pre_reservas`.
            if ($preMeta->fecha !== null) {
                $this->dayPolicy->forDate(
                    date: $preMeta->fecha,
                    sucursalId: $preMeta->sucursal_id,
                    procedimientoId: $preMeta->servicio_id,
                    forUpdate: true,
                    ignorarPreReservaId: $preMeta->id,
                    validarVentanaReserva: false
                );
            }

            // 2) Bloquear la fila específica de `pre_reservas` por UUID.
            $preReserva = PreReserva::with([
                'estado',
                'servicio',
                'tipoPersona',
                'sucursal',
            ])
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            $maxIntentosOtp = (int) config('reservas.otp.max_attempts', 5);
            $ip             = request()->ip();
            $userAgent      = request()->userAgent();

            // 1. Validar que el estado permita verificación OTP
            if (! $preReserva->estado->esPendienteOtp()) {
                $mensaje = match ($preReserva->estado->codigo) {
                    EstadoPreReserva::OTP_VALIDADO            => 'Este código de seguridad ya fue validado anteriormente.',
                    EstadoPreReserva::CONVERTIDA              => 'La reserva ya fue confirmada.',
                    EstadoPreReserva::EXPIRADA                => 'La pre-reserva ha expirado. Debe iniciar una nueva solicitud.',
                    EstadoPreReserva::CANCELADA               => 'La pre-reserva fue cancelada.',
                    EstadoPreReserva::BLOQUEADA_POR_SEGURIDAD => 'La pre-reserva se encuentra bloqueada por seguridad.',
                    default                                   => 'La pre-reserva no permite esta operación.',
                };

                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::INVALIDO,
                    "Intento de validación rechazado: {$mensaje}",
                    $ip,
                    $userAgent
                );

                $excepcionPrevia = $this->validationError($mensaje);
                return [];
            }

            // 2. Validar expiración de la PreReserva completa (expires_at) antes de confirmar cupo
            if ($preReserva->estaExpirada()) {
                $preReserva->marcarComoExpirada();

                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::EXPIRADO,
                    'La pre-reserva ha expirado por límite de tiempo.',
                    $ip,
                    $userAgent
                );

                DayPolicy::flushCache($preReserva->sucursal_id, $preReserva->fecha?->toDateString());

                $excepcionPrevia = $this->validationError(
                    'La pre-reserva ha expirado. Debe iniciar una nueva solicitud.'
                );
                return [];
            }

            // 3. Validar bloqueo temporal por intentos fallidos
            if ($preReserva->otpBloqueado()) {
                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::BLOQUEADO,
                    'Intento de validación rechazado: la pre-reserva se encuentra bloqueada temporalmente.',
                    $ip,
                    $userAgent
                );

                $excepcionPrevia = $this->validationError(
                    'Has superado el número máximo de intentos permitidos. Intenta nuevamente más tarde.'
                );
                return [];
            }

            // 4. Validar expiración del código OTP (otp_expires_at)
            if ($preReserva->otpExpirado()) {
                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::EXPIRADO,
                    'El código OTP ha expirado.',
                    $ip,
                    $userAgent
                );

                $excepcionPrevia = $this->validationError(
                    'El código OTP ha expirado. Debes solicitar uno nuevo.'
                );
                return [];
            }

            // 5. Verificar hash criptográfico del OTP
            if (! Hash::check($codigoOtp, $preReserva->otp_hash)) {
                $preReserva->increment('otp_attempts');
                $preReserva->refresh();

                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::INVALIDO,
                    'Código OTP incorrecto.',
                    $ip,
                    $userAgent
                );

                if ($preReserva->otp_attempts >= $maxIntentosOtp) {
                    $configuracion = Configuracion::first();
                    $horasBloqueo  = (int) ($configuracion->horas_bloqueo_temporal ?? 24);

                    $estadoBloqueada = EstadoPreReserva::where(
                        'codigo',
                        EstadoPreReserva::BLOQUEADA_POR_SEGURIDAD
                    )->first();

                    $preReserva->update(array_filter([
                        'estado_id'        => $estadoBloqueada?->id,
                        'otp_locked_until' => now()->addHours($horasBloqueo),
                    ], fn ($v) => $v !== null));

                    $this->otpAuditoriaService->registrar(
                        $preReserva,
                        OtpAuditoria::BLOQUEADO,
                        'Pre-reserva bloqueada por exceder el número máximo de intentos permitidos.',
                        $ip,
                        $userAgent
                    );

                    DayPolicy::flushCache($preReserva->sucursal_id, $preReserva->fecha?->toDateString());

                    $excepcionPrevia = $this->validationError(
                        'Has superado el número máximo de intentos permitidos. La solicitud ha sido bloqueada por seguridad.'
                    );
                    return [];
                }

                $restantes = $maxIntentosOtp - $preReserva->otp_attempts;

                $excepcionPrevia = $this->validationError(
                    "Código OTP incorrecto. Intentos restantes: {$restantes}."
                );
                return [];
            }

            // 6. OTP válido: conversión atómica con ROLLBACK REAL ante cualquier fallo
            $estadoOtpValidado = EstadoPreReserva::where('codigo', EstadoPreReserva::OTP_VALIDADO)->firstOrFail();

            $preReserva->update([
                'estado_id'        => $estadoOtpValidado->id,
                'otp_attempts'     => 0,
                'otp_locked_until' => null,
            ]);

            $preReserva = $preReserva->fresh(['estado', 'servicio', 'tipoPersona', 'sucursal']);

            $resultadoConversion = $this->reservaService->convertirPreReserva($preReserva);

            if (($resultadoConversion['status'] ?? 'error') !== 'ok') {
                // Lanzar dentro de DB::transaction() fuerza PDO::rollBack() (o ROLLBACK TO SAVEPOINT),
                // revirtiendo OTP_VALIDADO y cualquier mutación parcial.
                throw $this->validationError(
                    $resultadoConversion['message'] ?? 'No fue posible confirmar la reserva.'
                );
            }

            $estadoConvertida = EstadoPreReserva::where('codigo', EstadoPreReserva::CONVERTIDA)->firstOrFail();

            $preReserva->update([
                'estado_id' => $estadoConvertida->id,
            ]);

            $this->otpAuditoriaService->registrar(
                $preReserva,
                OtpAuditoria::VALIDO,
                'Código OTP validado y pre-reserva convertida a ficha correctamente.',
                $ip,
                $userAgent
            );

            DayPolicy::flushCache($preReserva->sucursal_id, $preReserva->fecha?->toDateString());

            return $resultadoConversion;
        }, 3);

        if ($excepcionPrevia !== null) {
            throw $excepcionPrevia;
        }

        return $resultado;
    }

    private function validationError(string $mensaje): ValidationException
    {
        return ValidationException::withMessages([
            'codigo' => $mensaje,
            'otp'    => $mensaje,
        ]);
    }
}
