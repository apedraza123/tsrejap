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
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            $fail('Debe completar el desafío de seguridad.');
            return;
        }

        try {
            // Petición con Timeout defensivo de 5 segundos
            $response = Http::timeout(5)
                ->asForm()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => config('services.turnstile.secret'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            // 1. Validar que la API de Cloudflare respondió correctamente (HTTP 200)
            if (!$response->successful()) {
                Log::error('Fallo en la comunicación con la API de Cloudflare Turnstile.', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                
                $fail('No fue posible validar el desafío de seguridad en este momento.');
                return;
            }

            // 2. Validar que el desafío fue superado exitosamente
            if (!$response->json('success')) {
                Log::warning('Intento bloqueado por Turnstile.', [
                    'ip'          => request()->ip(),
                    'error_codes' => $response->json('error-codes')
                ]);
                
                $fail('El desafío de seguridad falló. Por favor, recarga la página e intenta nuevamente.');
            }
            
        } catch (\Throwable $e) {
            Log::error('Error de excepción con Cloudflare Turnstile: ' . $e->getMessage());
            
            $fail('No pudimos verificar la seguridad de la petición en este momento. Inténtelo de nuevo.');
        }
    }
}