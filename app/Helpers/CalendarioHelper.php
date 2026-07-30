<?php
namespace App\Helpers;

use App\Models\Feriado;
use App\Models\EventoCalendario;
use Carbon\Carbon;

class CalendarioHelper
{
    /**
     * Retorna el estado de un día:
     * - 'bloqueado' (por evento manual)
     * - 'desbloqueado' (por evento manual)
     * - 'feriado'
     * - 'fin_de_semana'
     * - 'libre'
     */
    public static function estadoDia($fecha)
    {
        
        // 1. Manual (bloqueo/desbloqueo)
        $manual = EventoCalendario::estadoManual($fecha); // Implementa este método en tu modelo EventoCalendario
        if ($manual === 'bloqueo') return 'bloqueado';
        if ($manual === 'desbloqueo') return 'desbloqueado';

        // 2. Feriado
        if (Feriado::esFeriado($fecha)) return 'feriado';

        // 3. Fin de semana
        $carbon = Carbon::parse($fecha);
        if (in_array($carbon->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY])) {
            return 'fin_de_semana';
        }

        // 4. Libre
        return 'libre';
    }
}
