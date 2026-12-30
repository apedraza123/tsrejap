<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DiaDesbloqueado;

class DiaDesbloqueadoController extends Controller
{
    // Registrar un día desbloqueado (solo para excepciones, ej: sábado/domingo habilitado)
    public function store(Request $request)
{
    try {
        $request->validate([
            'fecha' => 'required|date|unique:dias_desbloqueados,fecha'
        ]);
        DiaDesbloqueado::create(['fecha' => $request->fecha]);
        return response()->json(['success' => true]);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Datos de fecha no válidos.',
            'errors'  => $e->errors(),
        ], 422);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Error en DiaDesbloqueadoController@store', [
            'exception' => $e::class,
            'message'   => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'No fue posible registrar la excepción de calendario.',
        ], 500);
    }
}

    // Eliminar un día desbloqueado (volverlo a bloquear)
    public function destroy($id)
    {
        $dia = DiaDesbloqueado::findOrFail($id);
        $dia->delete();

        return redirect()->route('dashboard')->with('success', 'Día bloqueado nuevamente.');
    }

    // Listar todos los días desbloqueados (para calendario)
    public function listar()
    {
        $dias = DiaDesbloqueado::all();
        $eventos = $dias->map(function($dia){
            return [
                'title' => 'Desbloqueado',
                'start' => $dia->fecha,
                'display' => 'background',
                'color' => '#2ecc71' // verde agua (puedes cambiar)
            ];
        });

        return response()->json($eventos);
    }

    // Consultar si un día está desbloqueado (para saber su estado)
    public function estado($fecha)
    {
        $desbloqueado = DiaDesbloqueado::where('fecha', $fecha)->exists();
        return response()->json(['desbloqueado' => $desbloqueado]);
    }

    // Desbloquear por AJAX
    public function desbloquear(Request $request)
    {
        DiaDesbloqueado::firstOrCreate(['fecha' => $request->fecha]);
        return response()->json(['success' => true]);
    }

    // Volver a bloquear por AJAX
    public function bloquear(Request $request)
    {
        DiaDesbloqueado::where('fecha', $request->fecha)->delete();
        return response()->json(['success' => true]);
    }
}
