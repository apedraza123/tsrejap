<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Alias de dominio parametrizable sobre la tabla `servicios`
 * manteniendo compatibilidad total con controladores y FKs existentes.
 */
class Procedimiento extends Servicio
{
    protected $table = 'servicios';
}
