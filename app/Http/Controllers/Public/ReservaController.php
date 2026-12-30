<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\CorreoNoCoincideException;
use App\Exceptions\CupoNoDisponibleException;
use App\Exceptions\PreReservaExistenteException;
use App\Exceptions\UsuarioBloqueoTemporalException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePreReservaRequest;
use App\Models\Bloqueo;
use App\Models\Capacidad;
use App\Models\Configuracion;
use App\Models\Estado;
use App\Models\EstadoPreReserva;
use App\Models\Ficha;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use App\Models\TipoPersona;
use App\Services\DayPolicy;
use App\Services\PreReservaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public function __construct(
        private PreReservaService $preReservaService,
        private DayPolicy $dayPolicy
    ) {}

    public function index(Request $request): View
    {
        $datosSweet = $request->session()->pull('datosSweet');

        $request->session()->forget([
            'numeroFicha', 'servicio', 'fecha', 'nombre', 'ci', 'ci_numero',
            'success',
        ]);

        $sucursales = Sucursal::activas()
            ->orderBy('id', 'asc')
            ->get([
                'id',
                'codigo',
                'nombre',
                'departamento',
                'direccion',
                'timezone',
                'hora_apertura_reserva',
                'hora_cierre_reserva',
                'dias_habiles_visibles',
            ]);

        $sucursal = $sucursales->firstWhere('codigo', Sucursal::CODIGO_DEFAULT)
            ?? $sucursales->first()
            ?? Sucursal::porDefecto();

        $servicios = Servicio::activos()
            ->orderBy('nombre', 'asc')
            ->get([
                'id',
                'nombre',
                'codigo',
                'descripcion',
                'requiere_codigo_externo',
                'vigencia_codigo_horas',
                'hora_limite_codigo',
                'codigo_min_len',
                'codigo_max_len',
                'minutos_por_ficha',
                'dias_entrega',
            ]);

        $tiposPersonas = TipoPersona::where('activo', true)
            ->orderBy('prioridad', 'asc')
            ->get(['id', 'nombre', 'sigla', 'prioridad']);

        $tiposDocumentos = TipoDocumento::where('activo', true)
            ->orderBy('id', 'asc')
            ->get(['id', 'nombre', 'sigla']);

        return view('reserva.index', [
            'sucursal'        => $sucursal,
            'sucursales'      => $sucursales,
            'servicios'       => $servicios,
            'tiposPersonas'   => $tiposPersonas,
            'tiposDocumentos' => $tiposDocumentos,
            'datosSweet'      => $datosSweet,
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
            PreReservaExistenteException |
            CupoNoDisponibleException |
            UsuarioBloqueoTemporalException |
            CorreoNoCoincideException $e
        ) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Error en Public\\ReservaController@store', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
                'ip'        => $request->ip(),
            ]);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Ocurrió un inconveniente al procesar su solicitud. Por favor, inténtelo nuevamente.'
                );
        }
    }

    /**
     * Pre-chequeo ligero y de solo lectura del código de apostilla/externo para el Paso 1.
     * Devuelve estrictamente { disponible: true } o { disponible: false, codigo: "APOSTILLA_EN_USO", message }.
     */
    public function verificarCodigoApostilla(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codigo_apostilla' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        $bloqueo = $this->preReservaService->verificarCodigoApostilla((string) $validated['codigo_apostilla']);

        if ($bloqueo !== null) {
            return response()->json([
                'disponible' => false,
                'codigo'     => $bloqueo['codigo'],
                'message'    => $bloqueo['message'],
            ], 200);
        }

        return response()->json([
            'disponible' => true,
        ], 200);
    }

    /**
     * Pre-chequeo ligero y de solo lectura para el Paso 3 del wizard.
     * Devuelve estrictamente { disponible: true } o { disponible: false, codigo, message }.
     */
    public function verificarDocumento(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo_documento_id' => ['required', 'integer', 'exists:tipo_documentos,id'],
            'ci'                => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/'],
            'ci_ext'            => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]*$/'],
            'codigo_apostilla'  => ['nullable', 'string', 'max:50'],
            'email'             => ['nullable', 'email:rfc', 'max:150'],
        ]);

        $bloqueo = $this->preReservaService->verificarElegibilidadDocumento($validated);

        if ($bloqueo !== null) {
            return response()->json([
                'disponible' => false,
                'codigo'     => $bloqueo['codigo'],
                'message'    => $bloqueo['message'],
            ], 200);
        }

        return response()->json([
            'disponible' => true,
        ], 200);
    }

    /**
     * Pantalla pública de confirmación y descarga de ficha protegida con URL firmada temporal.
     */
    public function descarga(Request $request, Ficha $ficha): View
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'El enlace de confirmación ha expirado o no es válido.');
        }

        $ficha->load([
            'persona.tipoDocumento',
            'servicio',
            'tipoPersona',
            'sucursal',
            'estado',
        ]);

        $sucursal = $ficha->sucursal ?? Sucursal::porDefecto();

        $pdfUrl = URL::temporarySignedRoute(
            'reserva.pdf',
            now()->addMinutes(30),
            [
                'ficha'  => $ficha->id,
                'ci'     => $ficha->persona?->ci ?? '',
                'numero' => $ficha->codigo_completo,
                'fecha'  => $ficha->fecha_reserva?->format('Y-m-d'),
            ]
        );

        return view('reserva.descarga', [
            'ficha'    => $ficha,
            'sucursal' => $sucursal,
            'pdfUrl'   => $pdfUrl,
        ]);
    }

    /**
     * Devuelve disponibilidad, bloqueos, feriados, reglas del procedimiento y cupos reales por fecha.
     */
    public function estadoFechas(Request $request, $servicioId = null)
    {
        $sucursal = $request->filled('sucursal_id')
            ? (Sucursal::activas()->find((int) $request->query('sucursal_id')) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $procId        = $servicioId !== null ? (int) $servicioId : null;
        $procedimiento = $procId ? Servicio::activos()->find($procId) : null;

        $tz            = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');
        $ahoraSucursal = Carbon::now($tz);
        $hoyStr        = $ahoraSucursal->toDateString();

        [$fechasBloqueadas, $fechasDesbloqueadas] = $this->obtenerOverridesSucursal($sucursal->id, $procId);

        $feriados = Bloqueo::query()
            ->activos()
            ->where('tipo', Bloqueo::TIPO_FERIADO)
            ->where(function ($q) use ($sucursal) {
                $q->whereNull('sucursal_id')
                  ->orWhere('sucursal_id', $sucursal->id);
            })
            ->where(function ($q) use ($procId) {
                if ($procId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procId);
                }
            })
            ->get(['fecha_inicio', 'recurrente_anual', 'dia_mes'])
            ->map(function (Bloqueo $b) {
                if ($b->recurrente_anual) {
                    return $b->dia_mes ?: Carbon::parse($b->fecha_inicio)->format('m-d');
                }

                return Carbon::parse($b->fecha_inicio)->toDateString();
            })
            ->unique()
            ->values()
            ->all();

        $diasBloqueadosSemana = $this->obtenerDiasInhabilesSemana($sucursal->id, $procId);

        $config              = Configuracion::first();
        $modoReserva         = (int) ($config?->modo_reserva ?? 0);
        $diasHabilesVisibles = max(1, (int) ($sucursal->dias_habiles_visibles ?: ($config?->dias_habiles_visibles ?? 5)));

        $horizonte = $this->dayPolicy->resolverHorizonteCalendario(
            sucursalId: $sucursal->id,
            procedimientoId: $procId,
            diasHabilesVisibles: $diasHabilesVisibles
        );
        $maxFechaHorizonte = $horizonte['max_fecha_horizonte'];

        $fechaAsignadaAuto = $modoReserva === 1
            ? $this->dayPolicy->resolverSiguienteDiaHabilAutomatico($sucursal->id, $procId)
            : null;

        $horaActual = $ahoraSucursal->format('H:i:s');
        $ventanaAbierta = $horaActual >= $sucursal->hora_apertura_reserva
            && $horaActual < $sucursal->hora_cierre_reserva;

        $motivoVentanaCerrada = null;
        if (! $ventanaAbierta) {
            $motivoVentanaCerrada = $horaActual < $sucursal->hora_apertura_reserva
                ? 'Las reservas todavía no fueron habilitadas.'
                : 'El horario para reservar ya finalizó.';
        }

        [$fechasLlenas, $cuposPorFecha] = $this->calcularDisponibilidadRango(
            sucursal: $sucursal,
            servicioId: $procId,
            hoyStr: $hoyStr,
            ahoraSucursal: $ahoraSucursal,
            fechasBloqueadas: $fechasBloqueadas,
            fechasDesbloqueadas: $fechasDesbloqueadas,
            feriados: $feriados,
            diasBloqueadosSemana: $diasBloqueadosSemana,
            ventanaAbierta: $ventanaAbierta,
            motivoVentanaCerrada: $motivoVentanaCerrada,
            modoReserva: $modoReserva,
            maxFechaHorizonte: $maxFechaHorizonte,
            fechaAsignadaAuto: $fechaAsignadaAuto
        );

        return response()->json([
            'hoy'                  => $hoyStr,
            'modo_reserva'         => $modoReserva,
            'max_fecha_horizonte'  => $maxFechaHorizonte,
            'fecha_asignada_auto'  => $fechaAsignadaAuto,
            'fechasLlenas'         => $fechasLlenas,
            'fechasBloqueadas'     => (object) $fechasBloqueadas,
            'fechasDesbloqueadas'  => array_values($fechasDesbloqueadas),
            'feriados'             => $feriados,
            'diasBloqueadosSemana' => $diasBloqueadosSemana,
            'cuposPorFecha'        => (object) $cuposPorFecha,
            'sucursal'             => [
                'id'                    => $sucursal->id,
                'nombre'                => $sucursal->nombre,
                'departamento'          => $sucursal->departamento,
                'direccion'             => $sucursal->direccion,
                'hora_apertura_reserva' => substr((string) $sucursal->hora_apertura_reserva, 0, 5),
                'hora_cierre_reserva'   => substr((string) $sucursal->hora_cierre_reserva, 0, 5),
                'dias_habiles_visibles' => $diasHabilesVisibles,
                'ventana_abierta'       => $ventanaAbierta,
                'ventana_motivo'        => $motivoVentanaCerrada,
            ],
            'procedimiento'        => $procedimiento ? [
                'id'                      => $procedimiento->id,
                'nombre'                  => $procedimiento->nombre,
                'codigo'                  => $procedimiento->codigo,
                'requiere_codigo_externo' => (bool) $procedimiento->requiere_codigo_externo,
                'vigencia_codigo_horas'   => $procedimiento->vigencia_codigo_horas,
                'hora_limite_codigo'      => $procedimiento->hora_limite_codigo,
                'codigo_min_len'          => $procedimiento->codigo_min_len,
                'codigo_max_len'          => $procedimiento->codigo_max_len,
                'minutos_por_ficha'       => $procedimiento->minutos_por_ficha,
                'dias_entrega'            => $procedimiento->dias_entrega,
            ] : null,
        ]);
    }

    public function requisitosPorServicio($servicioId)
    {
        $servicio = Servicio::activos()
            ->with(['requisitos' => function ($q) {
                $q->where('requisitos.activo', 1)
                  ->orderBy('requisitos.nombre', 'asc');
            }])
            ->findOrFail($servicioId);

        return response()->json(
            $servicio->requisitos
                ->unique(fn ($r) => mb_strtolower(trim($r->nombre)))
                ->map(fn ($r) => [
                    'id'     => $r->id,
                    'nombre' => $r->nombre,
                ])
                ->values()
        );
    }

    /**
     * Descarga de comprobante PDF protegida mediante URL firmada temporal (`signed` middleware).
     */
    public function exportPDF(Request $request)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'El enlace de descarga ha expirado o no es válido.');
        }

        $validated = $request->validate([
            'ficha'  => ['nullable', 'integer'],
            'ci'     => ['required', 'string', 'regex:/^[A-Za-z0-9\-\s]+$/', 'max:30'],
            'numero' => ['nullable', 'string', 'max:20'],
            'fecha'  => ['nullable', 'date_format:Y-m-d'],
        ]);

        $ciLimpio = trim((string) $validated['ci']);
        if (str_contains($ciLimpio, '-')) {
            $partes   = explode('-', $ciLimpio);
            $ciLimpio = trim($partes[0]);
        }

        $query = Ficha::with([
            'persona.tipoDocumento',
            'servicio',
            'tipoPersona',
            'sucursal',
        ]);

        if (! empty($validated['ficha'])) {
            $ficha = $query->whereKey((int) $validated['ficha'])->first();
        } elseif (! empty($validated['fecha']) && ! empty($validated['numero'])) {
            $soloNumero = (int) preg_replace('/[^0-9]/', '', (string) $validated['numero']);
            $ficha = $query
                ->where('fecha_reserva', $validated['fecha'])
                ->where('numero_ficha', $soloNumero)
                ->latest('id')
                ->first();
        } else {
            abort(404, 'Ficha no localizada.');
        }

        $persona = $ficha?->persona;
        if (! $ficha || ! $persona || strcasecmp(trim((string) $persona->ci), $ciLimpio) !== 0) {
            abort(403, 'La información proporcionada no corresponde a la ficha solicitada.');
        }

        $sucursal         = $ficha->sucursal ?? Sucursal::porDefecto();
        $dt               = Carbon::parse($ficha->fecha_reserva)->locale('es');
        $fechaBonita      = ucfirst($dt->isoFormat('dddd')) . ', ' . $dt->isoFormat('DD [de] MMMM [de] YYYY');
        $sigla            = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';
        $codigoFichaFinal = $ficha->codigo_completo ?? ($sigla . '-' . $ficha->numero_ficha);

        $data = [
            'ficha'            => $ficha,
            'sucursal'         => $sucursal,
            'numeroFicha'      => $codigoFichaFinal,
            'servicio'         => $ficha->servicio->nombre ?? 'Trámite',
            'fecha'            => $fechaBonita,
            'hora_atencion'    => $ficha->hora_atencion ? substr((string) $ficha->hora_atencion, 0, 5) : null,
            'nombre_completo'  => trim("{$persona->nombre} {$persona->apellido_paterno} {$persona->apellido_materno}"),
            'tipo_documento'   => $persona->tipoDocumento ? $persona->tipoDocumento->nombre : 'CI',
            'ci'               => $persona->ci . ($persona->ci_ext ? " - {$persona->ci_ext}" : ''),
            'verify_code'      => $ficha->verify_code,
            'verificar_url'    => route('verificar.show', ['code' => $ficha->verify_code]),
            'codigo_apostilla' => $ficha->codigo_apostilla,
            'tipo_persona'     => $sigla,
        ];

        $pdf = Pdf::loadView('pdf.ficha', $data);

        return $pdf->download('Ficha-' . $codigoFichaFinal . '.pdf');
    }

    /**
     * @return array{0: array<string, string>, 1: array<int, string>}
     */
    private function obtenerOverridesSucursal(int $sucursalId, ?int $procedimientoId = null): array
    {
        $bloqueos = Bloqueo::query()
            ->activos()
            ->whereIn('tipo', [Bloqueo::TIPO_BLOQUEO, Bloqueo::TIPO_HABILITACION])
            ->where('recurrente_anual', false)
            ->whereNull('hora_inicio')
            ->whereNull('hora_fin')
            ->where(function ($q) use ($sucursalId) {
                $q->whereNull('sucursal_id')
                  ->orWhere('sucursal_id', $sucursalId);
            })
            ->where(function ($q) use ($procedimientoId) {
                if ($procedimientoId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procedimientoId);
                }
            })
            ->orderBy('id', 'asc')
            ->get(['tipo', 'fecha_inicio', 'fecha_fin', 'motivo']);

        $estados = [];
        foreach ($bloqueos as $b) {
            $cursor = Carbon::parse($b->fecha_inicio)->startOfDay();
            $fin    = Carbon::parse($b->fecha_fin ?: $b->fecha_inicio)->startOfDay();
            while ($cursor->lte($fin)) {
                $estados[$cursor->toDateString()] = [
                    'tipo'   => $b->tipo,
                    'motivo' => $b->motivo,
                ];
                $cursor->addDay();
            }
        }

        $cierresCapacidad = Capacidad::query()
            ->where('sucursal_id', $sucursalId)
            ->whereNotNull('fecha_especifica')
            ->where('activo', false)
            ->where(function ($q) use ($procedimientoId) {
                if ($procedimientoId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procedimientoId);
                }
            })
            ->get(['fecha_especifica']);

        foreach ($cierresCapacidad as $cierre) {
            $f = Carbon::parse($cierre->fecha_especifica)->toDateString();
            if (! isset($estados[$f])) {
                $estados[$f] = [
                    'tipo'   => Bloqueo::TIPO_BLOQUEO,
                    'motivo' => 'Fecha cerrada por configuración administrativa',
                ];
            }
        }

        $fechasBloqueadas    = [];
        $fechasDesbloqueadas = [];

        foreach ($estados as $f => $info) {
            if ($info['tipo'] === Bloqueo::TIPO_BLOQUEO) {
                $fechasBloqueadas[$f] = $info['motivo'] ?: 'Día deshabilitado por administración';
            } else {
                $fechasDesbloqueadas[] = $f;
            }
        }

        return [$fechasBloqueadas, $fechasDesbloqueadas];
    }

    /**
     * @return array<int, int>
     */
    private function obtenerDiasInhabilesSemana(int $sucursalId, ?int $procedimientoId = null): array
    {
        $semanales = Capacidad::query()
            ->where('sucursal_id', $sucursalId)
            ->whereNull('fecha_especifica')
            ->whereNotNull('dia_semana')
            ->where(function ($q) use ($procedimientoId) {
                if ($procedimientoId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procedimientoId);
                }
            })
            ->get(['procedimiento_id', 'dia_semana', 'activo']);

        if ($semanales->isEmpty()) {
            return [0, 6];
        }

        $porDia = [];
        foreach ($semanales as $cap) {
            $dow = (int) $cap->dia_semana;
            if (! isset($porDia[$dow]) || $cap->procedimiento_id !== null) {
                $porDia[$dow] = (bool) $cap->activo;
            }
        }

        $inhabiles = [];
        for ($dow = 0; $dow <= 6; $dow++) {
            if (! ($porDia[$dow] ?? false)) {
                $inhabiles[] = $dow;
            }
        }

        return $inhabiles;
    }

    /**
     * Calcula en bloque las fechas llenas y el detalle real de cupos disponibles por fecha (próximos 60 días).
     *
     * @return array{0: array<int, string>, 1: array<string, array<string, mixed>>}
     */
    private function calcularDisponibilidadRango(
        Sucursal $sucursal,
        ?int $servicioId,
        string $hoyStr,
        Carbon $ahoraSucursal,
        array $fechasBloqueadas,
        array $fechasDesbloqueadas,
        array $feriados,
        array $diasBloqueadosSemana,
        bool $ventanaAbierta = true,
        ?string $motivoVentanaCerrada = null,
        int $modoReserva = 0,
        ?string $maxFechaHorizonte = null,
        ?array $fechaAsignadaAuto = null
    ): array {
        $sucursalId = $sucursal->id;

        $capacidades = Capacidad::query()
            ->where('sucursal_id', $sucursalId)
            ->where(function ($q) use ($servicioId) {
                if ($servicioId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $servicioId);
                }
            })
            ->get();

        $semanalesPorDow = [];
        $puntualesPorDia = [];
        $usaCupoPorProc  = false;

        foreach ($capacidades as $c) {
            if ($c->procedimiento_id !== null) {
                $usaCupoPorProc = true;
            }

            if ($c->fecha_especifica !== null) {
                $f = Carbon::parse($c->fecha_especifica)->toDateString();
                if (! isset($puntualesPorDia[$f]) || $c->procedimiento_id !== null) {
                    $puntualesPorDia[$f] = $c;
                }
            } elseif ($c->dia_semana !== null) {
                $dow = (int) $c->dia_semana;
                if (! isset($semanalesPorDow[$dow]) || $c->procedimiento_id !== null) {
                    $semanalesPorDow[$dow] = $c;
                }
            }
        }

        $idsCancelados = Estado::query()
            ->whereRaw("LOWER(TRIM(nombre)) IN ('cancelado', 'anulado')")
            ->pluck('id')
            ->all();

        $fichasRaw = DB::table('fichas')
            ->select('fecha_reserva', DB::raw('COUNT(*) as total'))
            ->where('sucursal_id', $sucursalId)
            ->where('fecha_reserva', '>=', $hoyStr)
            ->when($usaCupoPorProc && $servicioId, fn ($q) => $q->where('servicio_id', $servicioId))
            ->when(! empty($idsCancelados), function ($q) use ($idsCancelados) {
                $q->where(function ($sub) use ($idsCancelados) {
                    $sub->whereNull('estado_id')
                        ->orWhereNotIn('estado_id', $idsCancelados);
                });
            })
            ->groupBy('fecha_reserva')
            ->pluck('total', 'fecha_reserva')
            ->all();

        $fichasPorFecha = [];
        foreach ($fichasRaw as $k => $tot) {
            $fichasPorFecha[Carbon::parse((string) $k)->toDateString()] = (int) $tot;
        }

        $idsPreActivos = EstadoPreReserva::query()
            ->whereIn('codigo', [EstadoPreReserva::PENDIENTE_OTP, EstadoPreReserva::OTP_VALIDADO])
            ->pluck('id')
            ->all();

        $prePorFecha = [];
        if (! empty($idsPreActivos)) {
            $preRaw = PreReserva::query()
                ->select('fecha', DB::raw('COUNT(*) as total'))
                ->where('sucursal_id', $sucursalId)
                ->where('fecha', '>=', $hoyStr)
                ->whereIn('estado_id', $idsPreActivos)
                ->where('expires_at', '>', now())
                ->when($usaCupoPorProc && $servicioId, fn ($q) => $q->where('servicio_id', $servicioId))
                ->groupBy('fecha')
                ->pluck('total', 'fecha')
                ->all();

            foreach ($preRaw as $k => $tot) {
                $prePorFecha[Carbon::parse((string) $k)->toDateString()] = (int) $tot;
            }
        }

        $desbloqueadasLookup = array_flip($fechasDesbloqueadas);
        $feriadosLookup      = array_flip($feriados);
        $dowBloqueadosLookup = array_flip($diasBloqueadosSemana);

        $fechasLlenas  = [];
        $cuposPorFecha = [];
        $diasHastaHorizonte = $maxFechaHorizonte
            ? max(0, Carbon::parse($hoyStr)->startOfDay()->diffInDays(Carbon::parse($maxFechaHorizonte)->startOfDay(), false))
            : 0;
        $horizonteDias = ($modoReserva === 0 && $maxFechaHorizonte !== null)
            ? max($diasHastaHorizonte, 30)
            : 60;
        $cursor        = Carbon::parse($hoyStr)->startOfDay();
        $horaActualStr = $ahoraSucursal->format('H:i:s');
        $fechaAutoStr  = ($modoReserva === 1 && ! empty($fechaAsignadaAuto['permitido']))
            ? (string) ($fechaAsignadaAuto['fecha'] ?? '')
            : null;

        for ($i = 0; $i <= $horizonteDias; $i++) {
            $fStr = $cursor->toDateString();
            $md   = $cursor->format('m-d');
            $dow  = $cursor->dayOfWeek;

            /** @var Capacidad|null $cap */
            $cap        = $puntualesPorDia[$fStr] ?? $semanalesPorDow[$dow] ?? null;
            $cupoMax    = $cap ? (int) $cap->cupo_maximo : 0;
            $horaInicio = $cap ? substr((string) $cap->hora_inicio, 0, 5) : '08:00';
            $horaFin    = $cap ? substr((string) $cap->hora_fin, 0, 5) : '15:30';
            $horaFinFull = $cap ? (string) $cap->hora_fin : '15:30:00';

            $ocupados    = ($fichasPorFecha[$fStr] ?? 0) + ($prePorFecha[$fStr] ?? 0);
            $disponibles = max(0, $cupoMax - $ocupados);

            $esDesbloqueado = isset($desbloqueadasLookup[$fStr]);
            $esBloqueado    = array_key_exists($fStr, $fechasBloqueadas);
            $esFeriado      = isset($feriadosLookup[$fStr]) || isset($feriadosLookup[$md]);
            $esInhabilDow   = isset($dowBloqueadosLookup[$dow]);

            $abierto = $cap !== null && ($esDesbloqueado || (
                (bool) $cap->activo && ! $esBloqueado && ! $esFeriado && ! $esInhabilDow
            ));

            $motivo = null;

            if (! $ventanaAbierta) {
                $abierto = false;
                $motivo  = $motivoVentanaCerrada;
            } elseif ($fStr === $hoyStr && $horaActualStr >= $horaFinFull) {
                $abierto = false;
                $motivo  = 'El horario para reservar ya finalizó.';
            }

            if ($cupoMax > 0 && $ocupados >= $cupoMax) {
                $fechasLlenas[] = $fStr;
                $abierto        = false;
                $motivo         = $motivo ?? 'No existen cupos disponibles.';
            }

            // En Modo Calendario (modo_reserva = 0), restringir al horizonte de días hábiles visibles
            if ($modoReserva === 0 && $maxFechaHorizonte !== null && $fStr > $maxFechaHorizonte) {
                $abierto = false;
                $motivo  = $motivo ?? 'Fuera del horizonte de reserva habilitado.';
            }

            // En Modo Siguiente Día Hábil Automático (modo_reserva = 1), solo la fecha asignada por servidor está abierta
            if ($modoReserva === 1) {
                if ($fechaAutoStr !== null && $fStr === $fechaAutoStr) {
                    $abierto = true;
                    $motivo  = null;
                } else {
                    $abierto = false;
                    $motivo  = $motivo ?? ($fechaAsignadaAuto['motivo'] ?? 'En este modo la fecha se asigna automáticamente.');
                }
            }

            $cuposPorFecha[$fStr] = [
                'abierto'           => $abierto,
                'motivo'            => $motivo,
                'cupos_disponibles' => $abierto ? $disponibles : 0,
                'cupo_maximo'       => $cupoMax,
                'hora_inicio'       => $horaInicio,
                'hora_fin'          => $horaFin,
            ];

            $cursor->addDay();
        }

        // También marcar fechas llenas más allá de 60 días si existieran reservas futuras
        $fechasConReservas = array_unique(array_merge(array_keys($fichasPorFecha), array_keys($prePorFecha)));
        foreach ($fechasConReservas as $fStr) {
            if (isset($cuposPorFecha[$fStr])) {
                continue;
            }
            $dow     = Carbon::parse($fStr)->dayOfWeek;
            $cap     = $puntualesPorDia[$fStr] ?? $semanalesPorDow[$dow] ?? null;
            $cupoMax = $cap ? (int) $cap->cupo_maximo : 150;
            $ocup    = ($fichasPorFecha[$fStr] ?? 0) + ($prePorFecha[$fStr] ?? 0);
            if ($ocup >= $cupoMax) {
                $fechasLlenas[] = $fStr;
            }
        }

        return [array_values(array_unique($fechasLlenas)), $cuposPorFecha];
    }
}
