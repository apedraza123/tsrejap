<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePreReservaRequest;
use App\Models\Persona;
use App\Models\Servicio;
use App\Models\Ficha;
use App\Models\TipoPersona;
use App\Models\Feriado;
use App\Models\EventoCalendario;
use App\Models\TipoDocumento;
use App\Models\WorkdayRule;
use App\Services\PreReservaService;
use App\Exceptions\PreReservaExistenteException;
use App\Exceptions\CupoNoDisponibleException;
use App\Exceptions\UsuarioBloqueoTemporalException;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use App\Exceptions\CorreoNoCoincideException;

class ReservaController extends Controller
{
    public function __construct(
        private PreReservaService $preReservaService
    ) {}

    public function index(Request $request)
    {
        $datosSweet = $request->session()->pull('datosSweet');

        $request->session()->forget([
            'numeroFicha', 'servicio', 'fecha', 'nombre', 'ci', 'ci_numero',
            'success', 'error'
        ]);

        $fichas = Ficha::with(['servicio', 'estado', 'operadorAsignado'])
                       ->orderBy('fecha_reserva')
                       ->get();

        // ==========================================
        // LÓGICA BLINDADA PARA DÍAS BLOQUEADOS (INDEX)
        // ==========================================
        $eventos = EventoCalendario::whereIn('tipo', ['bloqueo', 'desbloqueo'])
            ->orderBy('id', 'asc')
            ->get(['fecha', 'tipo', 'motivo']);

        $estados = [];
        foreach ($eventos as $ev) {
            $f = Carbon::parse($ev->fecha)->toDateString();
            $estados[$f] = ['tipo' => $ev->tipo, 'motivo' => $ev->motivo];
        }

        $diasBloqueados = [];
        $diasDesbloqueadosArray = [];
        
        foreach ($estados as $f => $data) {
            if ($data['tipo'] === 'bloqueo') {
                $diasBloqueados[$f] = $data['motivo'] ?: 'Día deshabilitado por administración';
            } else {
                $diasDesbloqueadosArray[] = $f;
            }
        }
        
        $diasBloqueados = (object) $diasBloqueados;
        // ==========================================

        $servicios            = Servicio::all();
        $diasBloqueadosSemana = [0, 6];

        $tiposPersonas = TipoPersona::where('activo', true)
                                ->orderBy('prioridad', 'asc')
                                ->get();

        $tiposDocumentos = TipoDocumento::where('activo', true)->get();
                
        // --- NUEVA LÓGICA DE CAPACIDAD DINÁMICA ---
        $servicioId = $servicios->first()->id ?? null;
        $fechasLlenas = $servicioId ? $this->calcularFechasLlenas($servicioId) : [];

        return view('reserva.index', [
            'fichas'               => $fichas,
            'servicios'            => $servicios,
            'tiposPersonas'        => $tiposPersonas,
            'tiposDocumentos'      => $tiposDocumentos,
            'datosSweet'           => $datosSweet,
            'diasBloqueados'       => $diasBloqueados,
            'diasDesbloqueados'    => $diasDesbloqueadosArray,
            'diasBloqueadosSemana' => $diasBloqueadosSemana,
            'fechasLlenas'         => $fechasLlenas,
        ]);
    }   

    public function store(StorePreReservaRequest $request): RedirectResponse
    {
        try {
            $datos = array_merge(
                $request->validated(),
                [
                    'ip_address' => $request->ip(),
                    'user_agent' => (string) $request->userAgent(),
                ]
            );

            $preReserva = $this->preReservaService->crear($datos);

            return redirect()->route('otp.mostrar', [
                'uuid' => $preReserva->uuid,
            ]);

        } catch (
            PreReservaExistenteException|
            CupoNoDisponibleException|
            UsuarioBloqueoTemporalException|
            CorreoNoCoincideException $e
        ) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {
            Log::error('Error en ReservaController@store', [
                'message' => $e->getMessage(),
                'ip'      => $request->ip(),
                'ci'      => $request->input('ci'),
            ]);

            return back()
                ->withInput()
                ->with(
                'error',
                'Ocurrió un inconveniente al procesar su solicitud. Por favor, inténtelo nuevamente. Si el problema persiste, comuníquese con la oficina correspondiente.'
                );
        }
    }

