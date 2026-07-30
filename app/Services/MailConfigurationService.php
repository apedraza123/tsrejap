<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MailConfiguration;
use Illuminate\Support\Facades\Config;
use RuntimeException; // Importamos la excepción estándar

class MailConfigurationService
{
    /**
     * Aplica la configuración SMTP desde la entidad especializada
     * y purga la caché del Mailer para forzar la nueva conexión.
     */
    public function aplicarConfiguracion(): void
    {
        $mailConfig = MailConfiguration::current(); 

        // Validación Defensiva
        if (!$mailConfig) {
            throw new RuntimeException('No se encontró una configuración SMTP activa en el sistema (MailConfiguration). Verifique el panel de administración.');
        }

        Config::set('mail.mailers.smtp.host', $mailConfig->host);
        Config::set('mail.mailers.smtp.port', $mailConfig->port);
        Config::set('mail.mailers.smtp.encryption', $mailConfig->encryption ?? 'tls');
        Config::set('mail.mailers.smtp.username', $mailConfig->username);
        Config::set('mail.mailers.smtp.password', $mailConfig->password);
        
        Config::set('mail.from.address', $mailConfig->from_address);
        Config::set('mail.from.name', $mailConfig->from_name);

        // Purgar la instancia en caché
        app('mail.manager')->purge('smtp');
    }
}