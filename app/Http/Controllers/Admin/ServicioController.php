<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use App\Models\Requisito;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule; // Necesario para la validación de unicidad

class ServicioController extends Controller
{
    // Mostrar todos los servicios
   public function index()
{
    $servicios = Servicio::paginate(10); // Cambiar all() por paginate(), donde 10 es el número de elementos por página
    return view('admin.servicios.index', compact('servicios'));
}

    // Mostrar el formulario para crear un nuevo servicio
    public function create()
    {
        $requisitos = Requisito::all(); // Obtener todos los requisitos disponibles
        return view('admin.servicios.create', compact('requisitos'));
    }

    
    // Guardar un nuevo servicio
    public function store(Request $request)
    {
        // 1. Validación de los campos
        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            
            // HACEMOS 'codigo' OPCIONAL (nullable) para que el modelo lo autogenere si falta.
            // PERO si el usuario lo proporciona, debe ser único.
            'codigo' => 'nullable|string|unique:servicios,codigo',
            
            'requisitos' => 'required|array',
            'requisitos.*' => 'exists:requisitos,id',
        ]);

        // 2. ELIMINAMOS la lógica de generación de código manual aquí.
        // El código será generado automáticamente por el método 'boot()' del modelo
        // si $request->codigo es nulo. Si el usuario lo proporcionó, se usará ese valor.
        
        // 3. Crear el servicio
        $servicio = Servicio::create($request->only('nombre', 'descripcion', 'codigo'));

        // 4. Asociar los requisitos seleccionados
        $servicio->requisitos()->sync($request->requisitos);

        return redirect()->route('admin.servicios.index')
            ->with('success', 'Servicio creado correctamente.');
    }


    // Mostrar el formulario para editar un servicio
    public function edit($id)
    {
        $servicio = Servicio::findOrFail($id);
        $requisitos = Requisito::all(); // Obtener todos los requisitos disponibles
        return view('admin.servicios.edit', compact('servicio', 'requisitos'));
    }

    // Actualizar un servicio
    public function update(Request $request, $id)
    {
        $servicio = Servicio::findOrFail($id);

        // Validación de los campos (el código debe ser único, EXCEPTO para este servicio)
        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            // Aseguramos que el código (si se cambia) sea único, ignorando el ID actual.
            'codigo' => ['nullable', 'string', Rule::unique('servicios', 'codigo')->ignore($servicio->id)],
            
            'requisitos' => 'required|array', 
            'requisitos.*' => 'exists:requisitos,id', 
        ]);

        // Actualizar el servicio
        $servicio->update($request->only('nombre', 'descripcion', 'codigo'));

        // Actualizar los requisitos asociados
        $servicio->requisitos()->sync($request->requisitos);

        return redirect()->route('admin.servicios.index')
            ->with('success', 'Servicio actualizado correctamente.');
    }

    // Eliminar un servicio
    public function destroy($id)
    {
        $servicio = Servicio::findOrFail($id);
        $servicio->delete();

        return redirect()->route('admin.servicios.index')
            ->with('success', 'Servicio eliminado correctamente.');
    }
}