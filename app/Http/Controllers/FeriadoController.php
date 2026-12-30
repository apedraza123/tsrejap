<?php
// app/Http/Controllers/FeriadoController.php
namespace App\Http\Controllers;

use App\Models\Feriado;
use Illuminate\Http\Request;

class FeriadoController extends Controller
{
    public function index()
    {
        $feriados = Feriado::orderByRaw("DATE_FORMAT(fecha, '%m-%d')")->get();
        return view('feriados.index', compact('feriados'));
    }

    public function create()
    {
        return view('feriados.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fecha' => 'required|date',
            'nombre' => 'required|string|max:255',
            'recurrente' => 'boolean',
            'region' => 'nullable|string|max:100',
        ]);
        Feriado::create($validated);
        return redirect()->route('admin.feriados.index')->with('success', 'Feriado registrado.');
    }

    public function edit(Feriado $feriado)
    {
        return view('feriados.edit', compact('feriado'));
    }

    public function update(Request $request, Feriado $feriado)
    {
        $validated = $request->validate([
            'fecha' => 'required|date',
            'nombre' => 'required|string|max:255',
            'recurrente' => 'boolean',
            'region' => 'nullable|string|max:100',
        ]);
        $feriado->update($validated);
        return redirect()->route('admin.feriados.index')->with('success', 'Feriado actualizado.');
    }

    public function destroy(Feriado $feriado)
    {
        $feriado->delete();
        return redirect()->route('admin.feriados.index')->with('success', 'Feriado eliminado.');
    }

    // Consulta rápida para saber si una fecha es feriado (puede usarse vía AJAX si quieres)
    public function esFeriado($fecha)
    {
        $feriado = Feriado::esFeriado($fecha);
        return response()->json(['esFeriado' => (bool)$feriado, 'nombre' => $feriado->nombre ?? null]);
    }
}
