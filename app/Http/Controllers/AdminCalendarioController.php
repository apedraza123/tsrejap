<?php

namespace App\Http\Controllers;

use App\Models\EventoCalendario;
use App\Models\Feriado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminCalendarioController extends Controller
{
    /**
     * Bloquea o desbloquea una fecha.
     * - Evita duplicar si el último estado ya coincide (no-op).
     * - Modo "set": limpia historial de esa fecha antes de insertar (opcional).
     *
     * Body esperado:
     *  - fecha: string Y-m-d (obligatorio)
     *  - accion: 'bloqueo' | 'desbloqueo' (obligatorio)
     *  - motivo: string (opcional)
     *  - set: bool (opcional, default false)
     */

    // En App\Http\Controllers\AdminCalendarioController
  public function view()
    {
        // 1. Usamos la lógica blindada: traemos todo ordenado por ID ascendente
        $eventos = EventoCalendario::whereIn('tipo', ['bloqueo', 'desbloqueo'])
            ->orderBy('id', 'asc')
            ->get(['fecha', 'tipo', 'motivo']);

        $estados = [];
        // 2. Colapsamos el historial: la última acción registrada sobrescribe a las anteriores
        foreach ($eventos as $ev) {
            $f = \Carbon\Carbon::parse($ev->fecha)->toDateString();
            $estados[$f] = [
                'tipo' => $ev->tipo,
                'motivo' => $ev->motivo
            ];
        }

        $fechasBloqueadas = [];
        $fechasDesbloqueadas = [];
        
        // 3. Separamos según el estado final de cada fecha
        foreach ($estados as $f => $data) {
            if ($data['tipo'] === 'bloqueo') {
                // Guardamos como diccionario para incluir el motivo
                $fechasBloqueadas[$f] = $data['motivo'] ?: 'Día deshabilitado por administración';
            } else {
                $fechasDesbloqueadas[] = $f;
            }
        }

        // 4. MUY IMPORTANTE: Forzamos a que sea un objeto para que tu JavaScript 
        // pueda usar fechasBloqueadas.hasOwnProperty(fecha) sin fallar.
        $fechasBloqueadas = (object) $fechasBloqueadas;

        // Feriados: devolver 'MM-DD' para recurrentes y 'YYYY-MM-DD' para fijos
        $feriados = Feriado::all()->map(function ($f) {
            if ($f->recurrente) {
                return \Carbon\Carbon::parse($f->fecha)->format('m-d');
            }
            return \Carbon\Carbon::parse($f->fecha)->toDateString();
        })->values()->all();

        // 0=Domingo, 6=Sábado (bloqueados por defecto)
        $diasBloqueadosSemana = [0, 6];

        return view('admin.calendario.calendario', compact(
            'fechasBloqueadas',
            'fechasDesbloqueadas',
            'feriados',
            'diasBloqueadosSemana'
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

        $fecha  = Carbon::parse($data['fecha'])->toDateString();
        $accion = $data['accion'];
        $motivo = $data['motivo'] ?? null;
        $set    = (bool)($data['set'] ?? false);

        // Último evento para esa fecha
        $ultimo = EventoCalendario::whereDate('fecha', $fecha)
            ->whereIn('tipo', ['bloqueo','desbloqueo'])
            ->latest('created_at') // si no confías en created_at, usa latest('id')
            ->first();

        // (A) Modo "set": limpia todo lo de esa fecha y deja solo el estado deseado
        if ($set) {
            DB::transaction(function () use ($fecha, $accion, $motivo, $request) {
                EventoCalendario::whereDate('fecha', $fecha)->delete();

                EventoCalendario::create([
                    'fecha'      => $fecha,
                    'tipo'       => $accion,
                    'motivo'     => $motivo,
                    'usuario_id' => optional($request->user())->id,
                ]);
            });

            return response()->json([
                'status' => 'ok',
                'mode'   => 'set',
                'fecha'  => $fecha,
                'nuevo'  => $accion,
            ]);
        }

        // (B) Modo "append": solo inserta si cambia el estado final (evita duplicado)
        if ($ultimo && $ultimo->tipo === $accion) {
            // No hay cambio real → no insertamos nada
            return response()->json([
                'status' => 'no_change',
                'fecha'  => $fecha,
                'actual' => $ultimo->tipo,
            ]);
        }

        // Cambia el estado → insertamos un nuevo evento (último evento gana)
        $created = EventoCalendario::create([
            'fecha'      => $fecha,
            'tipo'       => $accion,
            'motivo'     => $motivo,
            'usuario_id' => optional($request->user())->id,
        ]);

        return response()->json([
            'status' => 'ok',
            'mode'   => 'append',
            'fecha'  => $fecha,
            'nuevo'  => $accion,
            'event_id' => $created->id,
        ]);
    }

    /**
     * Versión batch para varias fechas.
     * Body:
     *  - fechas: array de strings Y-m-d (obligatorio)
     *  - accion: 'bloqueo' | 'desbloqueo' (obligatorio)
     *  - motivo: string (opcional)
     *  - set: bool (opcional)
     */
    public function overrideBatch(Request $request)
    {
        $data = $request->validate([
            'fechas' => ['required', 'array', 'min:1'],
            'fechas.*' => ['required', 'date_format:Y-m-d'],
            'accion' => ['required', 'in:bloqueo,desbloqueo'],
            'motivo' => ['nullable', 'string', 'max:255'],
            'set'    => ['nullable', 'boolean'],
        ]);

        $accion = $data['accion'];
        $motivo = $data['motivo'] ?? null;
        $set    = (bool)($data['set'] ?? false);
        $uid    = optional($request->user())->id;

        $resultados = [];

        DB::transaction(function () use (&$resultados, $data, $accion, $motivo, $set, $uid) {
            foreach ($data['fechas'] as $f) {
                $fecha = Carbon::parse($f)->toDateString();

                if ($set) {
                    EventoCalendario::whereDate('fecha', $fecha)->delete();
                    EventoCalendario::create([
                        'fecha'      => $fecha,
                        'tipo'       => $accion,
                        'motivo'     => $motivo,
                        'usuario_id' => $uid,
                    ]);
                    $resultados[] = ['fecha' => $fecha, 'mode' => 'set', 'nuevo' => $accion];
                    continue;
                }

                $ultimo = EventoCalendario::whereDate('fecha', $fecha)
                    ->whereIn('tipo', ['bloqueo','desbloqueo'])
                    ->latest('created_at')
                    ->first();

                if ($ultimo && $ultimo->tipo === $accion) {
                    $resultados[] = ['fecha' => $fecha, 'mode' => 'append', 'status' => 'no_change', 'actual' => $ultimo->tipo];
                    continue;
                }

                EventoCalendario::create([
                    'fecha'      => $fecha,
                    'tipo'       => $accion,
                    'motivo'     => $motivo,
                    'usuario_id' => $uid,
                ]);

                $resultados[] = ['fecha' => $fecha, 'mode' => 'append', 'nuevo' => $accion, 'status' => 'ok'];
            }
        });

        return response()->json(['results' => $resultados]);
    }
}
