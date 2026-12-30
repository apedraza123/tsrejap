<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OtpAuditoria;
use App\Models\PreReserva;

class OtpAuditoriaService
{
    /**
     * Registra un evento de auditoría relacionado con la validación OTP.
     *
     * Este método no captura excepciones deliberadamente.
     * Si la auditoría no puede persistirse, la transacción que invoca
     * este servicio debe fallar para garantizar la integridad y
     * trazabilidad del proceso.
     *
     * El parámetro $resultado debe utilizar las constantes definidas
     * en el modelo OtpAuditoria (ej.: OtpAuditoria::VALIDO).
     */
    public function registrar(
        PreReserva $preReserva,
        string $resultado,
        string $motivo,
        ?string $ip,
        ?string $userAgent
    ): void {
        OtpAuditoria::create([
            'pre_reserva_id'     => $preReserva->id,
            'resultado'          => $resultado,
            'motivo'             => $motivo,
            'numero_intento'     => $preReserva->otp_attempts,
            'ip_address'         => $ip,
            'device_fingerprint' => $preReserva->device_fingerprint,
            'user_agent'         => $userAgent,
        ]);
    }
}