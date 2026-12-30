<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PreReservaCreada;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;

class EnviarOtpPorCorreo
{
    /**
     * Envía el código OTP usando exclusivamente el mailer configurado en .env / config/mail.php.
     */
    public function handle(PreReservaCreada $event): void
    {
        $ttlOtp = (int) config('reservas.otp.ttl_minutes', 5);

        Mail::to($event->preReserva->email)
            ->send(
                new OtpMail(
                    preReserva: $event->preReserva,
                    codigoPlano: $event->codigoPlano,
                    ttlOtp: $ttlOtp,
                )
            );
    }
}
