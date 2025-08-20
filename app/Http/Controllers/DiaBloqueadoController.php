<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DiaBloqueado;

class DiaBloqueadoController extends Controller
{
   public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date|unique:dias_bloqueados,fecha'
        ]);

        DiaBloqueado::create([
            'fecha' => $request->fecha,
        ]);

        return redirect()->route('dashboard')->with('success', 'Día bloqueado correctamente.');
    }

    public function destroy($id)
    {
        $dia = DiaBloqueado::findOrFail($id);
        $dia->delete();

        return redirect()->route('dashboard')->with('success', 'Día habilitado nuevamente.');
    }

    public function listar()
{
    $dias = DiaBloqueado::all();
    $eventos = $dias->map(function($dia){
        return [
            'title' => 'Bloqueado',
            'start' => $dia->fecha,
            'display' => 'background'
        ];
    });

    return response()->json($eventos);
}

public function estado($fecha)
{
    $bloqueado = DiaBloqueado::where('fecha', $fecha)->exists();
    return response()->json(['bloqueado' => $bloqueado]);
}

public function bloquear(Request $request)
{
    DiaBloqueado::firstOrCreate(['fecha' => $request->fecha]);
    return response()->json(['success' => true]);
}

public function desbloquear(Request $request)
{
    DiaBloqueado::where('fecha', $request->fecha)->delete();
    return response()->json(['success' => true]);
}

}
