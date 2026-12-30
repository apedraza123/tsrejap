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
            'tipo'             => ['required', 'in:FERIADO,BLOQUEO,HABILITACION'],
            'alcance_nacional' => ['nullable', 'boolean'],
            'procedimiento_id' => ['nullable', 'exists:servicios,id'],
            'fecha_inicio'     => ['required', 'date_format:Y-m-d'],
            'fecha_fin'        => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'recurrente_anual' => ['nullable', 'boolean'],
            'motivo'           => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $esNacional = $request->boolean('alcance_nacional');
        $recurrente = $request->boolean('recurrente_anual');

        Bloqueo::create([
            'sucursal_id'      => $esNacional ? null : $sucursal->id,
            'procedimiento_id' => $validated['procedimiento_id'] ?: null,
            'tipo'             => $validated['tipo'],
            'fecha_inicio'     => $validated['fecha_inicio'],
            'fecha_fin'        => $recurrente ? $validated['fecha_inicio'] : ($validated['fecha_fin'] ?: $validated['fecha_inicio']),
            'recurrente_anual' => $recurrente,
            'motivo'           => trim($validated['motivo']),
            'usuario_id'       => $user?->id,
            'activo'           => true,
        ]);

        DayPolicy::flushCache($esNacional ? null : $sucursal->id);

        return redirect()
            ->route('admin.calendario.view')
            ->with('success', 'Registro de calendario / bloqueo guardado correctamente.');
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
