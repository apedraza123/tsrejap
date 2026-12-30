<?php

namespace App\Http\Controllers;

use App\Events\FichaEstadoCambiado;
use App\Models\Ficha;
use App\Models\Estado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Facades\Response;
use App\Services\FichaService;
use App\Support\CsvExporter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use App\Models\Sucursal;
use App\Models\TipoPersona;

class FichaController extends Controller
{
    public function __construct(private FichaService $fichasSvc) {}

 private function mapToCsvRows(iterable $rows)
{
    return collect($rows)->map(function ($r) {
        // Mantenemos el "return function ($safe)" porque tu exportador lo necesita
        return function ($safe) use ($r) {
            $fecha = optional($r->fecha_reserva)->format('d/m/Y') ?? $r->created_at->format('d/m/Y');

            // 1. Lógica para que la ficha coincida con la interfaz (image_444936.png)
            // Solo concatenamos la letra si es M, D, o A.
            $letra = in_array($r->tipo_persona, ['M', 'D', 'A']) ? $r->tipo_persona : '';
            $fichaValor = $r->numero_ficha . $letra;

            $ci = (string)($r->persona->ci ?? '');
            if ($r->persona?->ci_ext) {
                $ci .= ' - ' . $r->persona->ci_ext;
            }

            $nombre = trim(
                ($r->persona->nombre ?? '') . ' ' .
                ($r->persona->apellido_paterno ?? '') . ' ' .
                ($r->persona->apellido_materno ?? '')
            );

            return [
                $safe($fecha),
                $safe($fichaValor),
                $safe(optional($r->servicio)->nombre),
                $safe(optional($r->estado)->nombre),
                $safe($ci),
                $safe($r->persona->email ?? ''),
                $safe(optional($r->created_at)->format('d/m/Y')),
                $safe(optional($r->created_at)->format('H:i:s')),
                $safe($r->ip_address ?? ''),
                $safe($r->created_from ?? ''),
                $safe($nombre),
                $safe($r->atendidoPor?->name ?? ''),
                $safe(optional($r->atendido_en)->format('H:i')),
            ];
        };
    });
}


    /**
     * OPERADOR: listado SOLO de hoy.
     * Vista: resources/views/dashboard/operador.blade.php
     */

