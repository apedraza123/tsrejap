<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Requisito;
use App\Models\Servicio;
use Illuminate\Http\Request;

class RequisitoController extends Controller
{
    // Mostrar todos los requisitos
public function index()
{
    $requisitos = Requisito::with('servicio')->paginate(15); // Paginación de 15 requisitos por página
    return view('admin.requisitos.index', compact('requisitos'));
}


    // Mostrar formulario para crear un nuevo requisito
    public function create()
    {
        $servicios = Servicio::all(); // Traer todos los servicios
        return view('admin.requisitos.create', compact('servicios'));
    }

    // Guardar un nuevo requisito
    public function store(Request $request)
{
    $request->validate([
        'nombre' => 'required|string|max:255',
        'servicio_id' => 'nullable|exists:servicios,id', // Validación para que sea opcional
    ]);

    Requisito::create([
        'nombre' => $request->nombre,
        'servicio_id' => $request->servicio_id, // Puede ser nulo si no se selecciona
        'activo' => true, // Por defecto, lo creamos activo
    ]);

    return redirect()->route('admin.requisitos.index')
        ->with('success', 'Requisito creado correctamente.');
}


    // Mostrar formulario para editar un requisito
    public function edit(Requisito $requisito)
    {
        $servicios = Servicio::all();
        return view('admin.requisitos.edit', compact('requisito', 'servicios'));
    }

    // Actualizar un requisito
    public function update(Request $request, Requisito $requisito)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'servicio_id' => 'nullable|exists:servicios,id', // Validación opcional
        ]);

        // Actualizar el requisito
        $requisito->update([
            'nombre' => $request->nombre,
            'servicio_id' => $request->servicio_id, // Puede ser nulo
        ]);

        return redirect()->route('admin.requisitos.index')
            ->with('success', 'Requisito actualizado correctamente.');
    }

    // Eliminar un requisito
    public function destroy(Requisito $requisito)
    {
        $requisito->delete();

        return redirect()->route('admin.requisitos.index')
            ->with('success', 'Requisito eliminado correctamente.');
    }

    // Desactivar un requisito
    public function deactivate(Requisito $requisito)
    {
        $requisito->update(['activo' => false]);

        return redirect()->route('admin.requisitos.index')
            ->with('success', 'Requisito desactivado correctamente.');
    }

    // Activar un requisito
    public function activate(Requisito $requisito)
    {
        $requisito->update(['activo' => true]);

        return redirect()->route('admin.requisitos.index')
            ->with('success', 'Requisito activado correctamente.');
    }
}
