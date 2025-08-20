<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Models\Servicio;
use App\Models\DiaBloqueado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ReservaController extends Controller
{
   public function index(Request $request)
{
    // Recibe los datos para SweetAlert (o null si no hay)
    $datosSweet = session('datosSweet');

    // Limpiar solo después de usarlos
    $request->session()->forget(['numeroFicha', 'servicio', 'fecha', 'nombre', 'ci', 'success', 'error', 'datosSweet']);

    // Traer los días bloqueados
    $diasBloqueados = DiaBloqueado::pluck('fecha')->toArray();

    $servicios = Servicio::all();
    return view('reserva.index', compact('servicios', 'datosSweet', 'diasBloqueados'));
}

public function store(Request $request)
{
    $request->validate([
        'nombre' => 'required|string|max:255',
        'apellido_paterno' => 'required|string|max:255',
        'apellido_materno' => 'required|string|max:255',
        'ci' => ['required', 'numeric', 'digits_between:7,8'],
        'fecha' => 'required|date',
        'servicio_id' => 'required|exists:servicios,id'
    ]);

    try {
        // Buscar o crear persona
        $persona = Persona::firstOrCreate(
            ['ci' => $request->ci],
            [
                'nombre' => $request->nombre,
                'apellido_paterno' => $request->apellido_paterno,
                'apellido_materno' => $request->apellido_materno
            ]
        );

        // Variables OUT
        DB::statement('SET @p_numero_ficha = 0');
        DB::statement('SET @p_estado = ""');

        // Llamar procedimiento almacenado
        DB::statement('CALL generar_ficha(?, ?, ?, @p_numero_ficha, @p_estado)', [
            $request->servicio_id,
            $request->fecha,
            $persona->id
        ]);

        $resultado = DB::select('SELECT @p_numero_ficha AS numero_ficha, @p_estado AS estado')[0];

        if ($resultado->estado === 'YA_RESERVADO') {
            return back()->with('error', 'Ya tienes una ficha pendiente para este servicio.');
        }

        if ($resultado->estado === 'LIMITE_REBASADO') {
            return back()->with('error', 'No hay cupos disponibles para esta fecha.');
        }

        // Nombre completo para pasar al PDF
        $nombreCompleto = trim($request->nombre . ' ' . $request->apellido_paterno . ' ' . $request->apellido_materno);

        // Guardar datos para el SweetAlert
        $datosSweet = [
            'numeroFicha' => $resultado->numero_ficha,
            'servicio' => Servicio::find($request->servicio_id)->nombre,
            'fecha' => $request->fecha,
            'nombre' => $nombreCompleto,
            'ci' => $request->ci
        ];

        // Redirigir y pasar los datos
        return redirect()
            ->route('reserva.index')
            ->with('numeroFicha', $resultado->numero_ficha)
            ->with('datosSweet', $datosSweet)
            ->with('success', 'Reserva registrada correctamente.');

       return redirect()
            ->route('reserva.index')
            ->with('datosSweet', $datosSweet);

    } catch (\Exception $e) {
        return back()->with('error', 'Ocurrió un error: ' . $e->getMessage());
    }
}


   public function fechasLlenas($id)
{
    $fechasLlenas = \DB::table('fichas')
        ->select('fecha_reserva')
        ->where('servicio_id', $id)
        ->groupBy('fecha_reserva')
        ->havingRaw('COUNT(*) >= 300')
        ->pluck('fecha_reserva');

    return response()->json($fechasLlenas);
}

// Fechas azules (bloqueadas por horario)
public function fechasAzules()
{
    $diasBloqueados = \DB::table('horarios')
        ->where('horario_disponible', 0)
        ->pluck('dia_semana')
        ->toArray();

    $fechasAzul = [];
    $hoy = \Carbon\Carbon::today();
    for ($i = 0; $i < 60; $i++) {
        $fecha = $hoy->copy()->addDays($i);
        $nombreDia = ucfirst($fecha->locale('es')->isoFormat('dddd'));
        if (in_array($nombreDia, $diasBloqueados)) {
            $fechasAzul[] = $fecha->toDateString();
        }
    }
    return response()->json($fechasAzul);
}

    

    public function exportPDF(Request $request)
   {
    // Buscar persona por CI
    $persona = Persona::where('ci', $request->ci)->first();

    if (!$persona) {
        return back()->with('error', 'No se encontró la persona con el CI proporcionado.');
    }

    // Armar nombre completo
    $nombreCompleto = trim("{$persona->nombre} {$persona->apellido_paterno} {$persona->apellido_materno}");

    // Datos para la vista
    $data = [
        'numeroFicha' => $request->numero,
        'servicio' => $request->servicio,
        'fecha' => $request->fecha,
        'nombre_completo' => $nombreCompleto,
        'ci' => $persona->ci
    ];

    // Generar PDF
    $pdf = Pdf::loadView('pdf.ficha', $data);

    return $pdf->download('Ficha-' . $request->numero . '.pdf');
}
}
