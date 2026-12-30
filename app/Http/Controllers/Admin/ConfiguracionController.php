<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use Illuminate\Http\Request;

class ConfiguracionController extends Controller
{
    public function index()
    {
        // Usamos firstOrFail para evitar errores si la tabla está vacía
        $config = Configuracion::firstOrFail();

        return view('admin.configuracion_global.index', compact('config'));
    }

    public function update(Request $request)
    {
        // Validaciones estrictas de reglas de negocio
        $request->validate([

            // Disponibilidad
            'capacidad_global'      => 'required|integer|min:1|max:1000',

            // Ventana para sacar fichas
            'hora_apertura_reserva' => 'required|date_format:H:i',
            'hora_cierre_reserva'   => 'required|date_format:H:i|after:hora_apertura_reserva',

            // Horario de atención
            'hora_inicio_global'    => 'required|date_format:H:i',
            'hora_corte_global'     => 'required|date_format:H:i|after:hora_inicio_global',

            'minutos_por_ficha'     => 'required|integer|min:1|max:60',

            // Reserva
            'modo_reserva'          => 'required|integer|in:0,1',
            'dias_habiles_visibles' => 'required_if:modo_reserva,0|integer|min:1|max:5',

            // Seguridad
            'ttl_prereserva'           => 'required|integer|min:1|max:60',
            'max_prereservas_vencidas' => 'required|integer|min:1|max:10',
            'horas_bloqueo_temporal'   => 'required|integer|min:1|max:168',
        ]);

        // En modo horizonte corto este valor no se utiliza,
        // pero se mantiene un valor consistente en la base de datos.
        if ((int) $request->modo_reserva === 1) {
            $request->merge([
                'dias_habiles_visibles' => 1,
            ]);
        }

        // Recuperamos el registro de forma segura
        $config = Configuracion::firstOrFail();

        $config->update([

            // Disponibilidad
            'capacidad_global'       => $request->capacidad_global,

            // Ventana para sacar fichas
            'hora_apertura_reserva'  => $request->hora_apertura_reserva,
            'hora_cierre_reserva'    => $request->hora_cierre_reserva,

            // Horario de atención
            'hora_inicio_global'     => $request->hora_inicio_global,
            'minutos_por_ficha'      => $request->minutos_por_ficha,
            'hora_corte_global'      => $request->hora_corte_global,

            'modo_reserva'           => $request->modo_reserva,
            'dias_habiles_visibles'  => $request->dias_habiles_visibles,

            // Seguridad
            'ttl_prereserva'           => $request->ttl_prereserva,
            'max_prereservas_vencidas' => $request->max_prereservas_vencidas,
            'horas_bloqueo_temporal'   => $request->horas_bloqueo_temporal,
        ]);

        return back()->with(
            'success',
            'Configuración actualizada correctamente.'
        );
    }
}