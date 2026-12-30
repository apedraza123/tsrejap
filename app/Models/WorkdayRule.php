<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkdayRule extends Model
{
    protected $fillable = [
        'fecha',
        'abierto',
        'hora_apertura_reserva',
        'hora_inicio',
        'corte_hora',
        'hora_cierre_reserva',
        'capacidad',
        'motivo',
    ];

    protected $casts = [
        'fecha'   => 'date',
        'abierto' => 'boolean',
    ];
}