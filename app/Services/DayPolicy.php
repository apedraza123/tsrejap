<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use App\Models\Ficha;
use App\Models\Horario;
use App\Models\Feriado;
use App\Models\PreReserva;
use App\Models\WorkdayRule;
use App\Models\Configuracion;
use App\Models\EventoCalendario;
use Illuminate\Support\Facades\Cache;

class DayPolicy
{
    private const MOTIVO_SIN_HORARIO     = 'No existe configuración de horario para este día.';
    private const MOTIVO_NO_HABILITADO   = 'Las reservas no están habilitadas para los ';
    private const MOTIVO_BLOQUEADO_ADMIN = 'Día bloqueado por administración.';
    private const MOTIVO_FERIADO         = 'La fecha corresponde a un feriado nacional.';
    private const MOTIVO_CERRADO_ADMIN   = 'Fecha cerrada por configuración administrativa.';
    private const MOTIVO_SIN_CUPOS       = 'No existen cupos disponibles.';
    private const MOTIVO_AUN_NO_ABIERTO  = 'Las reservas todavía no fueron habilitadas.';
    private const MOTIVO_YA_FINALIZO     = 'El horario para reservar ya finalizó.';

    private Configuracion $config;
    private Carbon $fecha;
    private Carbon $ahora;
    
    private bool $abierto = true;
    private ?string $motivo = null;
    private bool $desbloqueoManual = false;

    private string $horaInicio;
    private string $horaCorte;
    private int $capacidadTotal;

    private int $fichasConfirmadas = 0;
    private int $preReservasActivas = 0;
    private int $cuposOcupados = 0;

    public function forDate(string $date): array
    {
        $this->inicializar($date);

        $this->aplicarHorarioSemanal();
        $this->aplicarEventoCalendario();
        $this->aplicarFeriado();

        if (!$this->estaAbierto()) {
            return $this->respuesta();
        }

        $this->aplicarWorkdayRule();

        if (!$this->estaAbierto()) {
            return $this->respuesta();
        }

        $this->calcularCapacidad();

        if (!$this->estaAbierto()) {
            return $this->respuesta();
        }

        $this->validarHorarioActual();

        return $this->respuesta();
    }

    private function inicializar(string $date): void
    {
        $this->abrir(); 
        $this->desbloqueoManual = false;
        
        $this->ahora = now();
        $this->fecha = Carbon::parse($date);
        
        // IMPORTANTE: Debe invalidarse desde ConfiguracionController mediante Cache::forget('configuracion_global');
        $this->config = Cache::rememberForever('configuracion_global', function () {
            return Configuracion::firstOrFail();
        });

        $this->horaInicio = $this->config->hora_inicio_global;
        $this->horaCorte = $this->config->hora_corte_global;
        $this->capacidadTotal = $this->config->capacidad_global;

        $this->fichasConfirmadas = 0;
        $this->preReservasActivas = 0;
        $this->cuposOcupados = 0;
    }

    private function cerrar(string $motivo): void
    {
        if (!$this->abierto) {
            return;
        }

        $this->abierto = false;
        $this->motivo = $motivo;
    }

    private function abrir(): void
    {
        $this->abierto = true;
        $this->motivo = null;
    }

    private function estaAbierto(): bool
    {
        return $this->abierto;
    }

    private function aplicarHorarioSemanal(): void
    {
        $diaSemana = ucfirst($this->fecha->locale('es')->isoFormat('dddd'));
        
        $horarios = Cache::rememberForever('horarios_semanales', function () {
            return Horario::all()->keyBy('dia_semana');
        });

        $horario = $horarios->get($diaSemana);

        if (!$horario) {
            $this->cerrar(self::MOTIVO_SIN_HORARIO);
            return;
        }

        if (!$horario->horario_disponible) {
            $this->cerrar(self::MOTIVO_NO_HABILITADO . $diaSemana . '.');
        }
    }

    private function aplicarEventoCalendario(): void
    {
        $evento = EventoCalendario::whereIn('tipo', ['bloqueo', 'desbloqueo'])
            ->whereDate('fecha', $this->fecha)
            ->latest('id')
            ->first();

        if (!$evento) {
            return;
        }

        if ($evento->tipo === 'bloqueo') {
            $this->cerrar($evento->motivo ?: self::MOTIVO_BLOQUEADO_ADMIN);
        } elseif ($evento->tipo === 'desbloqueo') {
            $this->abrir();
            $this->desbloqueoManual = true;
        }
    }

    private function aplicarFeriado(): void
    {
        if ($this->desbloqueoManual) {
            return;
        }

        if (Feriado::esFeriado($this->fecha->toDateString())) {
            $this->cerrar(self::MOTIVO_FERIADO);
        }
    }

    private function aplicarWorkdayRule(): void
    {
        $fechaStr = $this->fecha->toDateString();
        
        $rule = Cache::remember("workday_{$fechaStr}", now()->addMinute(), function () {
            return WorkdayRule::whereDate('fecha', $this->fecha)->first();
        });

        if (!$rule) {
            return;
        }

        if (!$rule->abierto) {
            $this->cerrar($rule->motivo ?: self::MOTIVO_CERRADO_ADMIN);
            return; 
        }

        if (!is_null($rule->capacidad)) {
            $this->capacidadTotal = (int) $rule->capacidad;
        }

        if (!is_null($rule->hora_inicio)) {
            $this->horaInicio = $rule->hora_inicio;
        }

        if (!is_null($rule->hora_corte)) {
            $this->horaCorte = $rule->hora_corte;
        }
    }

    private function calcularCapacidad(): void
    {
        $this->contarFichas();
        $this->contarPreReservas();

        $this->cuposOcupados = $this->fichasConfirmadas + $this->preReservasActivas;

        if ($this->cuposOcupados >= $this->capacidadTotal) {
            $this->cerrar(self::MOTIVO_SIN_CUPOS);
        }
    }

    private function contarFichas(): void
    {
        $this->fichasConfirmadas = Ficha::whereDate('fecha_reserva', $this->fecha)->count();
    }

    private function contarPreReservas(): void
    {
        $this->preReservasActivas = PreReserva::fecha($this->fecha)
            ->activas()
            ->pendientesOtp()
            ->count();
    }

    private function validarHorarioActual(): void
    {
        if (!$this->fecha->isSameDay($this->ahora)) {
            return;
        }

        $horaActual = $this->ahora->format('H:i:s');

        if ($horaActual < $this->horaInicio) {
            $this->cerrar(self::MOTIVO_AUN_NO_ABIERTO);
            return;
        }

        if ($horaActual > $this->horaCorte) {
            $this->cerrar(self::MOTIVO_YA_FINALIZO);
        }
    }

    private function respuesta(): array
    {
        $cuposCalculados = $this->abierto ? max(0, $this->capacidadTotal - $this->cuposOcupados) : 0;

        return [
            'abierto'                  => $this->abierto,
            'motivo'                   => $this->motivo,
            'cupos'                    => $cuposCalculados,
            'capacidad'                => $this->capacidadTotal,
            'hora'                     => $this->horaInicio,
            'corte_hora'               => $this->horaCorte,
            'cupos_ocupados'           => $this->cuposOcupados,
            'cupos_disponibles'        => $cuposCalculados,
            'fichas_confirmadas'       => $this->fichasConfirmadas,
            'pre_reservas_activas'     => $this->preReservasActivas,
            'capacidad_total_dinamica' => $this->capacidadTotal,
            'hora_inicio'              => $this->horaInicio,
        ];
    }
}