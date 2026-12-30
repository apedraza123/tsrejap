<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OtpAuditoria;
use App\Models\PreReserva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReenviarOtpService
{
    public function __construct(
        protected PreReservaService $preReservaService,
        protected OtpAuditoriaService $otpAuditoriaService
    ) {}

    /**
     * Regenera y reenvía un código OTP bajo bloqueo pesimista (FOR UPDATE),
     * respetando la vigencia de la pre-reserva, bloqueos por seguridad y el cooldown configurado en .env.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function reenviar(string $uuid): void
    {
        $excepcionPrevia = null;

        DB::transaction(function () use ($uuid, &$excepcionPrevia): void {
            $preReserva = PreReserva::with('estado')
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            $ip        = request()->ip();
            $userAgent = request()->userAgent();

            if (! $preReserva->estado->esPendienteOtp()) {
                $excepcionPrevia = $this->validationError(
                    'La pre-reserva ya no permite el reenvío de códigos de seguridad.'
                );
                return;
            }

            if ($preReserva->estaExpirada()) {
                $preReserva->marcarComoExpirada();

                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::EXPIRADO,
                    'Intento de reenvío rechazado: la pre-reserva ha expirado.',
                    $ip,
                    $userAgent
                );

                DayPolicy::flushCache($preReserva->sucursal_id, $preReserva->fecha?->toDateString());

                $excepcionPrevia = $this->validationError(
                    'La pre-reserva ha expirado. Debe iniciar una nueva solicitud.'
                );
                return;
            }

            if ($preReserva->otpBloqueado()) {
                $this->otpAuditoriaService->registrar(
                    $preReserva,
                    OtpAuditoria::BLOQUEADO,
                    'Intento de reenvío rechazado: pre-reserva bloqueada temporalmente.',
                    $ip,
                    $userAgent
                );

                $excepcionPrevia = $this->validationError(
                    'La solicitud se encuentra bloqueada temporalmente por seguridad.'
                );
                return;
            }

            $cooldown = max(0, (int) config('reservas.otp.resend_cooldown', 60));

            if ($cooldown > 0 && $preReserva->last_otp_sent_at !== null) {
                $transcurridos = $preReserva->last_otp_sent_at->diffInSeconds(now(), false);
                if ($transcurridos >= 0 && $transcurridos < $cooldown) {
                    $restantes = $cooldown - $transcurridos;
                    $excepcionPrevia = $this->validationError(
                        "Debe esperar {$restantes} segundos antes de solicitar un nuevo código."
                    );
                    return;
                }
            }

            $this->preReservaService->regenerarOtp($preReserva);

            $this->otpAuditoriaService->registrar(
                $preReserva,
                OtpAuditoria::REENVIADO,
                'Código OTP regenerado y reenviado al ciudadano.',
                $ip,
                $userAgent
            );
        });

        if ($excepcionPrevia !== null) {
            throw $excepcionPrevia;
        }
    }

    private function validationError(string $mensaje): ValidationException
    {
        return ValidationException::withMessages([
            'codigo' => $mensaje,
            'otp'    => $mensaje,
        ]);
    }
}