    // === ADMIN: listado con filtros (pasado/presente/futuro) ===

public function indexAdmin(Request $request)
{
    $request->validate([
        'fecha_desde'  => ['nullable','date'],
        'fecha_hasta'  => ['nullable','date','after_or_equal:fecha_desde'],
        'estado_id'    => ['nullable','exists:estados,id'],
        'servicio_id'  => ['nullable','exists:servicios,id'],
        'atendido_por' => ['nullable','exists:users,id'],
        'ci'           => ['nullable','string','max:30'],
    ]);

    $filters = $request->only([
        'fecha_desde','fecha_hasta','estado_id','servicio_id',
        'atendido_por','ci','verify_code','tipo_persona'
    ]);
    
    $fichas = $this->fichasSvc->paginateAdmin($filters);
    $fichas->getCollection()->transform(function (Ficha $f) {
        $f->signed_pdf_url = URL::temporarySignedRoute(
            'admin.reserva.pdf',
            now()->addMinutes(60),
            [
                'ficha'  => $f->id,
                'ci'     => $f->persona?->ci ?? '',
                'numero' => $f->numero_ficha,
                'fecha'  => optional($f->fecha_reserva)->format('Y-m-d') ?? (string) $f->fecha_reserva,
            ]
        );
        return $f;
    });

    $estados   = Estado::orderBy('nombre')->get();
    $servicios = Servicio::orderBy('nombre')->get();
    $usuarios  = User::orderBy('name')->get();
    
    // NUEVO: Cargar prioridades para el filtro
    $tiposPersonas = TipoPersona::orderBy('prioridad', 'asc')->get();

    $operadorMode = false; 
    $baseRouteCsv = 'admin.fichas.csv';
    $baseRoutePdf = 'admin.fichas.pdf';

    // AÑADIDO 'tiposPersonas' al compact
    return view('admin.fichas.index', compact(
        'fichas','estados','servicios','usuarios','operadorMode', 
        'baseRouteCsv', 'baseRoutePdf', 'tiposPersonas'
    ));
}
    // === ADMIN: exportación CSV con los mismos filtros del índice ===
    public function exportCsv(Request $request)
    {
        $request->validate([
            'fecha_desde'  => ['nullable','date'],
            'fecha_hasta'  => ['nullable','date','after_or_equal:fecha_desde'],
            'estado_id'    => ['nullable','exists:estados,id'],
            'servicio_id'  => ['nullable','exists:servicios,id'],
            'atendido_por' => ['nullable','exists:users,id'],
            'ci'           => ['nullable','string','max:30'],
        ]);

        $rows = $this->fichasSvc->rowsForCsv(
            $request->only(['fecha_desde','fecha_hasta','estado_id','servicio_id','atendido_por','ci','verify_code'])
        );

        return CsvExporter::stream(
        $this->mapToCsvRows($rows),
        [
            'Fecha',
            '# Ficha',
            'Servicio',
            'Estado',
            'CI',
            'Correo',
            'Fecha creación',
            'Hora creación',
            'IP',
            'Origen',
            'Nombre',
            'Atendido por',
            'Atendido en'
        ],
        'fichas.csv',
        ';'
    );
    }
    /**
 * Exportar PDF para el Administrador respetando todos los filtros
 */
public function exportPdfAdmin(Request $request)
{
    // 1. Construir la consulta con los mismos filtros de la tabla
    $query = Ficha::with([
    'servicio',
    'estado',
    'persona.tipoDocumento',
    'tipoPersona',
    'atendidoPor'
])
        ->when($request->fecha_desde, fn($q) => $q->whereDate('fecha_reserva', '>=', $request->fecha_desde))
        ->when($request->fecha_hasta, fn($q) => $q->whereDate('fecha_reserva', '<=', $request->fecha_hasta))
        ->when($request->estado_id, fn($q) => $q->where('estado_id', $request->estado_id))
        ->when($request->servicio_id, fn($q) => $q->where('servicio_id', $request->servicio_id))
        ->when($request->tipo_persona, fn($q) => $q->where('tipo_persona', $request->tipo_persona))
        ->when($request->atendido_por, fn($q) => $q->where('atendido_por', $request->atendido_por))
        ->when($request->ci, function($q, $ci) {
            $q->whereHas('persona', fn($p) => $p->where('ci', 'like', "%$ci%"));
        })
        ->when($request->verify_code, fn($q) => $q->where('verify_code', $request->verify_code))
        ->orderBy('fecha_reserva', 'asc');

    $fichas = $query->get();

    // 2. Cargar la vista del PDF
    $sucursal = (auth()->user()?->sucursal_id)
        ? (Sucursal::find(auth()->user()->sucursal_id) ?? Sucursal::porDefecto())
        : Sucursal::porDefecto();

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.fichas.pdf_reporte', [
        'fichas'   => $fichas,
        'sucursal' => $sucursal,
        'operador' => 'REPORTE GLOBAL - ADMINISTRACIÓN',
        'fecha'    => now()->format('d/m/Y'),
        'titulo'   => 'REPORTE GENERAL DE GESTIÓN DE FICHAS'
    ]);

    // 3. Configurar papel horizontal para que entren todas las columnas
    return $pdf->setPaper('letter', 'landscape')->download('reporte_fichas_admin.pdf');
}

    public function indexOperador(Request $request)
    {
        $ciRaw = trim((string)$request->query('ci', ''));
        $ciExtRaw = strtoupper(trim((string)$request->query('ci_ext', '')));
        $hoy = Carbon::today()->toDateString();
        $user = auth()->user();

        // 1. CACHEO DE ESTADOS (Evita consultas N+1 y repetitivas)
        $estadoIds = Cache::remember('estados_map', 3600, function() {
            return Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id', 'n');
        });

        $idPendiente = (int)($estadoIds['pendiente'] ?? 0);
        $idAtendido  = (int)($estadoIds['atendido'] ?? 0);
        $idCancelado = (int)($estadoIds['cancelado'] ?? 0);

        // 2. KPIs OPTIMIZADOS (Consultas directas y rápidas)
        $esperandoTotal = Ficha::whereDate('fecha_reserva', $hoy)
            ->where('estado_id', $idPendiente)
            ->count();

        // CAMBIO: Contar Prioritarios que TÚ ya atendiste hoy
        $prioritariosEspera = Ficha::whereDate('fecha_reserva', $hoy)
            ->where('atendido_por', $user->id)             // Solo los que atendiste tú
            ->whereIn('estado_id', [$idAtendido, $idCancelado]) // Que ya están finalizados
            ->where('tipo_persona', '!=', 'G')             // Que NO sean Generales (incluye A, M, D, P)
            ->count();

        $misAtendidosHoy = Ficha::whereDate('fecha_reserva', $hoy)
            ->where('atendido_por', $user->id)
            ->whereIn('estado_id', [$idAtendido, $idCancelado])
            ->count();

        // 3. CONSULTA PRINCIPAL CON PAGINACIÓN Y SELECCIÓN DE COLUMNAS
        // Traemos solo lo necesario para que la memoria no sufra con 1,000 registros
        $query = Ficha::with([
            'persona:id,nombre,apellido_paterno,apellido_materno,ci,ci_ext,email', 
            'estado:id,nombre', 
            'servicio:id,nombre',
            'operadorAsignado:id,name'
        ])->whereDate('fecha_reserva', $hoy);

        // Filtro por CI si existe búsqueda
        if ($ciRaw !== '') {
            $query->whereHas('persona', function($q) use ($ciRaw, $ciExtRaw) {
                $q->where('ci', 'like', $ciRaw . '%');
                if ($ciExtRaw !== '') {
                    $q->where('ci_ext', 'like', $ciExtRaw . '%');
                }
            });
        }

        $fichas = $query->orderByRaw("CASE WHEN estado_id = $idPendiente THEN 1 ELSE 2 END") 
            ->orderByRaw("CASE 
                WHEN tipo_persona = 'M' THEN 1 
                WHEN tipo_persona = 'D' THEN 2 
                WHEN tipo_persona = 'A' THEN 3 
                ELSE 4 END")
            ->orderBy('numero_ficha', 'asc')
            ->paginate(50) // <--- CLAVE PARA 1,000 FICHAS
            ->appends($request->all());

        $estados = Estado::orderBy('nombre')->get();

        return view('dashboard.operador', [
            'fichas'             => $fichas,
            'estados'            => $estados,
            'ci'                 => $ciRaw,
            'ci_ext'             => $ciExtRaw,
            'hoy'                => Carbon::today()->format('d/m/Y'),
            'esperandoTotal'     => $esperandoTotal,
            'prioritariosEspera' => $prioritariosEspera,
            'misAtendidosHoy'    => $misAtendidosHoy,
            'idPendiente'        => $idPendiente
        ]);
    }

public function atenderSiguiente(Request $request)
{
    $hoy  = \Carbon\Carbon::today()->toDateString();
    $user = auth()->user();

    $sucursal = ($user && $user->sucursal_id)
        ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
        : Sucursal::porDefecto();

    $ratioPreferencial = max(1, (int) ($sucursal->ratio_preferencial ?? 2));
    $cacheKeyContador  = "contador_atencion_prioridad:sucursal:{$sucursal->id}";

    $estadoIds   = Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id', 'n');
    $idPendiente = (int) ($estadoIds['pendiente'] ?? 0);
    $idRevision  = (int) ($estadoIds['revisión'] ?? ($estadoIds['revision'] ?? 0));

    $ficha = DB::transaction(function () use ($hoy, $user, $sucursal, $ratioPreferencial, $cacheKeyContador, $idPendiente, $idRevision) {
        $contadorPrioridad = (int) Cache::get($cacheKeyContador, 0);
        $tocaGeneral       = ($contadorPrioridad >= $ratioPreferencial);
        $seleccionada      = null;

        $baseQuery = fn () => Ficha::with(['persona.tipoDocumento', 'tipoPersona'])
            ->join('tipos_personas', 'fichas.tipo_persona', '=', 'tipos_personas.sigla')
            ->select('fichas.*')
            ->where('fichas.sucursal_id', $sucursal->id)
            ->where('fichas.fecha_reserva', $hoy)
            ->where('fichas.estado_id', $idPendiente)
            ->whereNull('fichas.operador_asignado_id')
            ->where('tipos_personas.activo', true);

        if ($tocaGeneral) {
            $seleccionada = $baseQuery()
                ->where('tipos_personas.prioridad', '>=', 10)
                ->orderBy('fichas.numero_ficha', 'asc')
                ->lockForUpdate()
                ->first();

            if ($seleccionada) {
                Cache::put($cacheKeyContador, 0, 1440);
            }
        }

        if (! $seleccionada) {
            $seleccionada = $baseQuery()
                ->where('tipos_personas.prioridad', '<', 10)
                ->orderBy('tipos_personas.prioridad', 'asc')
                ->orderBy('fichas.numero_ficha', 'asc')
                ->lockForUpdate()
                ->first();

            if ($seleccionada) {
                Cache::put($cacheKeyContador, $contadorPrioridad + 1, 1440);
            } else {
                $seleccionada = $baseQuery()
                    ->orderBy('fichas.numero_ficha', 'asc')
                    ->lockForUpdate()
                    ->first();

                if ($seleccionada) {
                    Cache::put($cacheKeyContador, 0, 1440);
                }
            }
        }

        if (! $seleccionada) {
            return null;
        }

        $seleccionada->estado_id            = $idRevision;
        $seleccionada->operador_asignado_id = $user->id;
        $seleccionada->atendido_por         = $user->id;
        $seleccionada->atendido_en          = now();
        $seleccionada->save();

        return $seleccionada;
    });

    if (! $ficha) {
        return response()->json(['ok' => false, 'message' => 'No hay más fichas pendientes de categorías activas.'], 200);
    }

    event(new \App\Events\FichaEstadoCambiado($ficha));

    $ciCompleto = $ficha->persona->ci ?? '';
    if (! empty($ficha->persona->ci_ext)) {
        $ciCompleto .= ' - ' . $ficha->persona->ci_ext;
    }

    $sigla = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';

    return response()->json([
        'ok'                => true,
        'ficha_id'          => $ficha->id,
        'tipo_documento'    => $ficha->persona->tipoDocumento->sigla ?? 'CI',
        'persona_nombre'    => trim(($ficha->persona->nombre ?? '') . ' ' . ($ficha->persona->apellido_paterno ?? '') . ' ' . ($ficha->persona->apellido_materno ?? '')),
        'persona_ci'        => $ciCompleto,
        'verify_code'       => $ficha->verify_code,
        'codigo_apostilla'  => $ficha->codigo_apostilla,
        'estado_id'         => $ficha->estado_id,
        'num_ficha_display' => $ficha->codigo_completo ?? ($sigla . '-' . $ficha->numero_ficha),
        'fecha_reserva'     => \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y'),
        'message'           => 'Ficha asignada correctamente.',
    ]);
}
/**
 * OPERADOR: Exportar CSV desde el módulo de FILTROS (Atendidos + Cancelados + Pendientes)
 */
public function exportCsvOperador(Request $request)
{
    try {
        // 1. Recolectamos los filtros de la interfaz
        $filters = $request->only(['estado_id', 'servicio_id', 'ci', 'verify_code', 'tipo_persona']);
        
        // 2. Obtenemos TODOS los registros de hoy usando tu Service
        // Incluye Atendidos, Cancelados y Pendientes según los filtros activos
        $rowsModel = $this->fichasSvc->rowsForCsvOperadorHoy($filters);

        // 3. Formateamos las filas para CsvExporter (Elimina el error Array callback)
        $rows = $rowsModel->map(function ($r) {
            return function ($safe) use ($r) {
                $fecha = optional($r->fecha_reserva)->format('d/m/Y') ?? $r->created_at->format('d/m/Y');

                // Lógica de Ficha (M1, A2, D3 o solo número)
                $letra = in_array($r->tipo_persona, ['M', 'D', 'A']) ? $r->tipo_persona : '';
                $fichaValor = $r->numero_ficha . $letra;

                // CI con extensión
                $ci = (string)($r->persona->ci ?? '');
                if ($r->persona?->ci_ext) { $ci .= ' - ' . $r->persona->ci_ext; }

                $nombre = trim(($r->persona->nombre ?? '') . ' ' . ($r->persona->apellido_paterno ?? ''));
                
                // Quién gestionó la ficha (Atendido por o Asignado a)
                $atendidoPor = $r->atendidoPor?->name ?? ($r->operadorAsignado?->name ?? 'SIN ASIGNAR');

                return [
                    $safe($fecha),
                    $safe($fichaValor),
                    $safe(optional($r->servicio)->nombre ?? 'N/A'),
                    $safe(mb_strtoupper(optional($r->estado)->nombre ?? 'Pendiente')),
                    $safe($ci),
                    $safe($r->persona->email ?? ''),
                    $safe(optional($r->created_at)->format('d/m/Y')),
                    $safe(optional($r->created_at)->format('H:i:s')),
                    $safe($r->ip_address ?? ''),
                    $safe($r->created_from ?? ''),
                    $safe($nombre),
                    $safe($atendidoPor),
                    $safe(optional($r->atendido_en)->format('H:i') ?? '—'),
                ];
            };
        });

        return CsvExporter::stream(
            $rows,
            [
                'Fecha',
                '# Ficha',
                'Servicio',
                'Estado',
                'CI',
                'Correo',
                'Fecha creación',
                'Hora creación',
                'IP',
                'Origen',
                'Nombre',
                'Atendido por',
                'Atendido en'
            ],
            'gestion_completa_' . date('His') . '.csv',
            ';'
        );

    } catch (\Throwable $e) {
        Log::error('Error en FichaController@exportCsvOperador', [
            'exception' => $e::class,
            'message'   => $e->getMessage(),
        ]);

        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => 'No fue posible generar el reporte CSV.'], 500)
            : back()->with('error', 'No fue posible generar el reporte CSV.');
    }
}   

