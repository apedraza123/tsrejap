<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Capacidad;
use App\Models\Configuracion;
use App\Models\Sucursal;
use App\Services\DayPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ConfiguracionController extends Controller
{
    public function index()
    {
        $config = Configuracion::firstOrFail();
        $user   = Auth::user();

        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        return view('admin.configuracion_global.index', compact('config', 'sucursal'));
    }

    public function update(Request $request)
    {
        $request->validate([
            // Datos de Sucursal
            'sucursal_nombre'       => ['required', 'string', 'max:150'],
            'sucursal_departamento' => ['required', 'string', 'max:80'],
            'sucursal_direccion'    => ['nullable', 'string', 'max:255'],
            'ratio_preferencial'    => ['required', 'integer', 'min:1', 'max:10'],

            // Disponibilidad
            'capacidad_global'      => ['required', 'integer', 'min:1', 'max:2000'],

            // Ventana para sacar fichas
            'hora_apertura_reserva' => ['required', 'date_format:H:i'],
            'hora_cierre_reserva'   => ['required', 'date_format:H:i', 'after:hora_apertura_reserva'],

            // Horario de atención
            'hora_inicio_global'    => ['required', 'date_format:H:i'],
            'hora_corte_global'     => ['required', 'date_format:H:i', 'after:hora_inicio_global'],
            'minutos_por_ficha'     => ['required', 'integer', 'min:1', 'max:60'],

            // Horizonte de Reserva
            'modo_reserva'          => ['required', 'integer', 'in:0,1'],
            'dias_habiles_visibles' => ['required_if:modo_reserva,0', 'integer', 'min:1', 'max:30'],

            // Seguridad Pre-reserva
            'ttl_prereserva'           => ['required', 'integer', 'min:1', 'max:60'],
            'max_prereservas_vencidas' => ['required', 'integer', 'min:1', 'max:10'],
            'horas_bloqueo_temporal'   => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        if ((int) $request->modo_reserva === 1) {
            $request->merge(['dias_habiles_visibles' => 1]);
        }

        $user = Auth::user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        DB::transaction(function () use ($request, $sucursal): void {
            $config = Configuracion::firstOrFail();

            $config->update([
                'capacidad_global'         => (int) $request->capacidad_global,
                'hora_apertura_reserva'    => $request->hora_apertura_reserva,
                'hora_cierre_reserva'      => $request->hora_cierre_reserva,
                'hora_inicio_global'       => $request->hora_inicio_global,
                'minutos_por_ficha'        => (int) $request->minutos_por_ficha,
                'hora_corte_global'        => $request->hora_corte_global,
                'modo_reserva'             => (int) $request->modo_reserva,
                'dias_habiles_visibles'    => (int) $request->dias_habiles_visibles,
                'ttl_prereserva'           => (int) $request->ttl_prereserva,
                'max_prereservas_vencidas' => (int) $request->max_prereservas_vencidas,
                'horas_bloqueo_temporal'   => (int) $request->horas_bloqueo_temporal,
            ]);

            $sucursal->update([
                'nombre'                => trim((string) $request->sucursal_nombre),
                'departamento'          => trim((string) $request->sucursal_departamento),
                'direccion'             => $request->filled('sucursal_direccion') ? trim((string) $request->sucursal_direccion) : $sucursal->direccion,
                'hora_apertura_reserva' => $request->hora_apertura_reserva . ':00',
                'hora_cierre_reserva'   => $request->hora_cierre_reserva . ':00',
                'dias_habiles_visibles' => (int) $request->dias_habiles_visibles,
                'ratio_preferencial'    => (int) $request->ratio_preferencial,
            ]);

            // Sincronizar capacidad base semanal global de la sucursal (días activos)
            Capacidad::query()
                ->where('sucursal_id', $sucursal->id)
                ->whereNull('procedimiento_id')
                ->whereNull('fecha_especifica')
                ->where('activo', true)
                ->update([
                    'hora_inicio' => $request->hora_inicio_global . ':00',
                    'hora_fin'    => $request->hora_corte_global . ':00',
                    'cupo_maximo' => (int) $request->capacidad_global,
                ]);
        });

        DayPolicy::flushCache($sucursal->id);

        return back()->with('success', 'Configuración global y parámetros de sucursal actualizados correctamente.');
    }
}
