<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bloqueo;
use App\Models\Capacidad;
use App\Models\EventoCalendario;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Services\DayPolicy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminCalendarioController extends Controller
{
    public function view()
    {
        $user = Auth::user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $bloqueos = Bloqueo::with(['procedimiento', 'sucursal'])
            ->activos()
            ->where(function ($q) use ($sucursal) {
                $q->whereNull('sucursal_id')
                  ->orWhere('sucursal_id', $sucursal->id);
            })
            ->orderBy('id', 'asc')
            ->get();

        $estados = [];
        $feriados = [];

        foreach ($bloqueos as $b) {
            if ($b->tipo === Bloqueo::TIPO_FERIADO) {
                if ($b->recurrente_anual && $b->dia_mes) {
                    $feriados[] = $b->dia_mes;
                } elseif ($b->fecha_inicio) {
                    $feriados[] = Carbon::parse($b->fecha_inicio)->toDateString();
                }
                continue;
            }

            if ($b->procedimiento_id !== null || ! $b->fecha_inicio) {
                continue;
            }

            $inicio = Carbon::parse($b->fecha_inicio)->startOfDay();
            $fin    = $b->fecha_fin ? Carbon::parse($b->fecha_fin)->startOfDay() : $inicio->copy();

            $cursor = $inicio->copy();
            $guard  = 0;
            while ($cursor->lte($fin) && $guard < 366) {
                $estados[$cursor->toDateString()] = [
                    'tipo'   => $b->tipo === Bloqueo::TIPO_BLOQUEO ? 'bloqueo' : 'desbloqueo',
                    'motivo' => $b->motivo,
                ];
                $cursor->addDay();
                $guard++;
            }
        }

        $fechasBloqueadas    = [];
        $fechasDesbloqueadas = [];

        foreach ($estados as $f => $data) {
            if ($data['tipo'] === 'bloqueo') {
                $fechasBloqueadas[$f] = $data['motivo'] ?: 'Día deshabilitado por administración';
            } else {
                $fechasDesbloqueadas[] = $f;
            }
        }

        $fechasBloqueadas = (object) $fechasBloqueadas;
        $feriados         = array_values(array_unique($feriados));

        $diasBloqueadosSemana = Capacidad::query()
            ->where('sucursal_id', $sucursal->id)
            ->whereNull('procedimiento_id')
            ->whereNull('fecha_especifica')
            ->where('activo', false)
            ->pluck('dia_semana')
            ->map(fn ($d) => (int) $d)
            ->all();

        if (empty($diasBloqueadosSemana)) {
            $diasBloqueadosSemana = [0, 6];
        }

        $servicios = Servicio::activos()->orderBy('nombre')->get(['id', 'nombre']);

        $diasCerradosGlobal = $this->obtenerDiasCerradosSemana($sucursal->id, null);
        $diasCerradosPorServicio = [];
        foreach ($servicios as $srv) {
            $diasCerradosPorServicio[(string) $srv->id] = $this->obtenerDiasCerradosSemana($sucursal->id, (int) $srv->id);
        }

        $feriadosDetalle = $bloqueos
            ->where('tipo', Bloqueo::TIPO_FERIADO)
            ->map(function (Bloqueo $b): array {
                return [
                    'sucursal_id'      => $b->sucursal_id,
                    'procedimiento_id' => $b->procedimiento_id,
                    'recurrente_anual' => (bool) $b->recurrente_anual,
                    'dia_mes'          => $b->dia_mes,
                    'fecha_inicio'     => $b->fecha_inicio?->toDateString(),
                    'fecha_fin'        => $b->fecha_fin?->toDateString(),
                ];
            })
            ->values()
            ->all();

        $listaBloqueos = Bloqueo::with(['procedimiento', 'sucursal'])
            ->activos()
            ->where(function ($q) use ($sucursal) {
                $q->whereNull('sucursal_id')
                  ->orWhere('sucursal_id', $sucursal->id);
            })
            ->orderByDesc('id')
            ->paginate(12);

        return view('admin.calendario.calendario', compact(
            'sucursal',
            'fechasBloqueadas',
            'fechasDesbloqueadas',
            'feriados',
            'diasBloqueadosSemana',
            'diasCerradosGlobal',
            'diasCerradosPorServicio',
            'feriadosDetalle',
            'servicios',
            'listaBloqueos'
        ));
    }

    public function override(Request $request)
    {
        $data = $request->validate([
            'fecha'  => ['required', 'date_format:Y-m-d'],
            'accion' => ['required', 'in:bloqueo,desbloqueo'],
            'motivo' => ['nullable', 'string', 'max:255'],
            'set'    => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $fecha     = Carbon::parse($data['fecha'])->toDateString();
        $accion    = $data['accion'];
        $motivo    = $data['motivo'] ?? ($accion === 'bloqueo' ? 'Día deshabilitado por administración' : 'Habilitación administrativa');
        $tipoNuevo = $accion === 'bloqueo' ? Bloqueo::TIPO_BLOQUEO : Bloqueo::TIPO_HABILITACION;

        DB::transaction(function () use ($sucursal, $fecha, $accion, $tipoNuevo, $motivo, $user): void {
            Bloqueo::query()
                ->where('sucursal_id', $sucursal->id)
                ->whereNull('procedimiento_id')
                ->whereIn('tipo', [Bloqueo::TIPO_BLOQUEO, Bloqueo::TIPO_HABILITACION])
                ->whereDate('fecha_inicio', $fecha)
                ->whereDate('fecha_fin', $fecha)
                ->delete();

            Bloqueo::create([
                'sucursal_id'      => $sucursal->id,
                'procedimiento_id' => null,
                'tipo'             => $tipoNuevo,
                'fecha_inicio'     => $fecha,
                'fecha_fin'        => $fecha,
                'recurrente_anual' => false,
                'motivo'           => $motivo,
                'usuario_id'       => $user?->id,
                'activo'           => true,
            ]);

            EventoCalendario::create([
                'fecha'      => $fecha,
                'tipo'       => $accion,
                'motivo'     => $motivo,
                'usuario_id' => $user?->id,
            ]);
        });

        DayPolicy::flushCache($sucursal->id, $fecha);

        return response()->json([
            'status' => 'ok',
            'fecha'  => $fecha,
            'nuevo'  => $accion,
        ]);
    }

    public function overrideBatch(Request $request)
    {
        $data = $request->validate([
            'fechas'   => ['required', 'array', 'min:1'],
            'fechas.*' => ['required', 'date_format:Y-m-d'],
            'accion'   => ['required', 'in:bloqueo,desbloqueo'],
            'motivo'   => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $accion    = $data['accion'];
        $tipoNuevo = $accion === 'bloqueo' ? Bloqueo::TIPO_BLOQUEO : Bloqueo::TIPO_HABILITACION;
        $motivo    = $data['motivo'] ?? ($accion === 'bloqueo' ? 'Día deshabilitado por administración' : 'Habilitación administrativa');
        $resultados = [];

        DB::transaction(function () use (&$resultados, $data, $sucursal, $accion, $tipoNuevo, $motivo, $user): void {
            foreach ($data['fechas'] as $f) {
                $fecha = Carbon::parse($f)->toDateString();

                Bloqueo::query()
                    ->where('sucursal_id', $sucursal->id)
                    ->whereNull('procedimiento_id')
                    ->whereIn('tipo', [Bloqueo::TIPO_BLOQUEO, Bloqueo::TIPO_HABILITACION])
                    ->whereDate('fecha_inicio', $fecha)
                    ->whereDate('fecha_fin', $fecha)
                    ->delete();

                Bloqueo::create([
                    'sucursal_id'      => $sucursal->id,
                    'procedimiento_id' => null,
                    'tipo'             => $tipoNuevo,
                    'fecha_inicio'     => $fecha,
                    'fecha_fin'        => $fecha,
                    'recurrente_anual' => false,
                    'motivo'           => $motivo,
                    'usuario_id'       => $user?->id,
                    'activo'           => true,
                ]);

                $resultados[] = ['fecha' => $fecha, 'nuevo' => $accion, 'status' => 'ok'];
            }
        });

        DayPolicy::flushCache($sucursal->id);

        return response()->json(['results' => $resultados]);
    }

    public function storeBloqueo(Request $request)
    {
        $validated = $request->validate([
            'tipo'               => ['required', 'in:FERIADO,BLOQUEO,HABILITACION'],
            'alcance_nacional'   => ['nullable', 'boolean'],
            'procedimiento_id'   => ['nullable', 'exists:servicios,id'],
            'fecha_inicio'       => ['required', 'date_format:Y-m-d'],
            'fecha_fin'          => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'recurrente_anual'   => ['nullable', 'boolean'],
            'incluir_no_habiles' => ['nullable', 'boolean'],
            'motivo'             => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $tipo             = (string) $validated['tipo'];
        $esNacional       = $request->boolean('alcance_nacional');
        $recurrente       = $request->boolean('recurrente_anual');
        $incluirNoHabiles = $request->boolean('incluir_no_habiles');
        $procedimientoId  = ! empty($validated['procedimiento_id']) ? (int) $validated['procedimiento_id'] : null;
        $sucursalTargetId = $esNacional ? null : $sucursal->id;
        $motivo           = trim((string) $validated['motivo']);

        $fechaInicioStr = (string) $validated['fecha_inicio'];
        $fechaFinStr    = $recurrente
            ? $fechaInicioStr
            : ((string) ($validated['fecha_fin'] ?: $fechaInicioStr));

        $inicio  = Carbon::parse($fechaInicioStr)->startOfDay();
        $fin     = Carbon::parse($fechaFinStr)->startOfDay();
        $esRango = ! $recurrente && $inicio->lt($fin);

        if ($esRango && $inicio->diffInDays($fin) > 366) {
            return back()
                ->withInput()
                ->withErrors(['fecha_fin' => 'El rango máximo permitido por operación es de 366 días.']);
        }

        // Regla 1: Un solo día (o feriado anual / tipo FERIADO) se guarda directamente sin omitir nada.
        if (! $esRango || $tipo === Bloqueo::TIPO_FERIADO) {
            Bloqueo::create([
                'sucursal_id'      => $sucursalTargetId,
                'procedimiento_id' => $procedimientoId,
                'tipo'             => $tipo,
                'fecha_inicio'     => $fechaInicioStr,
                'fecha_fin'        => $fechaFinStr,
                'recurrente_anual' => $recurrente,
                'motivo'           => $motivo,
                'usuario_id'       => $user?->id,
                'activo'           => true,
            ]);

            DayPolicy::flushCache($sucursalTargetId);

            return redirect()
                ->route('admin.calendario.view')
                ->with('success', 'Registro de calendario / bloqueo guardado correctamente.');
        }

        // Evaluar días no hábiles (feriados activos + horario semanal capacidades.activo = false)
        $diasCerrados = $this->obtenerDiasCerradosSemana($sucursal->id, $procedimientoId);
        $feriadosActivos = $this->obtenerFeriadosActivosParaRango(
            $sucursalTargetId,
            $procedimientoId,
            $fechaInicioStr,
            $fechaFinStr
        );

        // Regla 3 (con incluir_no_habiles = 1): HABILITACION de todo el rango sin omitir días.
        if ($tipo === Bloqueo::TIPO_HABILITACION && $incluirNoHabiles) {
            $totalDias        = 0;
            $cantFeriados     = 0;
            $cantCerrados     = 0;
            $cursor           = $inicio->copy();

            while ($cursor->lte($fin)) {
                $totalDias++;
                if ($this->fechaEsFeriado($cursor, $feriadosActivos)) {
                    $cantFeriados++;
                } elseif (in_array($cursor->dayOfWeek, $diasCerrados, true)) {
                    $cantCerrados++;
                }
                $cursor->addDay();
            }

            Bloqueo::create([
                'sucursal_id'      => $sucursalTargetId,
                'procedimiento_id' => $procedimientoId,
                'tipo'             => Bloqueo::TIPO_HABILITACION,
                'fecha_inicio'     => $fechaInicioStr,
                'fecha_fin'        => $fechaFinStr,
                'recurrente_anual' => false,
                'motivo'           => $motivo,
                'usuario_id'       => $user?->id,
                'activo'           => true,
            ]);

            DayPolicy::flushCache($sucursalTargetId);

            $detalleOmitidos = $this->formatearDetalleNoHabiles($cantFeriados, $cantCerrados);
            $mensaje = $detalleOmitidos !== ''
                ? "Se habilitaron {$totalDias} día(s) del rango seleccionado (incluyendo {$detalleOmitidos})."
                : "Se habilitaron {$totalDias} día(s) del rango seleccionado.";

            return redirect()
                ->route('admin.calendario.view')
                ->with('success', $mensaje);
        }

        // Regla 2 (BLOQUEO en rango) y Regla 3 (HABILITACION en rango con incluir_no_habiles = 0/ausente):
        // omitir automáticamente feriados activos y días cerrados semanalmente, guardando solo sub-rangos hábiles.
        $diasHabiles      = [];
        $omitidosFeriados = 0;
        $omitidosCerrados = 0;
        $cursor           = $inicio->copy();

        while ($cursor->lte($fin)) {
            if ($this->fechaEsFeriado($cursor, $feriadosActivos)) {
                $omitidosFeriados++;
            } elseif (in_array($cursor->dayOfWeek, $diasCerrados, true)) {
                $omitidosCerrados++;
            } else {
                $diasHabiles[] = $cursor->toDateString();
            }
            $cursor->addDay();
        }

        $subRangos = $this->agruparFechasContiguas($diasHabiles);

        if (! empty($subRangos)) {
            DB::transaction(function () use ($subRangos, $sucursalTargetId, $procedimientoId, $tipo, $motivo, $user): void {
                foreach ($subRangos as [$rInicio, $rFin]) {
                    Bloqueo::create([
                        'sucursal_id'      => $sucursalTargetId,
                        'procedimiento_id' => $procedimientoId,
                        'tipo'             => $tipo,
                        'fecha_inicio'     => $rInicio,
                        'fecha_fin'        => $rFin,
                        'recurrente_anual' => false,
                        'motivo'           => $motivo,
                        'usuario_id'       => $user?->id,
                        'activo'           => true,
                    ]);
                }
            });

            DayPolicy::flushCache($sucursalTargetId);
        }

        $aplicados       = count($diasHabiles);
        $detalleOmitidos = $this->formatearDetalleNoHabiles($omitidosFeriados, $omitidosCerrados);

        if ($tipo === Bloqueo::TIPO_BLOQUEO) {
            if ($aplicados === 0) {
                $mensaje = $detalleOmitidos !== ''
                    ? "No se bloquearon días hábiles: el rango contiene únicamente {$detalleOmitidos}, que se conservaron sin cambios."
                    : 'No se bloquearon días hábiles en el rango seleccionado.';

                return redirect()
                    ->route('admin.calendario.view')
                    ->with('warning', $mensaje);
            }

            $mensaje = $detalleOmitidos !== ''
                ? "Se bloquearon {$aplicados} día(s) hábil(es). Se conservaron sin cambios {$detalleOmitidos}."
                : "Se bloquearon {$aplicados} día(s) hábil(es) del rango seleccionado.";

            return redirect()
                ->route('admin.calendario.view')
                ->with('success', $mensaje);
        }

        // HABILITACION con incluir_no_habiles = 0 o ausente
        if ($aplicados === 0) {
            $mensaje = $detalleOmitidos !== ''
                ? "No se habilitaron días: el rango contiene únicamente {$detalleOmitidos}, que se omitieron sin cambios."
                : 'No se habilitaron días en el rango seleccionado.';

            return redirect()
                ->route('admin.calendario.view')
                ->with('warning', $mensaje);
        }

        $mensaje = $detalleOmitidos !== ''
            ? "Se habilitaron {$aplicados} día(s) hábil(es). Se omitieron sin cambios {$detalleOmitidos}."
            : "Se habilitaron {$aplicados} día(s) hábil(es) del rango seleccionado.";

        return redirect()
            ->route('admin.calendario.view')
            ->with('success', $mensaje);
    }

    /**
     * Obtiene los días de semana (0=Domingo .. 6=Sábado) con capacidades.activo = false
     * respetando la cascada procedimiento específico > configuración global de la sucursal.
     *
     * @return array<int, int>
     */
    private function obtenerDiasCerradosSemana(int $sucursalId, ?int $procedimientoId = null): array
    {
        $filas = Capacidad::query()
            ->where('sucursal_id', $sucursalId)
            ->whereNull('fecha_especifica')
            ->whereNotNull('dia_semana')
            ->where(function ($q) use ($procedimientoId) {
                if ($procedimientoId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procedimientoId);
                }
            })
            ->get(['procedimiento_id', 'dia_semana', 'activo']);

        $porDia = [];
        foreach ($filas as $cap) {
            $dow = (int) $cap->dia_semana;
            if (! isset($porDia[$dow]) || $cap->procedimiento_id !== null) {
                $porDia[$dow] = (bool) $cap->activo;
            }
        }

        $cerrados = [];
        foreach ($porDia as $dow => $activo) {
            if (! $activo) {
                $cerrados[] = $dow;
            }
        }

        sort($cerrados);

        return $cerrados;
    }

    /**
     * Carga en una sola consulta los feriados activos aplicables al alcance y rango indicado.
     *
     * @return \Illuminate\Support\Collection<int, Bloqueo>
     */
    private function obtenerFeriadosActivosParaRango(
        ?int $sucursalTargetId,
        ?int $procedimientoId,
        string $fechaInicioStr,
        string $fechaFinStr
    ) {
        return Bloqueo::query()
            ->activos()
            ->where('tipo', Bloqueo::TIPO_FERIADO)
            ->where(function ($q) use ($sucursalTargetId) {
                if ($sucursalTargetId === null) {
                    $q->whereNull('sucursal_id');
                } else {
                    $q->whereNull('sucursal_id')
                      ->orWhere('sucursal_id', $sucursalTargetId);
                }
            })
            ->where(function ($q) use ($procedimientoId) {
                if ($procedimientoId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procedimientoId);
                }
            })
            ->where(function ($q) use ($fechaInicioStr, $fechaFinStr) {
                $q->where('recurrente_anual', true)
                  ->orWhere(function ($fijo) use ($fechaInicioStr, $fechaFinStr) {
                      $fijo->where('recurrente_anual', false)
                           ->where('fecha_inicio', '<=', $fechaFinStr)
                           ->where('fecha_fin', '>=', $fechaInicioStr);
                  });
            })
            ->get(['fecha_inicio', 'fecha_fin', 'recurrente_anual', 'dia_mes']);
    }

    private function fechaEsFeriado(Carbon $fecha, $feriadosActivos): bool
    {
        $fechaStr = $fecha->toDateString();
        $diaMes   = $fecha->format('m-d');

        foreach ($feriadosActivos as $f) {
            if ($f->recurrente_anual) {
                $dm = $f->dia_mes ?: ($f->fecha_inicio ? Carbon::parse($f->fecha_inicio)->format('m-d') : null);
                if ($dm === $diaMes) {
                    return true;
                }
                continue;
            }

            if (! $f->fecha_inicio) {
                continue;
            }

            $fi = Carbon::parse($f->fecha_inicio)->toDateString();
            $ff = $f->fecha_fin ? Carbon::parse($f->fecha_fin)->toDateString() : $fi;

            if ($fechaStr >= $fi && $fechaStr <= $ff) {
                return true;
            }
        }

        return false;
    }

    /**
     * Agrupa una lista ordenada de fechas Y-m-d en sub-rangos contiguos [inicio, fin].
     *
     * @param  array<int, string>  $fechas
     * @return array<int, array{0: string, 1: string}>
     */
    private function agruparFechasContiguas(array $fechas): array
    {
        if (empty($fechas)) {
            return [];
        }

        $rangos = [];
        $inicio = $fechas[0];
        $prev   = Carbon::parse($fechas[0])->startOfDay();

        for ($i = 1, $len = count($fechas); $i < $len; $i++) {
            $curr = Carbon::parse($fechas[$i])->startOfDay();
            if ($prev->copy()->addDay()->equalTo($curr)) {
                $prev = $curr;
                continue;
            }

            $rangos[] = [$inicio, $prev->toDateString()];
            $inicio   = $curr->toDateString();
            $prev     = $curr;
        }

        $rangos[] = [$inicio, $prev->toDateString()];

        return $rangos;
    }

    private function formatearDetalleNoHabiles(int $feriados, int $cerrados): string
    {
        $partes = [];

        if ($feriados > 0) {
            $partes[] = $feriados === 1 ? '1 feriado' : "{$feriados} feriados";
        }

        if ($cerrados > 0) {
            $partes[] = $cerrados === 1 ? '1 día cerrado semanal' : "{$cerrados} días cerrados semanales";
        }

        return implode(' y ', $partes);
    }

    public function destroyBloqueo(Bloqueo $bloqueo)
    {
        $sucursalId = $bloqueo->sucursal_id;
        $bloqueo->delete();

        DayPolicy::flushCache($sucursalId);

        return redirect()
            ->route('admin.calendario.view')
            ->with('success', 'Registro eliminado del calendario.');
    }
}
