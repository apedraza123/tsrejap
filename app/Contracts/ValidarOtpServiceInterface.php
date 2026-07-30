<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValidarOtpServiceInterface
{
    /**
     * Valida el código OTP y convierte la pre-reserva
     * en una reserva definitiva.
     *
     * Reglas de negocio:
     * - La pre-reserva debe existir.
     * - Debe estar en estado PENDIENTE_OTP.
     * - El OTP no debe estar expirado.
     * - La pre-reserva no debe estar bloqueada.
     * - El código ingresado debe coincidir con el hash almacenado.
     * - Si el OTP es válido, se genera la reserva definitiva.
     *
     * @param string $uuid UUID público de la pre-reserva.
     * @param string $codigoOtp Código OTP ingresado por el ciudadano.
     *
     * @return array Resultado de la creación de la reserva.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function validar(string $uuid, string $codigoOtp): array;
}