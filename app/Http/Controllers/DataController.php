<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ficha;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

/*class DataController extends Controller
{
    // Este método borra todos los registros de las tablas 'persona' y 'ficha'
    public function borrarDatos()
    {
        // Borra todos los registros de la tabla 'persona'
        Persona::truncate();

        // Borra todos los registros de la tabla 'ficha'
        Ficha::truncate();

        // Retorna una respuesta de éxito
        return back()->with('success', 'Datos eliminados correctamente.');
    }
}*/



class DashboardController extends Controller
{
    public function index()
{
    $hoy = Carbon::today(); // Fecha actual sin hora
    $fichas = Ficha::with('persona')
        ->whereDate('fecha_reserva', $hoy)
        ->get();

    return view('dashboard', compact('fichas'));
}
}

