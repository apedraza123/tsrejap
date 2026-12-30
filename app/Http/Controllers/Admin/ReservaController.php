<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservaRequest;
use App\Models\Persona;
use App\Models\Servicio;
use App\Models\DiaBloqueado;
use App\Models\Feriado;
use App\Models\EventoCalendario;
use App\Services\ReservaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ReservaController extends Controller
{
    public function __construct(private ReservaService $reservaService) {} // 👈 AÑADIR

    // En Admin/ReservaController.php
public function index(Request $request)
{
    // Limpiar datos de sesión
    $datosSweet = $request->session()->pull('datosSweet');
    $request->session()->forget([
        'numeroFicha', 'servicio', 'fecha', 'nombre', 'ci', 'ci_numero',
        'success', 'error'
    ]);

    // Obtener los días bloqueados y desbloqueados
    $diasBloqueados = DiaBloqueado::pluck('fecha')->toArray();
    $diasDesbloqueados = \App\Models\DiaDesbloqueado::pluck('fecha')->toArray();
    $servicios = Servicio::all();
    $diasBloqueadosSemana = [0, 6];

    // Obtener requisitos del servicio seleccionado
    $requisitos = [];
    if ($request->has('servicio_id')) {
        $servicioId = $request->servicio_id;
        $requisitos = Servicio::find($servicioId)->requisitos;  // Relación muchos a muchos
    }

    // Obtener fechas llenas (con límite de 300 reservas)
    $fechasLlenas = $servicios->first()->id
        ? \DB::table('fichas')->select('fecha_reserva')
            ->where('servicio_id', $servicios->first()->id)
            ->groupBy('fecha_reserva')
            ->havingRaw('COUNT(*) >= 300')
            ->pluck('fecha_reserva')->toArray()
        : [];

    // Retornar a la vista con todos los datos
    return view('admin.reserva.index', [
        'servicios' => $servicios,
        'datosSweet' => $datosSweet,
        'diasBloqueados' => $diasBloqueados,
        'diasDesbloqueados' => $diasDesbloqueados,
        'diasBloqueadosSemana' => $diasBloqueadosSemana,
        'fechasLlenas' => $fechasLlenas,
        'requisitos' => $requisitos,  // Pasamos los requisitos a la vista
    ]);
}


    public function store(StoreReservaRequest $request)
{
    try {
        $out = $this->reservaService->registrar($request->validated());
if (($out['status'] ?? 'error') !== 'ok') {
    return back()->with('error', $out['message'] ?? 'No se pudo completar la reserva.');
}

$persona        = $out['persona'];
$nombreCompleto = trim($persona->nombre.' '.$persona->apellido_paterno.' '.$persona->apellido_materno);

$datosSweet = [
    'numeroFicha' => $out['numeroFicha'],
    'servicio'    => $out['servicio'],
    'fecha'       => $out['fecha'],
    'nombre'      => $nombreCompleto,
    'ci'          => $persona->ci . ($persona->ci_ext ? ' - ' . $persona->ci_ext : ''),
    'ci_numero'   => $persona->ci,
    'verify_code' => $out['verify_code'],       // ← opcional
    'verificar_url' => $out['verificar_url'],   // ← opcional
];

return redirect()
    ->route('admin.fichas.index')
    ->with('numeroFicha', $out['numeroFicha'])
    ->with('datosSweet', $datosSweet)
    ->with('success', 'Reserva registrada correctamente.');

    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Error en Admin\\ReservaController@store', [
            'exception' => $e::class,
            'message'   => $e->getMessage(),
        ]);

        return back()->with('error', 'Ocurrió un inconveniente al registrar la reserva. Verifique los datos e intente nuevamente.');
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

    public function estadoFechas($servicioId = null)
    {
        // (sin cambios) ...
        $eventos = EventoCalendario::whereIn('tipo', ['bloqueo', 'desbloqueo'])
            ->orderBy('fecha')
            ->orderBy('created_at')
            ->get(['fecha', 'tipo']);

        $overrides = [];
        foreach ($eventos as $ev) {
            $f = \Carbon\Carbon::parse($ev->fecha)->toDateString();
            $overrides[$f] = $ev->tipo;
        }

        $fechasBloqueadas    = [];
        $fechasDesbloqueadas = [];
        foreach ($overrides as $fecha => $tipo) {
            if ($tipo === 'bloqueo') $fechasBloqueadas[] = $fecha;
            else $fechasDesbloqueadas[] = $fecha;
        }

        $feriados = Feriado::all()->map(function ($f) {
            $d = \Carbon\Carbon::parse($f->fecha);
            return $f->recurrente ? $d->format('m-d') : $d->toDateString();
        })->values()->toArray();

        $diasBloqueadosSemana = [0, 6];

        $fechasLlenas = \DB::table('fichas')
            ->select('fecha_reserva')
            ->when($servicioId, fn($q) => $q->where('servicio_id', $servicioId))
            ->groupBy('fecha_reserva')
            ->havingRaw('COUNT(*) >= 300')
            ->pluck('fecha_reserva')
            ->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())
            ->toArray();

        return response()->json([
            'fechasLlenas'         => $fechasLlenas,
            'fechasBloqueadas'     => array_values($fechasBloqueadas),
            'fechasDesbloqueadas'  => array_values($fechasDesbloqueadas),
            'feriados'             => $feriados,
            'diasBloqueadosSemana' => $diasBloqueadosSemana,
        ]);
    }

