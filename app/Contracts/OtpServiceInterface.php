<?php

namespace App\Contracts;

use App\DTOs\OtpGenerado;

/**
 * Interfaz para el Servicio de One-Time Password (OTP).
 * Define el contrato para la generación y validación de códigos de seguridad.
 */
interface OtpServiceInterface
{
    /**
     * Genera un nuevo código OTP y su hash correspondiente.
     *
     * @return OtpGenerado Objeto inmutable con el código plano y el hash ✅.
     */
    public function generar(): OtpGenerado;

    /**
     * Valida un código plano proporcionado contra un hash guardado.
     *
     * @param string $codigoPlano El código introducido por el usuario.
     * @param string $hashGuardado El hash recuperado de la base de datos.
     * @return bool True si el código es válido, false en caso contrario.
     */
    public function validar(string $codigoPlano, string $hashGuardado): bool;
}