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
use App\Models\Estado;
use App\Models\EstadoPreReserva;
use App\Models\Ficha;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use App\Models\TipoPersona;
use App\Services\PreReservaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            'success', 'error',
        ]);

        $sucursal = Sucursal::porDefecto();

        [$diasBloqueados, $diasDesbloqueadosArray] = $this->obtenerOverridesSucursal($sucursal->id);

        $servicios = Servicio::activos()
            ->orderBy('nombre')
            ->get([
                'id',
                'nombre',
                'codigo',
                'requiere_codigo_externo',
                'vigencia_codigo_horas',
                'codigo_min_len',
                'codigo_max_len',
            ]);

        $diasBloqueadosSemana = $this->obtenerDiasInhabilesSemana($sucursal->id);

        $tiposPersonas = TipoPersona::where('activo', true)
            ->orderBy('prioridad', 'asc')
            ->get(['id', 'nombre', 'sigla', 'prioridad']);

        $tiposDocumentos = TipoDocumento::where('activo', true)
            ->get(['id', 'nombre', 'sigla']);

        $servicioId   = $servicios->first()->id ?? null;
        $fechasLlenas = $servicioId ? $this->calcularFechasLlenas((int) $servicioId, $sucursal->id) : [];

        return view('reserva.index', [
            'servicios'            => $servicios,
            'tiposPersonas'        => $tiposPersonas,
            'tiposDocumentos'      => $tiposDocumentos,
            'datosSweet'           => $datosSweet,
            'diasBloqueados'       => (object) $diasBloqueados,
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

    public function estadoFechas($servicioId = null)
    {
        $sucursal = Sucursal::porDefecto();
        $procId   = $servicioId !== null ? (int) $servicioId : null;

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

        $fechasLlenas = $this->calcularFechasLlenas($procId, $sucursal->id);

        return response()->json([
            'fechasLlenas'         => $fechasLlenas,
            'fechasBloqueadas'     => (object) $fechasBloqueadas,
            'fechasDesbloqueadas'  => array_values($fechasDesbloqueadas),
            'feriados'             => $feriados,
            'diasBloqueadosSemana' => $this->obtenerDiasInhabilesSemana($sucursal->id, $procId),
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

        $dt          = Carbon::parse($ficha->fecha_reserva)->locale('es');
        $fechaBonita = ucfirst($dt->isoFormat('dddd')) . ', ' . $dt->isoFormat('DD [de] MMMM [de] YYYY');

        $sigla            = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';
        $codigoFichaFinal = $ficha->codigo_completo ?? ($sigla . '-' . $ficha->numero_ficha);

        $data = [
            'numeroFicha'      => $codigoFichaFinal,
            'servicio'         => $ficha->servicio->nombre ?? 'Trámite',
            'fecha'            => $fechaBonita,
            'hora_atencion'    => $ficha->hora_atencion,
            'nombre_completo'  => trim("{$persona->nombre} {$persona->apellido_paterno} {$persona->apellido_materno}"),
            'tipo_documento'   => $persona->tipoDocumento ? $persona->tipoDocumento->nombre : 'CI',
            'ci'               => $persona->ci . ($persona->ci_ext ? " - {$persona->ci_ext}" : ''),
            'verify_code'      => $ficha->verify_code,
            'verificar_url'    => route('verificar.show', ['code' => $ficha->verify_code]),
            'codigo_apostilla' => $ficha->codigo_apostilla,
            'tipo_persona'     => $ficha->tipo_persona,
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

        // Incluir también cierres puntuales desde capacidades.fecha_especifica (activo = 0)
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
     * Calcula fechas futuras con cupo agotado excluyendo fichas canceladas y sumando pre-reservas vigentes.
     *
     * @return array<int, string>
     */
    private function calcularFechasLlenas(?int $servicioId = null, ?int $sucursalId = null): array
    {
        $sucursalId = $sucursalId ?? Sucursal::porDefecto()->id;
        $hoyStr     = now()->toDateString();

        $capacidades = Capacidad::query()
            ->where('sucursal_id', $sucursalId)
            ->where('activo', true)
            ->where(function ($q) use ($servicioId) {
                if ($servicioId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $servicioId);
                }
            })
            ->get();

        $capPorDiaSemana = [];
        $capPorFecha     = [];
        $usaCupoPorProc  = false;

        foreach ($capacidades as $c) {
            if ($c->procedimiento_id !== null) {
                $usaCupoPorProc = true;
            }

            if ($c->fecha_especifica !== null) {
                $f = Carbon::parse($c->fecha_especifica)->toDateString();
                if (! isset($capPorFecha[$f]) || $c->procedimiento_id !== null) {
                    $capPorFecha[$f] = (int) $c->cupo_maximo;
                }
            } elseif ($c->dia_semana !== null) {
                $dow = (int) $c->dia_semana;
                if (! isset($capPorDiaSemana[$dow]) || $c->procedimiento_id !== null) {
                    $capPorDiaSemana[$dow] = (int) $c->cupo_maximo;
                }
            }
        }

        $idsCancelados = Estado::query()
            ->whereRaw("LOWER(TRIM(nombre)) IN ('cancelado', 'anulado')")
            ->pluck('id')
            ->all();

        $fichasPorFecha = DB::table('fichas')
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

        $idsPreActivos = EstadoPreReserva::query()
            ->whereIn('codigo', [EstadoPreReserva::PENDIENTE_OTP, EstadoPreReserva::OTP_VALIDADO])
            ->pluck('id')
            ->all();

        $prePorFecha = ! empty($idsPreActivos)
            ? PreReserva::query()
                ->select('fecha', DB::raw('COUNT(*) as total'))
                ->where('sucursal_id', $sucursalId)
                ->where('fecha', '>=', $hoyStr)
                ->whereIn('estado_id', $idsPreActivos)
                ->where('expires_at', '>', now())
                ->when($usaCupoPorProc && $servicioId, fn ($q) => $q->where('servicio_id', $servicioId))
                ->groupBy('fecha')
                ->pluck('total', 'fecha')
                ->all()
            : [];

        $fechasCandidatas = array_unique(array_merge(
            array_keys($fichasPorFecha),
            array_keys($prePorFecha)
        ));

        $fechasLlenas = [];
        foreach ($fechasCandidatas as $fRaw) {
            $fechaStr = Carbon::parse((string) $fRaw)->toDateString();
            $dow      = Carbon::parse($fechaStr)->dayOfWeek;
            $limite   = $capPorFecha[$fechaStr] ?? $capPorDiaSemana[$dow] ?? 150;

            $ocupados = (int) ($fichasPorFecha[$fRaw] ?? $fichasPorFecha[$fechaStr] ?? 0)
                      + (int) ($prePorFecha[$fRaw] ?? $prePorFecha[$fechaStr] ?? 0);

            if ($ocupados >= $limite) {
                $fechasLlenas[] = $fechaStr;
            }
        }

        return array_values($fechasLlenas);
    }
}
