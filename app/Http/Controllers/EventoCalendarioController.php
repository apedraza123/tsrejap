<?php
// app/Http/Controllers/EventoCalendarioController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EventoCalendario;
use Carbon\Carbon;

class EventoCalendarioController extends Controller
{
    public function index(Request $request)
    {
        // Ver todos los eventos
        $eventos = EventoCalendario::orderBy('fecha')->get();
        return view('eventos.index', compact('eventos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'tipo' => 'required|in:bloqueo,desbloqueo',
            'motivo' => 'nullable|string|max:255'
        ]);
        EventoCalendario::create([
            'fecha' => $request->fecha,
            'tipo' => $request->tipo,
            'motivo' => $request->motivo,
            'usuario_id' => auth()->id() // Si tienes auth
        ]);
        return back()->with('success', 'Evento guardado.');
    }

    public function destroy($id)
    {
        EventoCalendario::findOrFail($id)->delete();
        return back()->with('success', 'Evento eliminado.');
    }
     public function bloquear(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
        ]);
        EventoCalendario::create([
            'fecha' => $request->fecha,
            'tipo'  => 'bloqueo',
            'usuario_id' => auth()->id(),
            'motivo' => $request->motivo ?? null,
        ]);
        return response()->json(['status' => 'ok', 'message' => 'Día bloqueado']);
    }

    public function desbloquear(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
        ]);
        EventoCalendario::create([
            'fecha' => $request->fecha,
            'tipo'  => 'desbloqueo',
            'usuario_id' => auth()->id(),
            'motivo' => $request->motivo ?? null,
        ]);
        return response()->json(['status' => 'ok', 'message' => 'Día desbloqueado']);
    }

    // Función para saber si un día está bloqueado o desbloqueado manualmente
    public static function estadoManual($fecha)
    {
        $ultimo = EventoCalendario::where('fecha', $fecha)
            ->orderByDesc('id')->first();
        return $ultimo ? $ultimo->tipo : null; // 'bloqueo', 'desbloqueo' o null (sin acción manual)
    }
}
