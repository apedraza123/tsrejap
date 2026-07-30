<?php

namespace App\Services;

use App\Models\EmailVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmailVerificationService
{
    /**
     * Número máximo de intentos permitidos.
     */
    private const MAX_INTENTOS = 3;

    /**
     * Tiempo de vida del OTP en minutos.
     */
    private const EXPIRACION_MINUTOS = 5;

    /**
     * Genera un nuevo código OTP.
     *
     * Si existen OTP pendientes para el mismo CI y correo,
     * se invalidan antes de crear el nuevo.
     */
    public function generar(
        string $ci,
        string $email,
        ?string $ip = null,
        ?string $userAgent = null
    ): string {

        // Generar código aleatorio de 6 dígitos
        $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use (
            $ci,
            $email,
            $codigo,
            $ip,
            $userAgent
        ) {

            // Invalidar OTP anteriores pendientes
            EmailVerification::where('ci', $ci)
                ->where('email', $email)
                ->where('status', EmailVerification::STATUS_PENDING)
                ->update([
                    'status' => EmailVerification::STATUS_INVALIDATED,
                ]);

            // Crear nuevo OTP
            EmailVerification::create([
                'ci'          => $ci,
                'email'       => $email,
                'otp_code'    => Hash::make($codigo),
                'status'      => EmailVerification::STATUS_PENDING,
                'expires_at'  => now()->addMinutes(self::EXPIRACION_MINUTOS),
                'attempts'    => 0,
                'ip_address'  => $ip,
                'user_agent'  => $userAgent,
            ]);
        });

        return $codigo;
    }

    /**
     * Valida el código OTP ingresado por el usuario.
     */
    public function validar(
        string $ci,
        string $email,
        string $codigoIngresado
    ): bool {

        $otp = EmailVerification::activo()
            ->where('ci', $ci)
            ->where('email', $email)
            ->latest('id')
            ->first();

        // No existe un OTP válido
        if (!$otp) {
            return false;
        }

        // Excedió el número máximo de intentos
        if ($otp->isLockedOut(self::MAX_INTENTOS)) {
            return false;
        }

        // Código incorrecto
        if (!Hash::check($codigoIngresado, $otp->otp_code)) {

            $otp->increment('attempts');

            return false;
        }

        // Código correcto
        $otp->update([
            'verified_at' => now(),
            'status'      => EmailVerification::STATUS_VERIFIED,
        ]);

        return true;
    }
}