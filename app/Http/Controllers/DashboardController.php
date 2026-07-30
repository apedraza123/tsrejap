<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ficha;
use App\Models\DiaBloqueado;
use App\Models\DiaDesbloqueado;
use App\Models\Horario;
use Illuminate\Support\Carbon;
use App\Models\EventoCalendario;
use App\Models\Feriado;
use App\Helpers\CalendarioHelper;

class DashboardController extends Controller
{
    // Para el operador: solo registros del día
public function operador()
{
    $hoy = now()->toDateString();

    $fichas = Ficha::with('persona')
        ->whereDate('fecha_reserva', $hoy)
        ->get();

    return view('dashboard.operador', compact('fichas'));
}

// Para el administrador: calendario + botón a la lista del día
public function admin()
{
    // Bloqueos manuales (eventos tipo 'bloqueo')
    $bloqueos = EventoCalendario::where('tipo', 'bloqueo')->pluck('fecha')->toArray();

    // Desbloqueos manuales (eventos tipo 'desbloqueo')
    $desbloqueos = EventoCalendario::where('tipo', 'desbloqueo')->pluck('fecha')->toArray();

    // Feriados (procesar recurrentes para el año mostrado, ejemplo para 2025)
    $anio = now()->year; // Puedes parametrizar el año según tu vista
    $feriados = Feriado::all()->map(function ($feriado) use ($anio) {
        if ($feriado->recurrente) {
            // El feriado se repite cada año (usa solo mes y día, aplica al año actual)
            $fecha = \Carbon\Carbon::createFromFormat('Y-m-d', $feriado->fecha);
            return $anio . '-' . $fecha->format('m-d');
        }
        // Si no es recurrente, retorna la fecha tal cual
        return $feriado->fecha;
    })->toArray();

    // Días bloqueados por semana según horarios
    $horarios = Horario::where('horario_disponible', 0)->get();
    $mapaDias = [
        'Domingo' => 0, 'Lunes' => 1, 'Martes' => 2, 'Miércoles' => 3, 'Miercoles' => 3,
        'Jueves' => 4, 'Viernes' => 5, 'Sábado' => 6, 'Sabado' => 6,
    ];
    $diasBloqueadosSemana = [];
    foreach ($horarios as $h) {
        $nombre = $h->dia_semana;
        if (isset($mapaDias[$nombre])) {
            $diasBloqueadosSemana[] = $mapaDias[$nombre];
        }
    }

  return view('dashboard.admin', [
    'fechasBloqueadas'      => $bloqueos,
    'fechasDesbloqueadas'   => $desbloqueos,
    'feriados'              => $feriados,
    'diasBloqueadosSemana'  => $diasBloqueadosSemana,
]);

}


// Para el administrador: registros del día de hoy (opcional)
public function adminRegistrosHoy()
{
    $hoy = now()->toDateString();
    $fichas = Ficha::with('persona')
        ->whereDate('fecha_reserva', $hoy)
        ->get();

    return view('dashboard.admin_registros_hoy', compact('fichas'));
}
public function index() {
    // Puedes redirigir según el rol del usuario
    if (auth()->user()->hasRole('Administrador')) {
        return redirect()->route('dashboard.admin');
    }
    if (auth()->user()->hasRole('Operador')) {
        return redirect()->route('dashboard.operador');
    }
    return abort(403);
}


}