/**
 * OPERADOR: Exportar PDF desde el módulo de FILTROS (Atendidos + Cancelados + Pendientes)
 */
public function exportPdfOperador(Request $request)
{
    try {
        $filters = $request->only(['estado_id', 'servicio_id', 'ci', 'verify_code', 'tipo_persona']);
        
        // Obtenemos los mismos registros que el CSV para que los archivos coincidan
        $fichas = $this->fichasSvc->rowsForCsvOperadorHoy($filters);

        $sucursal = (auth()->user()?->sucursal_id)
            ? (Sucursal::find(auth()->user()->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.fichas.pdf_reporte', [
            'fichas'   => $fichas,
            'sucursal' => $sucursal,
            'operador' => auth()->user()->name,
            'fecha'    => now()->format('d/m/Y'),
            'titulo'   => 'REPORTE DE GESTIÓN TOTAL (HOY)'
        ]);

        $pdf->setPaper('letter', 'portrait');
        return $pdf->download('gestion_completa_' . date('His') . '.pdf');

    } catch (\Throwable $e) {
        Log::error('Error en FichaController@exportPdfOperador', [
            'exception' => $e::class,
            'message'   => $e->getMessage(),
        ]);

        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => 'No fue posible generar el reporte PDF.'], 500)
            : back()->with('error', 'No fue posible generar el reporte PDF.');
    }
}
public function edit(Ficha $ficha)
    {
        if (auth()->user()->hasRole('Operador') &&
            !Carbon::parse($ficha->fecha_reserva)->isToday()) {
            abort(403, 'Solo puedes editar fichas del día de hoy.');
        }

        $estados = Estado::orderBy('nombre')->get();
        return view('fichas.edit', compact('ficha','estados'));
    }

    public function update(Request $request, Ficha $ficha)
    {
        // 1. Restricción de fecha para Operador
        if (auth()->user()->hasRole('Operador') && !Carbon::parse($ficha->fecha_reserva)->isToday()) {
            abort(403, 'Solo puedes editar fichas del día de hoy.');
        }

        $request->validate([
            'estado_id' => ['required', Rule::exists('estados', 'id')],
        ]);

        // 2. Mapa de IDs y variables de entorno
        $estadoIds = Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id', 'n');
        $idPendiente = (int)($estadoIds['pendiente'] ?? 0);
        $idRevision  = (int)($estadoIds['revisión'] ?? ($estadoIds['revision'] ?? 0));
        $idAtendido  = (int)($estadoIds['atendido'] ?? 0);
        $idCancelado = (int)($estadoIds['cancelado'] ?? 0);

        $user = auth()->user();
        $isOperador = $user->hasRole('Operador');
        $current = (int)$ficha->estado_id;
        $next = (int)$request->estado_id;

        // ==========================================
        // NUEVA LÓGICA DE ASIGNACIÓN Y BLOQUEO
        // ==========================================
        if ($isOperador) {
            // A. Si la ficha ya tiene un dueño y NO soy yo, BLOQUEAR
            if ($ficha->operador_asignado_id && $ficha->operador_asignado_id !== $user->id) {
                $msg = 'Esta ficha ya está siendo atendida por otro operador.';
                return ($request->expectsJson() || $request->ajax())
                    ? response()->json(['ok' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }

            // B. Si la paso a REVISIÓN, me la asigno como dueño
            if ($current === $idPendiente && $next === $idRevision) {
                $ficha->operador_asignado_id = $user->id;
            }

            // C. Validaciones de flujo (tus reglas originales MODIFICADAS)
            if ($current === $idAtendido) {
                $msg = 'La ficha ya fue atendida y no se puede modificar.';
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }
            if ($current === $idCancelado) {
                $msg = 'La ficha ya fue cancelada y no se puede modificar.';
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            $allowed = [];
            // --- INICIO DE LA MODIFICACIÓN ---
            if ($current === $idPendiente) {
                // Ahora permitimos pasar a Revisión, Atendido o Cancelado desde Pendiente
                $allowed = [$idRevision, $idAtendido, $idCancelado];
            } elseif ($current === $idRevision) {
                $allowed = [$idAtendido, $idCancelado];
            }
            // --- FIN DE LA MODIFICACIÓN ---

            if (!in_array($next, $allowed, true)) {
                $msg = 'Transición no permitida para Operador.';
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }
        }

        // =========================
        // GUARDADO Y METADATOS
        // =========================
        $ficha->estado_id = $next;

        // MODIFICACIÓN: Si el estado es Revisión, Atendido o Cancelado, registramos quién lo hizo
        if ($next === $idRevision || $next === $idAtendido || $next === $idCancelado) {
            $ficha->atendido_por = $user->id;
            $ficha->atendido_en = now();
            // También aseguramos el operador_asignado_id para el flujo del sistema
            $ficha->operador_asignado_id = $user->id;
        } else if ($next === $idPendiente) {
            // Si vuelve a pendiente, limpiamos el rastro para que otro pueda tomarla
            $ficha->atendido_por = null;
            $ficha->atendido_en = null;
            $ficha->operador_asignado_id = null;
        }

        $ficha->save();
        $ficha->load('estado', 'atendidoPor', 'operadorAsignado');

        // Emitir evento para tiempo real
        event(new \App\Events\FichaEstadoCambiado($ficha));

        // Respuesta para AJAX / SweetAlert
        if ($request->expectsJson() || $request->ajax()) {
            $nombre = $ficha->estado->nombre ?? 'Pendiente';
            $n = mb_strtolower(trim($nombre), 'UTF-8');

            $badgeClass = match ($n) {
                'atendido'  => 'atendido',
                'pendiente' => 'pendiente',
                'revisión', 'revision' => 'revision',
                'observado' => 'observado',
                'cancelado' => 'cancelado',
                default     => 'pendiente',
            };

            return response()->json([
                'ok'           => true,
                'id'           => $ficha->id,
                'estado_id'    => $ficha->estado_id,
                'estado'       => $nombre,
                'badge_class'  => $badgeClass,
                'atendido_por' => $ficha->atendidoPor?->name,
                'atendido_en'  => optional($ficha->atendido_en)->format('Y-m-d H:i'),
                'asignado_a'   => $ficha->operadorAsignado?->name, // Útil para feedback visual
            ]);
        }

        return back()->with('success', 'Estado actualizado correctamente.');
    }

    public function indexOperadorAdminLike(Request $request)
{
    $request->validate([
        'estado_id'   => ['nullable','exists:estados,id'],
        'servicio_id' => ['nullable','exists:servicios,id'],
        'ci'          => ['nullable','string','max:30'],
    ]);

    $filters = $request->only(['estado_id','servicio_id','ci','verify_code', 'tipo_persona']);
    $fichas  = $this->fichasSvc->paginateOperadorHoy($filters);

    $estados   = Estado::orderBy('nombre')->get();
    $servicios = Servicio::orderBy('nombre')->get();
    $usuarios  = collect([auth()->user()]);
    
    // NUEVO: Cargar prioridades para el filtro
    $tiposPersonas = TipoPersona::orderBy('prioridad', 'asc')->get();

    $operadorMode = true; 
    $baseRouteCsv = 'operador.fichas.csv_gestion';
    $baseRoutePdf = 'operador.fichas.pdf_gestion';

    return view('admin.fichas.index', compact(
        'fichas','estados','servicios','usuarios','operadorMode', 
        'tiposPersonas', 'baseRouteCsv', 'baseRoutePdf'
    ));
}


    public function suggestCi(\Illuminate\Http\Request $request)
    {
        // 1. Convertimos la búsqueda a mayúsculas
        $q = trim(strtoupper($request->query('q', '')));
        if ($q === '') return response()->json([]);

        $ciDoc = '';
        $ext = null;

        // 2. Lógica flexible: Si tiene un guion (Ej: 1234567 - LP), separamos el documento de la extensión
        if (str_contains($q, '-')) {
            $partes = explode('-', $q);
            $ciDoc = preg_replace('/[^A-Z0-9]/', '', $partes[0]);
            $ext = preg_replace('/[^A-Z0-9]/', '', $partes[1] ?? '');
        } else {
            // Si no hay guion, tomamos todo como documento (quitando espacios u otros símbolos raros)
            $ciDoc = preg_replace('/[^A-Z0-9]/', '', $q);
        }

        if ($ciDoc === '') return response()->json([]);

        // 3. Buscamos coincidencias que EMPIECEN con lo que el operador está escribiendo
        $builder = \App\Models\Ficha::query()->with(['persona'])
            ->whereHas('persona', fn($qb) => $qb->where('ci', 'like', $ciDoc . '%'))
            ->orderBy('numero_ficha')
            ->limit(8);

        // Modo operador => solo busca fichas de hoy
        $onlyToday = $request->boolean('today', auth()->user()->hasRole('Operador'));
        if ($onlyToday) {
            $builder->whereDate('fecha_reserva', now()->toDateString());
        }

        // Si el operador escribió una extensión, filtramos por ella también
        if ($ext) {
            $builder->whereHas('persona', fn($qb) => $qb->where('ci_ext', 'like', $ext . '%'));
        }

        // 4. Formateamos la respuesta para el autocompletado del Frontend
        $out = $builder->get()->map(function($f){
            $p = $f->persona;
            return [
              'id'    => $f->id,
              'ci'    => (string)($p->ci ?? ''),
              'ext'   => (string)($p->ci_ext ?? ''),
              'label' => $p->ci . ($p->ci_ext ? ' - ' . $p->ci_ext : '') . ' — ' .
                        trim(($p->nombre ?? '') . ' ' . ($p->apellido_paterno ?? '') . ' ' . ($p->apellido_materno ?? '')),
            ];
        });

        return response()->json($out);
    }

    // ==========================================
    // REPORTE GERENCIAL (PDF) - CORREGIDO
    // ==========================================

    // 1. ADMIN: Ve TODO (Pasamos null en el ID)
    public function exportPdfGerencialAdmin(Request $request)
    {
        $desde = $request->input('fecha_desde') ?: now()->toDateString();
        $hasta = $request->input('fecha_hasta') ?: now()->toDateString();
        
        // El Admin ve todo global (null)
        return $this->generarPdfGerencial($request, $desde, $hasta, 'ADMINISTRACIÓN (GLOBAL)', null);
    }

    // 2. OPERADOR: Ve SOLO LO SUYO (Pasamos su ID)
    public function exportPdfGerencialOperador(Request $request)
    {
        $hoy = now()->toDateString();
        $user = auth()->user();

        // El Operador ve solo lo que él atendió (Filtro por ID)
        return $this->generarPdfGerencial($request, $hoy, $hoy, $user->name, $user->id);
    }

private function generarPdfGerencial(Request $request, $desde, $hasta, $operadorNombre, $usuarioId = null)
    {
        try {
            // 1. TRAEMOS TODO LO DEL DÍA (Global)
            $query = Ficha::query()
                ->whereDate('fecha_reserva', '>=', $desde)
                ->whereDate('fecha_reserva', '<=', $hasta);

            // Filtros opcionales (si se aplican, afectan a ambos conteos)
            if ($request->filled('servicio_id')) $query->where('servicio_id', $request->servicio_id);
            if ($request->filled('tipo_persona')) $query->where('tipo_persona', $request->tipo_persona);

            $todasLasFichas = $query->with('tipoPersona', 'estado')->get();

            // 2. CALCULAMOS EL TOTAL GLOBAL (Ej: 5)
            $globalRegistradas = $todasLasFichas->count();

            // 3. SEPARAMOS LAS FICHAS DEL REPORTE (Personal o Admin)
            if ($usuarioId) {
                // Si es Operador, filtramos de la colección las que son suyas
                $misFichas = $todasLasFichas->where('atendido_por', $usuarioId);
            } else {
                // Si es Admin, "mis fichas" son todas
                $misFichas = $todasLasFichas;
            }

            // --- CÁLCULOS (Basados en $misFichas - Ej: 1) ---
            // "Registradas" para el operador son las que él tocó (Atendidas + Canceladas + Revisión)
            // O si prefieres mostrar solo las atendidas en el cuadro grande.
            // Para mantener coherencia, contaremos cuántas gestionó él.
            $totalGestionadasUsuario = $misFichas->count();
            
            $totalAtendidas   = $misFichas->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Atendido') !== false)->count();
            $totalPendientes  = $misFichas->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Pendiente') !== false)->count(); // Para operador será 0 usualmente
            $totalRevision    = $misFichas->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Revisi') !== false)->count();
            $totalCanceladas  = $misFichas->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Cancelado') !== false)->count();

            $eficiencia = $totalGestionadasUsuario > 0 ? round(($totalAtendidas / $totalGestionadasUsuario) * 100, 1) : 0;

            // --- DATOS TABLAS (Solo mostramos el detalle de lo que hizo el usuario) ---
            $distribucion = $misFichas->groupBy('tipoPersona.nombre')->map->count();
            
            $tablaResumen = $misFichas->groupBy(fn($f) => $f->fecha_reserva->format('Y-m-d'))
                ->map(function ($dia) {
                    return [
                        'pendientes' => $dia->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Pendiente') !== false)->count(),
                        'revision'   => $dia->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Revisi') !== false)->count(),
                        'atendidas'  => $dia->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Atendido') !== false)->count(),
                        'canceladas' => $dia->filter(fn($f) => stripos($f->estado->nombre ?? '', 'Cancelado') !== false)->count(),
                        'total'      => $dia->count(),
                    ];
                });

            $sucursal = (auth()->user()?->sucursal_id)
                ? (Sucursal::find(auth()->user()->sucursal_id) ?? Sucursal::porDefecto())
                : Sucursal::porDefecto();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.fichas.pdf_gerencial', [
                'sucursal'          => $sucursal,
                'rango'             => ($desde === $hasta) ? \Carbon\Carbon::parse($desde)->format('d/m/Y') : "$desde al $hasta",
                'operador'         => $operadorNombre,
                'fecha_emision'    => now()->format('d/m/Y H:i'),
                
                // NUEVO DATO GLOBAL
                'globalRegistradas' => $globalRegistradas, // Ej: 5
                
                // DATOS DEL USUARIO
                'totalRegistradas' => $totalGestionadasUsuario, // Ej: 1 (Sus gestionadas)
                'totalAtendidas'   => $totalAtendidas,
                'totalPendientes'  => $totalPendientes,
                'totalRevision'    => $totalRevision,
                'eficiencia'       => $eficiencia,
                'distribucion'     => $distribucion,
                'tablaResumen'     => $tablaResumen
            ]);

            return $pdf->setPaper('letter', 'portrait')->download('reporte_gestion_' . date('His') . '.pdf');

        } catch (\Throwable $e) {
            Log::error('Error en FichaController@generarPdfGerencial', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'No fue posible generar el reporte gerencial.'], 500)
                : back()->with('error', 'No fue posible generar el reporte gerencial.');
        }
    }

    public function pollingLocal(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'desde' => ['nullable', 'date'],
        ]);
        // 1. Tomamos la hora de la última consulta
        $desde = $request->query('desde', now()->subSeconds(35)->toDateTimeString());
        
        // MEJORA 1: Restamos 2 segundos para crear un "traslape" y no perder fichas en el mismo milisegundo
        $desdeSeguro = \Carbon\Carbon::parse($desde)->subSeconds(2)->toDateTimeString();

        // 2. Buscar las fichas NUEVAS
        $nuevas = \App\Models\Ficha::with(['persona.tipoDocumento', 'tipoPersona', 'estado'])
            ->where('created_at', '>=', $desdeSeguro)
            ->whereDate('fecha_reserva', today())
            ->get()
            ->map(function ($ficha) {
                return [
                    'id' => $ficha->id,
                    // MEJORA 2: Usamos ?-> para que no explote si tipoPersona es nulo
                    'codigo_completo' => $ficha->codigo_completo ?? (($ficha->tipoPersona?->sigla ?? $ficha->tipo_persona ?? 'G') . '-' . $ficha->numero_ficha),
                    'nombre' => trim(($ficha->persona->nombre ?? '').' '.($ficha->persona->apellido_paterno ?? '').' '.($ficha->persona->apellido_materno ?? '')),
                    'tipo_documento' => $ficha->persona->tipoDocumento?->sigla ?? 'CI',
                    'ci' => $ficha->persona->ci ?? '',
                    'ci_ext' => $ficha->persona->ci_ext ?? '', 
                    'fecha' => \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y'),
                    'prioridad' => $ficha->tipoPersona?->prioridad ?? 99,
                    'color_badge' => $ficha->tipoPersona?->color_badge ?? '#fef3c7',
                    'codigo_apostilla' => $ficha->codigo_apostilla,
                    'verify_code' => $ficha->verify_code,
                    'estado_id' => $ficha->estado_id,
                ];
            });

        // 3. Buscar las fichas ACTUALIZADAS
        $actualizadas = \App\Models\Ficha::with(['estado', 'operadorAsignado', 'tipoPersona'])
            ->where('updated_at', '>=', $desdeSeguro)
            //->where('created_at', '<', $desdeSeguro) 
            ->whereDate('fecha_reserva', today())
            ->get()
            ->map(function ($ficha) {
                $nombre_estado = mb_strtolower(trim($ficha->estado->nombre ?? 'pendiente'), 'UTF-8');
                $badge = match ($nombre_estado) {
                    'atendido'  => 'atendido',
                    'revisión', 'revision' => 'revision',
                    'cancelado' => 'cancelado',
                    default     => 'pendiente',
                };

                return [
                    'id' => $ficha->id,
                    'estado' => $ficha->estado->nombre ?? '',
                    'estado_id' => $ficha->estado_id,
                    'operador_asignado_id' => $ficha->operador_asignado_id,
                    'asignado_a' => $ficha->operadorAsignado?->name ?? '',
                    // MEJORA 3: Operador seguro ?->
                    'es_preferencial' => ($ficha->tipoPersona?->prioridad ?? 99) < 5,
                    'badge_class' => $badge
                ];
            });

        return response()->json([
            // Mandamos la hora exacta del servidor para sincronizar
            'timestamp_actual' => now()->toDateTimeString(),
            'nuevas' => $nuevas,
            'actualizadas' => $actualizadas
        ]);
    }
    
}