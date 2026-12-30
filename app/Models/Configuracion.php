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
        'minutos_por_ficha',
        'hora_corte_global',
        'modo_reserva',
        'dias_habiles_visibles',

        // Tiempos
        'ttl_prereserva',

        // Seguridad
        'max_prereservas_vencidas',
        'horas_bloqueo_temporal',
        //reserva
        'hora_apertura_reserva',
        'hora_cierre_reserva',
    ];

    /**
     * Conversión automática de tipos.
     */
    protected $casts = [
        'capacidad_global'         => 'integer',
        'minutos_por_ficha'   => 'integer',
        'modo_reserva'             => 'integer',
        'dias_habiles_visibles'    => 'integer',

        'ttl_prereserva'           => 'integer',

        'max_prereservas_vencidas' => 'integer',
        'horas_bloqueo_temporal'   => 'integer',
        
    ];
}