<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ficha;
use App\Models\DiaBloqueado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $hoy = Carbon::today();
        $hoy = now()->toDateString();


        $fichas = Ficha::with('persona')
            ->whereDate('fecha_reserva', $hoy)
            ->get();
            
            $diasBloqueados = DiaBloqueado::all(); // <- Agregado

        return view('dashboard', compact('fichas', 'diasBloqueados'));
    }
}
