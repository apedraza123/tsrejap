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
            'capacidad_global'       => 'required|integer|min:1',
            'hora_inicio_global'     => 'required',
            'hora_corte_global'      => 'required|after:hora_inicio_global',
            'modo_reserva'           => 'required|integer|in:0,1',
            'dias_habiles_visibles'  => 'required_if:modo_reserva,0|integer|min:1|max:5',
        ]);

        // En modo horizonte corto este valor no se utiliza,
        // pero se mantiene un valor consistente en la base de datos.
        if ($request->modo_reserva == 1) {
            $request->merge([
                'dias_habiles_visibles' => 1,
            ]);
        }

        // Recuperamos el registro de forma segura
        $config = Configuracion::firstOrFail();
        
        $config->update([
            'capacidad_global'      => $request->capacidad_global,
            'hora_inicio_global'    => $request->hora_inicio_global,
            'hora_corte_global'     => $request->hora_corte_global,
            'modo_reserva'          => $request->modo_reserva,
            'dias_habiles_visibles' => $request->dias_habiles_visibles,
        ]);

        return back()->with('success', 'Configuración actualizada correctamente.');
    }
}