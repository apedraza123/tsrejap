<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Data Transfer Object inmutable para transportar el OTP generado.
 */
final class OtpGenerado
{
    public function __construct(
        public readonly string $codigoPlano,
        public readonly string $hash,
    ) {}
}