<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\OtpServiceInterface;
use App\DTOs\OtpGenerado;
use Illuminate\Support\Facades\Hash;

class OtpService implements OtpServiceInterface
{
    public function generar(): OtpGenerado
    {
        $codigo = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        return new OtpGenerado(
            codigoPlano: $codigo,
            hash: Hash::make($codigo)
        );
    }

    public function validar(
        string $codigoPlano,
        string $hashGuardado
    ): bool {
        return Hash::check($codigoPlano, $hashGuardado);
    }
}