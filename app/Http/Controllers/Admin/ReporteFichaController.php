<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\ReporteFichasService;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Ficha;
use App\Support\CsvExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use App\Models\TipoPersona; // Aseguramos la importación dinámica
use App\Models\Sucursal;

class ReporteFichaController extends Controller
{
    public function __construct(private ReporteFichasService $reportes) {}

    public function index(Request $request)
    {
        // 1. REGLA DE ORO: Validación basada en lo que hay en la DB
        $siglasExistentes = \App\Models\TipoPersona::pluck('sigla')->toArray();

        $request->validate([
            'nivel'        => ['nullable', \Illuminate\Validation\Rule::in(['fecha','mes','anio'])],
            'fecha_desde'  => ['nullable','date'],
            'fecha_hasta'  => ['nullable','date','after_or_equal:fecha_desde'],
            'servicio_id'  => ['nullable','exists:servicios,id'],
            'atendido_por' => ['nullable','exists:users,id'],
            'tipo_persona' => ['nullable', \Illuminate\Validation\Rule::in($siglasExistentes)], 
        ]);

        $nivel = $request->input('nivel', 'fecha');
        $esOperador = auth()->check() && auth()->user()->hasRole('Operador');

        // 2. Si es Operador, forzamos los filtros
        if ($esOperador) {
            $hoy = now()->toDateString();
            $request->merge(['fecha_desde' => $hoy, 'fecha_hasta' => $hoy, 'atendido_por' => auth()->id()]);
        }

        $filters = [
            'fecha_desde'  => $request->input('fecha_desde'),
            'fecha_hasta'  => $request->input('fecha_hasta'),
            'servicio_id'  => $request->input('servicio_id'),
            'atendido_por' => $request->input('atendido_por'),
            'tipo_persona' => $request->input('tipo_persona'),
        ];

        // 3. Obtenemos TUS datos (Tabla de fechas)
        $rows          = $this->reportes->agregados($filters, $nivel);
        $topPorUsuario = $this->reportes->topAtendidos($filters);

        // =========================================================================
        // 4. DISTRIBUCIÓN DINÁMICA (CORREGIDO PARA LA DB REAL)
        // =========================================================================
        $tiposActivos = \App\Models\TipoPersona::pluck('sigla'); // Trae [A, D, M, P, G...]
        
        $conteoPorTipo = \App\Models\Ficha::query()
            ->when($request->fecha_desde, fn($q) => $q->whereDate('fecha_reserva', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn($q) => $q->whereDate('fecha_reserva', '<=', $request->fecha_hasta))
            ->when($request->servicio_id, fn($q) => $q->where('servicio_id', $request->servicio_id))
            ->when($request->atendido_por, fn($q) => $q->where('atendido_por', $request->atendido_por))
            ->when($request->tipo_persona, fn($q) => $q->where('tipo_persona', $request->tipo_persona))
            ->selectRaw('tipo_persona, count(*) as total')
            ->groupBy('tipo_persona')
            ->pluck('total', 'tipo_persona');

        $distribucionPrioridad = [];
        foreach ($tiposActivos as $sigla) {
            $distribucionPrioridad[$sigla] = $conteoPorTipo[$sigla] ?? 0;
        }
        // =========================================================================

        $totalFichas = $rows->sum('total');
        $totalAtendidas = $rows->sum('atendidas');
        $eficiencia = $totalFichas > 0 ? round(($totalAtendidas / $totalFichas) * 100, 1) : 0;

        // 5. Total Global (Sala Completa)
        $totalGlobal = \App\Models\Ficha::query()
            ->when($request->fecha_desde, fn($q) => $q->whereDate('fecha_reserva', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn($q) => $q->whereDate('fecha_reserva', '<=', $request->fecha_hasta))
            ->when($request->servicio_id, fn($q) => $q->where('servicio_id', $request->servicio_id))
            ->when($request->tipo_persona, fn($q) => $q->where('tipo_persona', $request->tipo_persona))
            ->count();

        $servicios = \App\Models\Servicio::orderBy('nombre')->get();
        $usuarios  = \App\Models\User::orderBy('name')->get();
        $tiposPersonas = \App\Models\TipoPersona::orderBy('prioridad', 'asc')->get();

        return view('admin.fichas.reporte', compact(
            'rows', 'nivel', 'servicios', 'usuarios', 'topPorUsuario', 
            'distribucionPrioridad', 'eficiencia', 'tiposPersonas', 'totalGlobal'
        ));
    }

   public function exportCsvOperador(Request $request)
    {
        try {
            $estadosPermitidos = \App\Models\Estado::whereIn('nombre', ['Atendido', 'Cancelado'])->pluck('id');
            $rowsModel = Ficha::where('atendido_por', auth()->id())
                ->whereDate('fecha_reserva', now()->toDateString()) 
                ->whereIn('estado_id', $estadosPermitidos) 
                // Agregamos persona.tipoDocumento para que el CSV sea rápido
                ->with(['servicio', 'estado', 'persona.tipoDocumento', 'tipoPersona']) 
                ->get();

            $rows = $rowsModel->map(function ($r) {
                return function ($safe) use ($r) {
                    $espera = $r->atendido_en ? $r->created_at->diffInMinutes($r->atendido_en) . ' m' : 'N/A';
                    
                    // Armamos el documento completo (Ej: "PAS: 12345")
                    $documentoCompleto = ($r->persona?->tipoDocumento?->sigla ?? 'CI') . ' ' . ($r->persona?->ci ?? 'S/N');

                    return [
                        $safe($r->fecha_reserva ? $r->fecha_reserva->format('d/m/Y') : $r->created_at->format('d/m/Y')),
                        $safe($r->codigo_completo),
                        $safe(optional($r->servicio)->nombre ?? 'N/A'),
                        $safe(mb_strtoupper(optional($r->estado)->nombre ?? 'N/A')),
                        $safe($documentoCompleto),
                        $safe(trim(($r->persona->nombre ?? '') . ' ' . ($r->persona->apellido_paterno ?? ''))),
                        $safe($espera),
                        $safe($r->atendido_en ? $r->atendido_en->format('H:i') : 'N/A'),
                    ];
                };
            });

            return CsvExporter::stream($rows, ['Fecha', 'Ficha', 'Servicio', 'Estado', 'Documento', 'Nombre', 'Espera', 'Hora Atenc.'], 'productividad_operador.csv', ';');
        } catch (\Throwable $e) {
            Log::error('Error en ReporteFichaController@exportCsvOperador', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'No fue posible exportar el archivo CSV.'], 500)
                : back()->with('error', 'No fue posible exportar el archivo CSV.');
        }
    }

    public function exportPdfOperador(Request $request)
    {
        $estadosPermitidos = \App\Models\Estado::whereIn('nombre', ['Atendido', 'Cancelado'])->pluck('id');
        $rowsModel = Ficha::where('atendido_por', auth()->id())
            ->whereDate('fecha_reserva', now()->toDateString()) 
            ->whereIn('estado_id', $estadosPermitidos)
            //  Agregamos persona.tipoDocumento
            ->with(['servicio', 'estado', 'persona.tipoDocumento', 'tipoPersona'])
            ->get();

        $sucursal = (auth()->user()?->sucursal_id)
            ? (Sucursal::find(auth()->user()->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $pdf = Pdf::loadView('admin.fichas.pdf_reporte', [
            'fichas'   => $rowsModel,
            'sucursal' => $sucursal,
            'operador' => auth()->user()->name,
            'fecha'    => now()->format('d/m/Y'),
            'titulo'   => 'REPORTE DIARIO DE PRODUCTIVIDAD'
        ]);

        return $pdf->setPaper('letter', 'portrait')->download('productividad_operador.pdf');
    }
    private function aplicarFiltrosCompletos(Request $request)
    {
        [$fechaDesde, $fechaHasta] = $this->obtenerRangoFechas($request);

        // Agregamos persona.tipoDocumento a la consulta maestra
        return Ficha::with(['servicio', 'estado', 'persona.tipoDocumento', 'atendidoPor', 'tipoPersona'])
            ->when($fechaDesde, fn($q) => $q->whereDate('fecha_reserva', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->whereDate('fecha_reserva', '<=', $fechaHasta))
            ->when($request->servicio_id, fn($q) => $q->where('servicio_id', $request->servicio_id))
            ->when($request->tipo_persona, fn($q) => $q->where('tipo_persona', $request->tipo_persona))
            ->when($request->atendido_por, fn($q) => $q->where('atendido_por', $request->atendido_por))
            ->orderBy('fecha_reserva', 'asc');
    }

    private function obtenerRangoFechas(Request $request)
    {
        $desde = $request->input('fecha_desde');
        $hasta = $request->input('fecha_hasta');
        $nivel = $request->input('nivel', 'fecha');

        if (!$desde && !$hasta) {
            if ($nivel === 'fecha') {
                $desde = $hasta = now()->toDateString();
            } elseif ($nivel === 'mes') {
                $desde = now()->startOfMonth()->toDateString();
                $hasta = now()->endOfMonth()->toDateString();
            } elseif ($nivel === 'anio') {
                $desde = now()->startOfYear()->toDateString();
                $hasta = now()->endOfYear()->toDateString();
            }
        }
        return [$desde, $hasta];
    }

    public function exportCsvAdmin(Request $request)
    {
        try {
            $rowsModel = $this->aplicarFiltrosCompletos($request)->get();

            $rows = $rowsModel->map(function ($r) {
                return function ($safe) use ($r) {
                    
                    // Armamos el documento completo para el Admin
                    $documentoCompleto = ($r->persona?->tipoDocumento?->sigla ?? 'CI') . ' ' . ($r->persona?->ci ?? 'S/N');

                    return [
                        $safe(optional($r->fecha_reserva)->format('d/m/Y')),
                        $safe($r->codigo_completo),
                        $safe($r->servicio->nombre ?? 'N/A'),
                        $safe(mb_strtoupper($r->estado->nombre ?? 'N/A')),
                        $safe($documentoCompleto),
                        $safe(trim(($r->persona->nombre ?? '') . ' ' . ($r->persona->apellido_paterno ?? ''))),
                        $safe($r->atendidoPor->name ?? 'SIN ASIGNAR'),
                        $safe($r->atendido_en ? $r->atendido_en->format('H:i') : '--:--'),
                    ];
                };
            });

            return CsvExporter::stream($rows, ['Fecha', 'Ficha', 'Servicio', 'Estado', 'Documento', 'Nombre', 'Operador', 'Hora'], 'reporte_admin.csv', ';');
        } catch (\Throwable $e) {
            Log::error('Error en ReporteFichaController@exportCsvAdmin', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'No fue posible exportar el reporte CSV.'], 500)
                : back()->with('error', 'No fue posible exportar el reporte CSV.');
        }
    }
    public function exportPdfAdmin(Request $request)
    {
        $fichas = $this->aplicarFiltrosCompletos($request)->get();
        [$fechaDesde, $fechaHasta] = $this->obtenerRangoFechas($request);

        $sucursal = (auth()->user()?->sucursal_id)
            ? (Sucursal::find(auth()->user()->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $pdf = Pdf::loadView('admin.fichas.pdf_reporte', [
            'fichas'   => $fichas,
            'sucursal' => $sucursal,
            'operador' => 'REPORTE GLOBAL - ADMINISTRACIÓN',
            'fecha'    => now()->format('d/m/Y'),
            'rango'    => ($fechaDesde ? 'Desde: '.date('d/m/Y', strtotime($fechaDesde)) : '') . ($fechaHasta ? ' Hasta: '.date('d/m/Y', strtotime($fechaHasta)) : ''),
            'titulo'   => 'REPORTE GENERAL DE GESTIÓN'
        ]);

        return $pdf->setPaper('letter', 'landscape')->download('reporte_admin.pdf');
    }
}