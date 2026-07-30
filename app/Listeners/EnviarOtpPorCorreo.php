<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PreReservaCreada;
use App\Mail\OtpMail;
use App\Models\Configuracion;
use App\Services\MailConfigurationService;
use Illuminate\Support\Facades\Mail;

class EnviarOtpPorCorreo
{
    public function __construct(
        private readonly MailConfigurationService $mailConfigurationService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(PreReservaCreada $event): void
    {
        // 1. Configurar infraestructura (MailConfiguration)
        $this->mailConfigurationService->aplicarConfiguracion();

        // 2. Obtener reglas de negocio (Configuracion)
        $configuracion = Configuracion::firstOrFail();

        // 3. Despachar el correo
        Mail::to($event->preReserva->email)
            ->send(
                new OtpMail(
                    preReserva: $event->preReserva,
                    codigoPlano: $event->codigoPlano,
                    ttlOtp: $configuracion->ttl_otp,
                )
            );
    }
}