    public function fechasLlenas($id)
    {
        $fechasLlenas = $this->calcularFechasLlenas($id);
        return response()->json($fechasLlenas);
    }

    public function fechasAzules()
    {
        $diasBloqueados = DB::table('horarios')
            ->where('horario_disponible', 0)
            ->pluck('dia_semana')
            ->toArray();

        $fechasAzul = [];
        $hoy = Carbon::today();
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
        $eventos = EventoCalendario::whereIn('tipo', ['bloqueo', 'desbloqueo'])
            ->orderBy('id', 'asc')
            ->get(['fecha', 'tipo', 'motivo']);

        $estados = [];
        foreach ($eventos as $ev) {
            $f = Carbon::parse($ev->fecha)->toDateString();
            $estados[$f] = [
                'tipo' => $ev->tipo,
                'motivo' => $ev->motivo
            ];
        }

        $fechasBloqueadas    = [];
        $fechasDesbloqueadas = [];
        
        foreach ($estados as $f => $data) {
            if ($data['tipo'] === 'bloqueo') {
                $fechasBloqueadas[$f] = $data['motivo'] ?: 'Día deshabilitado por administración';
            } else {
                $fechasDesbloqueadas[] = $f;
            }
        }

        $feriados = Feriado::all()->map(function ($f) {
            $d = Carbon::parse($f->fecha);
            return $f->recurrente ? $d->format('m-d') : $d->toDateString();
        })->values()->toArray();

        $fechasLlenas = $this->calcularFechasLlenas($servicioId);

        return response()->json([
            'fechasLlenas'         => $fechasLlenas,
            'fechasBloqueadas'     => (object) $fechasBloqueadas, 
            'fechasDesbloqueadas'  => array_values($fechasDesbloqueadas),
            'feriados'             => $feriados,
            'diasBloqueadosSemana' => [0, 6],
        ]);
    }

    public function requisitosPorServicio($servicioId)
    {
        $servicio = Servicio::with(['requisitos' => function ($q) {
            $q->where('requisitos.activo', 1)
              ->orderBy('requisitos.nombre', 'asc');
        }])->findOrFail($servicioId);

        return response()->json(
            $servicio->requisitos
                ->unique(fn($r) => mb_strtolower(trim($r->nombre))) 
                ->map(fn($r) => [
                    'id' => $r->id,
                    'nombre' => $r->nombre,
                ])
                ->values()
        );
    }

    public function updateEstado(Request $request, $fichaId)
    {
        $ficha = Ficha::findOrFail($fichaId);
        $operadorActualId = auth()->id();

        if ($ficha->operador_asignado_id && $ficha->operador_asignado_id != $operadorActualId) {
            return back()->with('error', 'No puedes cambiar el estado de esta ficha.');
        }

        if (auth()->user()->role === 'admin') {
            $ficha->estado_id = $request->estado_id;
            $ficha->save();
            return back()->with('success', 'Actualizado por admin.');
        }

        if (!$ficha->operador_asignado_id) {
            $ficha->operador_asignado_id = $operadorActualId;
        }

        $ficha->estado_id = $request->estado_id;
        $ficha->save();

        return back()->with('success', 'Actualizado correctamente.');
    }

