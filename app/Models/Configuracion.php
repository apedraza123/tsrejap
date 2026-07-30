<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    use HasFactory;

    protected $table = 'configuraciones';

    /**
     * Campos asignables masivamente.
     */
    protected $fillable = [
        // Disponibilidad
        'capacidad_global',
        'hora_inicio_global',
        'hora_corte_global',
        'modo_reserva',
        'dias_habiles_visibles',

        // Tiempos
        'ttl_prereserva',
        'ttl_otp',

        // Seguridad
        'max_intentos_otp',
        'max_prereservas_vencidas',
        'horas_bloqueo_temporal',
    ];

    /**
     * Conversión automática de tipos.
     */
    protected $casts = [
        'capacidad_global'         => 'integer',
        'modo_reserva'             => 'integer',
        'dias_habiles_visibles'    => 'integer',

        'ttl_prereserva'           => 'integer',
        'ttl_otp'                  => 'integer',

        'max_intentos_otp'         => 'integer',
        'max_prereservas_vencidas' => 'integer',
        'horas_bloqueo_temporal'   => 'integer',
    ];
}