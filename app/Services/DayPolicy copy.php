<?php

namespace App\Services;

use App\Models\WorkdayRule;
use App\Models\Ficha;
use App\Models\PreReserva; 
use Carbon\Carbon;
use App\Models\EventoCalendario;
use App\Models\Configuracion;

class DayPolicy
{
    /**
     * Calcula la disponibilidad operativa detallada para una fecha.
     * REFACTORIZADO V2 (10/10 Senior Blindado): Incorpora PreReservas Activas
     * y asegura consistencia temporal y de retorno absoluta.
     *
     * @param string $date Fecha en formato Y-m-d
     * @return array Estructura de veredicto operativa detallada y consistente
     */
    public function forDate(string $date): array // AJUSTE: Tipado de retorno estricto ✅
    {
        // 1. Cargamos configuración global (Fail Fast: si no existe, el sistema se detiene)
        // NOTA: Cache::rememberForever('config') es ideal aquí para Docker.
        $config = Configuracion::firstOrFail();
        
        // AJUSTE 1: Capturar el tiempo una sola vez para atomicidad y consistencia ✅.
        $ahora = Carbon::now();

        $carbonDateInput = Carbon::parse($date);
        $fechaString = $carbonDateInput->toDateString();
        $hoyString = $ahora->toDateString();
        $horaActualString = $ahora->format('H:i:s');

        // =========================================================
        // PRIORIDAD 0: BLOQUEOS MANUALES DEL CALENDARIO ADMINISTRATIVO
        // =========================================================
        $ultimoEventoCalendario = EventoCalendario::where('fecha', $fechaString)
            ->whereIn('tipo', ['bloqueo', 'desbloqueo'])
            ->orderBy('id', 'desc')
            ->first();

        if ($ultimoEventoCalendario && $ultimoEventoCalendario->tipo === 'bloqueo') {
            // AJUSTE 2: Garantizar consistencia total del array de retorno ✅.
            // Retorna la estructura completa para evitar errores en consumidores.
            return [
                // El Veredicto (Composite Boolean)
                'abierto'              => false,

                // Metadatos Operativos (Ajustados a 0 por bloqueo) ✅
                'cupos_ocupados'       => 0,
                'cupos_disponibles'    => 0,
                'fichas_confirmadas'   => 0,
                'pre_reservas_activas' => 0,

                // Reglas Aplicadas (Fallback a Globales para consistencia) ✅
                'capacidad_total_dinamica' => 0,
                'hora_inicio'          => $config->hora_inicio_global,
                'corte_hora'           => $config->hora_corte_global,

                // El Por qué ✅
                'motivo'               => $ultimoEventoCalendario->motivo ?: 'Día deshabilitado por administración judicial.'
            ];
        }

        // =========================================================
        // PRIORIDAD 1: CARGA DE REGLAS (WorkdayRule) CON FALLBACK GLOBAL
        // =========================================================
        $rule = WorkdayRule::where('fecha', $fechaString)->first();

        // LÓGICA V2 (FALLBACKS PUROS A LA BASE DE DATOS):
        // Si hay regla, la usamos. Si el campo de la regla es nulo, usamos estricamente el Global.
        $ruleAbiertoStatus = $rule ? $rule->abierto : true;
        $horaInicio        = ($rule && $rule->hora_inicio) ? $rule->hora_inicio : $config->hora_inicio_global;
        $corteHora         = ($rule && $rule->corte_hora)  ? $rule->corte_hora  : $config->hora_corte_global;
        $capacidadTotal    = ($rule && $rule->capacidad)   ? $rule->capacidad   : $config->capacidad_global;
        $motivoAdmin       = $rule ? $rule->motivo : null;

        // AJUSTE 3: Nombre de variable Clean Code y semántico ($estadoAbierto) ✅.
        $estadoAbierto = $ruleAbiertoStatus;
        $motivoFinal = null;

        // Inicializamos contadores operativos por defecto
        $fichasConfirmadas = 0;
        $preReservasActivas = 0;
        $cuposOcupados = 0;

        // =========================================================
        // PRIORIDAD 2: VERIFICACIÓN DE CAPACIDAD MÁXIMA DINÁMICA
        // =========================================================
        if ($estadoAbierto) {
            
            // A. Contamos fichas confirmadas (cupos ocupados 100%)
            $fichasConfirmadas = Ficha::whereDate('fecha_reserva', $fechaString)->count();
            
            // B. Contamos pre-reservas activas (bloqueando cupo temporalmente)
            // AJUSTE: USANDO LOS SCOPES DEFINIDOS EN EL MODELO PRE-RESERVA (10/10) ✅
            $preReservasActivas = PreReserva::fecha($fechaString) // Scope fecha tipado
                ->activas() // Scope activas (Carbon explícito)
                ->pendientesOtp() // Scope pendientesOtp (whereHas estado)
                ->count();

            // C. Calculamos ocupación total operativa
            $cuposOcupados = $fichasConfirmadas + $preReservasActivas;

            // Si ya igualamos o superamos la capacidad dinámica calculada
            if ($cuposOcupados >= $capacidadTotal) {
                $estadoAbierto = false;
                $motivoFinal = $motivoAdmin ?: "Se ha alcanzado la capacidad máxima operativa judicial para este día.";
            }
        }

        // =========================================================
        // PRIORIDAD 3: VERIFICACIÓN DE VENTANA DE TIEMPO (Solo HOY)
        // =========================================================
        // Si sigue abierto tras capacidad y bloqueo admin, chequeamos hora.
        if ($estadoAbierto && $fechaString === $hoyString) {
            
            // Validamos si están intentando reservar ANTES de abrir
            if ($horaActualString < $horaInicio) {
                $estadoAbierto = false;
                $motivoFinal = "El sistema de reservas del Consejo abrirá a las " . Carbon::parse($horaInicio)->format('H:i') . ".";
            }
            // Validamos si están intentando reservar DESPUÉS de cerrar
            elseif ($horaActualString > $corteHora) {
                $estadoAbierto = false;
                $motivoFinal = "El horario de atención operativa para hoy ha finalizado (Corte: " . Carbon::parse($corteHora)->format('H:i') . ").";
            }
        }

        // RETORNAMOS EL VEREDICTO FINAL OPERATIVO DETALLADO (SRP / Observabilidad ✅)
        return [
            // El Veredicto (Composite Boolean)
            'abierto'              => $estadoAbierto,

            // Metadatos Operativos (Cruciales para Dashboards y Debug) ✅
            'cupos_ocupados'       => $cuposOcupados,
            'cupos_disponibles'    => max(0, $capacidadTotal - $cuposOcupados), // Evitar negativos operativos
            'fichas_confirmadas'   => $fichasConfirmadas,
            'pre_reservas_activas' => $preReservasActivas,

            // Reglas Aplicadas ✅
            'capacidad_total_dinamica' => $capacidadTotal,
            'hora_inicio'          => $horaInicio,
            'corte_hora'           => $corteHora,

            // El Por qué ✅
            'motivo'               => $motivoFinal
        ];
    }
}