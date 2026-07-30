<?php

// app/Models/Feriado.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Feriado extends Model
{
    protected $fillable = ['fecha', 'nombre', 'recurrente', 'region'];

    /**
     * Devuelve true si la fecha dada es feriado (considerando recurrentes).
     */
    public static function esFeriado($fecha)
    {
        $carbon = Carbon::parse($fecha);
        $diaMes = $carbon->format('m-d');
        $anio  = $carbon->year;

        // Buscar feriados recurrentes que coincidan en mes y día
        $feriadoRecurrente = self::where('recurrente', true)
            ->whereRaw("DATE_FORMAT(fecha, '%m-%d') = ?", [$diaMes])
            ->first();

        // Buscar feriados no recurrentes (únicos de ese año)
        $feriadoUnico = self::where('recurrente', false)
            ->whereDate('fecha', $fecha)
            ->first();

        return $feriadoRecurrente ?: $feriadoUnico;
    }
}
