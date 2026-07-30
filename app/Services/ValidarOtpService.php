<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValidarOtpServiceInterface;
use App\Models\Configuracion;
use App\Models\EstadoPreReserva;
use App\Models\PreReserva;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Services\ReservaService;

class ValidarOtpService implements ValidarOtpServiceInterface
{
    public function __construct(
        protected ReservaService $reservaService
    ) {}

    /**
     * Valida el código OTP y, si es correcto,
     * convierte la PreReserva en una Reserva definitiva.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function validar(string $uuid, string $codigoOtp): array
    {
        $excepcionError = null;

        $resultado = DB::transaction(function () use ($uuid, $codigoOtp, &$excepcionError) {

            $preReserva = PreReserva::with([
                    'estado',
                    'servicio',
                    'tipoPersona'
                ])
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            $configuracion = Configuracion::firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Validación del Estado
            |--------------------------------------------------------------------------
            */

            if (!$preReserva->estado->esPendienteOtp()) {

                $mensaje = match ($preReserva->estado->codigo) {

                    EstadoPreReserva::OTP_VALIDADO =>
                        'Este código de seguridad ya fue validado anteriormente.',

                    EstadoPreReserva::CONVERTIDA =>
                        'La reserva ya fue confirmada.',

                    EstadoPreReserva::EXPIRADA =>
                        'La pre-reserva ha expirado.',

                    EstadoPreReserva::CANCELADA =>
                        'La pre-reserva fue cancelada.',

                    EstadoPreReserva::BLOQUEADA_POR_SEGURIDAD =>
                        'La pre-reserva se encuentra bloqueada por seguridad.',

                    default =>
                        'La pre-reserva no permite esta operación.',
                };

                throw ValidationException::withMessages([
                    'otp' => $mensaje
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validaciones temporales
            |--------------------------------------------------------------------------
            */

            if ($preReserva->otpBloqueado()) {

                throw ValidationException::withMessages([
                    'otp' => 'Has superado el número máximo de intentos permitidos. Intenta nuevamente más tarde.',
                ]);
            }

            if ($preReserva->otpExpirado()) {

                throw ValidationException::withMessages([
                    'otp' => 'El código OTP ha expirado. Debes solicitar uno nuevo.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validación del código OTP
            |--------------------------------------------------------------------------
            */

            if (!Hash::check($codigoOtp, $preReserva->otp_hash)) {

                $preReserva->increment('otp_attempts');

                $preReserva->refresh();

                if ($preReserva->otp_attempts >= $configuracion->max_intentos_otp) {

                    $preReserva->update([
                        'otp_locked_until' =>
                            now()->addHours(
                                $configuracion->horas_bloqueo_temporal
                            ),
                    ]);

                    $excepcionError = ValidationException::withMessages([
                        'otp' =>
                            'Has superado el número máximo de intentos permitidos. La solicitud ha sido bloqueada temporalmente.',
                    ]);

                    return $preReserva;
                }

                $restantes =
                    $configuracion->max_intentos_otp -
                    $preReserva->otp_attempts;

                $excepcionError = ValidationException::withMessages([
                    'otp' =>
                        "Código OTP incorrecto. Intentos restantes: {$restantes}.",
                ]);

                return $preReserva;
            }

            /*
            |--------------------------------------------------------------------------
            | OTP Correcto
            |--------------------------------------------------------------------------
            */

            $estadoOtpValidado = EstadoPreReserva::where(
                'codigo',
                EstadoPreReserva::OTP_VALIDADO
            )->firstOrFail();

            $preReserva->update([
                'estado_id'        => $estadoOtpValidado->id,
                'otp_attempts'     => 0,
                'otp_locked_until' => null,
            ]);

            $preReserva = $preReserva->fresh([
                'estado',
                'servicio',
                'tipoPersona'
            ]);
                        /*
            |--------------------------------------------------------------------------
            | Convertir la PreReserva en Reserva definitiva
            |--------------------------------------------------------------------------
            */

           $resultado = $this->reservaService->convertirPreReserva($preReserva);

            if ($resultado['status'] !== 'ok') {
                throw ValidationException::withMessages([
                    'otp' => $resultado['message']
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Cambiar estado a CONVERTIDA
            |--------------------------------------------------------------------------
            */

            $estadoConvertida = EstadoPreReserva::where(
                'codigo',
                EstadoPreReserva::CONVERTIDA
            )->firstOrFail();

            $preReserva->update([
                'estado_id' => $estadoConvertida->id,
            ]);

            return $resultado;
        });

        /*
        |--------------------------------------------------------------------------
        | Si hubo error criptográfico, lo lanzamos después del COMMIT
        |--------------------------------------------------------------------------
        */

        if ($excepcionError) {
            throw $excepcionError;
        }

        return $resultado;
    }
}