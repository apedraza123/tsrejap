<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileRule implements ValidationRule
{
    /**
     * Valida el token de Cloudflare Turnstile en modo estricto (fail-closed).
     * Cualquier ausencia de token, clave secreta faltante, timeout o error HTTP rechaza la solicitud.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('Debe completar el desafío de seguridad.');
            return;
        }

        $secret = config('services.turnstile.secret');
        if (! is_string($secret) || trim($secret) === '') {
            Log::critical('Cloudflare Turnstile secret no configurado (services.turnstile.secret). Bloqueando solicitud en modo fail-closed.');
            $fail('No fue posible validar el desafío de seguridad en este momento.');
            return;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->asForm()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => trim($secret),
                    'response' => trim($value),
                    'remoteip' => request()->ip(),
                ]);

            if (! $response->successful()) {
                Log::error('Fallo HTTP al verificar Cloudflare Turnstile.', [
                    'status' => $response->status(),
                ]);

                $fail('No fue posible validar el desafío de seguridad en este momento.');
                return;
            }

            if ($response->json('success') !== true) {
                Log::warning('Solicitud rechazada por Cloudflare Turnstile.', [
                    'ip'          => request()->ip(),
                    'error_codes' => $response->json('error-codes'),
                ]);

                $fail('El desafío de seguridad expiró o no es válido. Recargue la página e intente nuevamente.');
                return;
            }
        } catch (\Throwable $e) {
            Log::error('Excepción o timeout comunicando con Cloudflare Turnstile.', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            $fail('No pudimos verificar la seguridad de la solicitud en este momento. Inténtelo nuevamente.');
        }
    }
}