   public function exportPDF(Request $request)
{
       $request->validate([
        'ci'               => ['required', 'string', 'regex:/^[A-Za-z0-9\-\s]+$/', 'max:30'],
        'numero'           => ['required'],
        'fecha'            => ['required', 'date'],
        'servicio'         => ['nullable', 'string'],
        'codigo_apostilla' => ['nullable', 'string'],
    ]);

        $ciLimpio = $request->ci;
        if (str_contains($ciLimpio, '-')) {
            $partes = explode('-', $ciLimpio);
            $ciLimpio = trim($partes[0]);
        } else {
            $ciLimpio = trim($ciLimpio);
        }

       $soloNumero = preg_replace('/[^0-9]/', '', $request->numero);

        $ficha = Ficha::with([
            'persona.tipoDocumento',
            'servicio',
            'tipoPersona'
        ])
        ->whereDate('fecha_reserva', $request->fecha)
        ->where('numero_ficha', $soloNumero)
        ->latest('id')
        ->first();
        
        if (!$ficha) {
            return back()->with('error', 'Ficha no localizada para la fecha indicada.');
        }

        $persona = $ficha->persona;

            if (!$persona) {
                return back()->with(
                    'error',
                    'La ficha no tiene una persona asociada.'
                );
            }

            if (
                strcasecmp(
                    trim($persona->ci),
                    $ciLimpio
                ) !== 0
            ) {
                return back()->with(
                    'error',
                    'La información proporcionada no corresponde a la ficha solicitada.'
                );
            }

        $dt = Carbon::parse($request->fecha)->locale('es');
        $fechaBonita = ucfirst($dt->isoFormat('dddd')) . ', ' . $dt->isoFormat('DD [de] MMMM [de] YYYY');

        $sigla = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';
        $codigoFichaFinal = $ficha->codigo_completo ?? ($sigla . '-' . $ficha->numero_ficha);

        $data = [
            'numeroFicha'      => $codigoFichaFinal, 
            'servicio'         => $ficha->servicio->nombre ?? $request->servicio,
            'fecha'            => $fechaBonita,
            'hora_atencion' => $ficha->hora_atencion,
            'nombre_completo'  => trim("{$persona->nombre} {$persona->apellido_paterno} {$persona->apellido_materno}"),
            'tipo_documento'   => $persona->tipoDocumento ? $persona->tipoDocumento->nombre : 'CI', 
            'ci'               => $persona->ci . ($persona->ci_ext ? " - {$persona->ci_ext}" : ""),
            'verify_code'      => $ficha->verify_code,
            'verificar_url'    => route('verificar.show', ['code' => $ficha->verify_code]),
            'codigo_apostilla' => $request->codigo_apostilla ?? $ficha->codigo_apostilla,
            'tipo_persona'     => $ficha->tipo_persona 
        ];

        $pdf = Pdf::loadView('pdf.ficha', $data);
        return $pdf->download('Ficha-' . $codigoFichaFinal . '.pdf');
    }

    private function calcularFechasLlenas($servicioId = null)
    {
        $config = \App\Models\Configuracion::first();
        $limiteDefault = $config ? $config->capacidad_global : 300; 

        $reglasEspeciales = WorkdayRule::where('abierto', true)->get()->mapWithKeys(function ($rule) {
            return [Carbon::parse($rule->fecha)->toDateString() => $rule->capacidad];
        })->toArray();
         
        return DB::table('fichas')
            ->select('fecha_reserva', DB::raw('COUNT(*) as total'))
            ->whereDate('fecha_reserva', '>=', now()->toDateString()) 
            ->when($servicioId, fn($q) => $q->where('servicio_id', $servicioId))
            ->groupBy('fecha_reserva')
            ->get()
            ->filter(function ($dia) use ($limiteDefault, $reglasEspeciales) {
                $fechaStr = Carbon::parse($dia->fecha_reserva)->toDateString();
                $capacidadDelDia = $reglasEspeciales[$fechaStr] ?? $limiteDefault;
                
                return $dia->total >= $capacidadDelDia;
            })
            ->map(fn($d) => Carbon::parse($d->fecha_reserva)->toDateString())
            ->values()
            ->toArray();
    }
}