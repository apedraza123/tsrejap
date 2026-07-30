<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TipoPersona;
use Illuminate\Http\Request;

class TipoPersonaController extends Controller
{
    public function index()
    {
        $tipos = TipoPersona::orderBy('prioridad', 'asc')->get();
        return view('admin.configuracion.prioridades', compact('tipos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'      => 'required|string|max:50',
            'sigla'       => 'required|string|max:2|unique:tipos_personas,sigla',
            'prioridad'   => 'required|integer|min:1',
            'color_badge' => 'required|string|max:7',
        ]);

        TipoPersona::create($request->all() + ['activo' => true]);

        return back()->with('success', 'Nueva categoría creada correctamente.');
    }

   public function update(Request $request, $id)
{
    $tipo = TipoPersona::findOrFail($id);

    // Validamos primero
    $request->validate([
        'nombre'      => 'required|string|max:50',
        'prioridad'   => 'required|integer|min:1',
        'color_badge' => 'required|string|max:7',
        'activo'      => 'required' // Lo validamos como requerido simplemente
    ]);

    // Actualizamos manualmente los campos para asegurar que entren
    $tipo->nombre      = $request->nombre;
    $tipo->prioridad   = $request->prioridad;
    $tipo->color_badge = $request->color_badge;
    
    // Forzamos el valor a 1 o 0 (true/false)
    $tipo->activo      = $request->activo == "1" ? true : false;

    $tipo->save(); // Usamos save() que es más directo que update()

    return back()->with('success', 'Configuración de ' . $tipo->nombre . ' actualizada correctamente.');
}
    /**
     * MÉTODO COMENTADO POR SEGURIDAD
     * No se recomienda eliminar prioridades para no romper el historial de fichas.
     * En su lugar, use la opción "Desactivar" en el método update.
     */
    public function destroy($id)
    {
        /* $tipo = TipoPersona::findOrFail($id);
        
        // Bloqueo manual para la sigla General
        if($tipo->sigla == 'G') {
            return back()->with('error', 'La categoría General es vital para el sistema.');
        }

        $tipo->delete();
        return back()->with('success', 'Categoría eliminada.');
        */

        return back()->with('error', 'La eliminación física está deshabilitada. Por favor, desactive la categoría en su lugar.');
    }
}