public function exportPDF(Request $request)
{
    $request->validate([
        'ci'       => ['required','regex:/^\d{7,8}$/'],
        'numero'   => ['required'],
        'servicio' => ['required','string'],
        'fecha'    => ['required','date'], // YYYY-MM-DD
        'servicio' => ['nullable','string'],
    ]);

    // 1) Persona por CI
    $persona = \App\Models\Persona::where('ci', $request->ci)->first();
    if (!$persona) {
        return back()->with('error', 'No se encontró la persona con el CI proporcionado.');
    }

    // 2) Ficha real (trae verify_code y sucursal)
    $ficha = \App\Models\Ficha::with(['servicio', 'sucursal', 'tipoPersona', 'persona.tipoDocumento'])
        ->where('persona_id', $persona->id)
        ->whereDate('fecha_reserva', $request->fecha)
        ->where('numero_ficha', $request->numero)
        ->latest('id')
        ->first();

    if (!$ficha) {
        return back()->with('error', 'No se encontró la ficha para esos datos.');
    }
    if (empty($ficha->verify_code)) {
    do {
        $code = strtoupper(\Illuminate\Support\Str::random(10));
    } while (\App\Models\Ficha::where('verify_code', $code)->exists());

    $ficha->verify_code = $code;
    $ficha->save();
    $ficha->refresh(); // <-- importante: recarga el valor desde BD
}

// Construye la URL solo si hay verify_code
$verificarUrl = $ficha->verify_code
    ? route('verificar.show', ['code' => $ficha->verify_code])
    : null;

// $data [...]
$data = [
    // ...
    'verify_code'   => $ficha->verify_code,
    'verificar_url' => $verificarUrl,
];


    // 3) Fecha “bonita” (LU/MA/…)
    $dt = \Carbon\Carbon::parse($request->fecha)->locale('es');
    $abbrs = ['LU','MA','MI','JU','VI','SA','DO'];
    $abbr  = $abbrs[$dt->dayOfWeekIso - 1];
    $fechaBonita = $abbr.', '.$dt->isoFormat('DD [de] MMMM [de] YYYY');

    // 4) URL de verificación a partir del verify_code real
    $verificarUrl = route('verificar.show', ['code' => $ficha->verify_code]);

    // 5) Datos para la vista PDF
    $data = [
        'ficha'           => $ficha,
        'sucursal'        => $ficha->sucursal ?? \App\Models\Sucursal::porDefecto(),
        'numeroFicha'     => $ficha->codigo_completo ?? $ficha->numero_ficha,
        'servicio'        => $ficha->servicio->nombre ?? $request->servicio,
        'fecha'           => $fechaBonita,
        'hora_atencion'   => $ficha->hora_atencion ? substr((string) $ficha->hora_atencion, 0, 5) : null,
        'nombre_completo' => trim("{$persona->nombre} {$persona->apellido_paterno} {$persona->apellido_materno}"),
        'tipo_documento'  => $persona->tipoDocumento?->nombre ?? 'CI',
        'ci'              => $persona->ci . ($persona->ci_ext ? " - {$persona->ci_ext}" : ""),

        // bloque de autenticación
        'verify_code'     => $ficha->verify_code,
        'verificar_url'   => $verificarUrl,
        'codigo_apostilla'=> $ficha->codigo_apostilla,
    ];

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.ficha', $data);
    return $pdf->download('Ficha-' . $ficha->numero_ficha . '.pdf');
}

}