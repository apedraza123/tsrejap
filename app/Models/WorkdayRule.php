<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkdayRule extends Model
{
    protected $fillable = [
        'fecha',
        'abierto',
        'hora_inicio',
        'corte_hora',
        'capacidad',
        'motivo',
    ];

    protected $casts = [
        'fecha'   => 'date',
        'abierto' => 'boolean',
    ];
}