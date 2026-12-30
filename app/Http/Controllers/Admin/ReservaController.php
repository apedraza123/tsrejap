<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminReservaRequest;
use App\Models\Ficha;
use App\Models\Persona;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use App\Models\TipoPersona;
use App\Services\ReservaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public function __construct(
        private ReservaService $reservaService
    ) {}

    public function index(Request $request): View
    {
        $reservaConfirmada = $request->session()->get('reservaConfirmada');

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

        $user = Auth::user();
        $sucursal = ($user && $user->sucursal_id)
            ? ($sucursales->firstWhere('id', $user->sucursal_id) ?? Sucursal::porDefecto())
            : ($sucursales->firstWhere('codigo', Sucursal::CODIGO_DEFAULT) ?? $sucursales->first() ?? Sucursal::porDefecto());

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

        return view('admin.reserva.index', [
            'sucursal'          => $sucursal,
            'sucursales'        => $sucursales,
            'servicios'         => $servicios,
            'tiposPersonas'     => $tiposPersonas,
            'tiposDocumentos'   => $tiposDocumentos,
            'reservaConfirmada' => $reservaConfirmada,
        ]);
    }

    public function store(StoreAdminReservaRequest $request): RedirectResponse
    {
        try {
            $payload = array_merge($request->validated(), [
                'created_from' => PreReserva::ORIGEN_ADMIN,
                'ip_address'   => $request->ip(),
                'user_agent'   => (string) $request->userAgent(),
            ]);

            $out = $this->reservaService->registrar($payload);

            if (($out['status'] ?? 'error') !== 'ok' || empty($out['ficha'])) {
                return back()
                    ->withInput()
                    ->with('error', $out['message'] ?? 'No se pudo completar la reserva interna.');
            }

            /** @var Ficha $ficha */
            $ficha = $out['ficha'];
            /** @var Persona $persona */
            $persona = $out['persona'];

            $signedPdfUrl = URL::temporarySignedRoute(
                'admin.reserva.pdf',
                now()->addMinutes(60),
                [
                    'ficha'  => $ficha->id,
                    'ci'     => $persona->ci,
                    'numero' => $ficha->numero_ficha,
                    'fecha'  => $ficha->fecha_reserva?->format('Y-m-d'),
                ]
            );

            $reservaConfirmada = [
                'ficha_id'      => $ficha->id,
                'numeroFicha'   => $out['numeroFicha'],
                'servicio'      => $out['servicio'],
                'sucursal'      => $ficha->sucursal?->nombre ?? 'Oficina Central',
                'departamento'  => $ficha->sucursal?->departamento ?? 'Cochabamba',
                'fecha'         => Carbon::parse($ficha->fecha_reserva)->format('d/m/Y'),
                'hora_atencion' => $ficha->hora_atencion ? substr((string) $ficha->hora_atencion, 0, 5) : null,
                'nombre'        => trim($persona->nombre . ' ' . $persona->apellido_paterno . ' ' . $persona->apellido_materno),
                'documento'     => ($persona->tipoDocumento?->sigla ?? 'CI') . ': ' . $persona->ci . ($persona->ci_ext ? ' - ' . $persona->ci_ext : ''),
                'verify_code'   => $ficha->verify_code,
                'pdf_url'       => $signedPdfUrl,
            ];

            return redirect()
                ->route('admin.reserva.index')
                ->with('reservaConfirmada', $reservaConfirmada)
                ->with('success', 'Reserva interna registrada correctamente.');
        } catch (\Throwable $e) {
            Log::error('Error en Admin\\ReservaController@store', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Ocurrió un inconveniente al registrar la reserva. Verifique los datos e intente nuevamente.');
        }
    }

    public function exportPDF(Request $request)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'El enlace firmado para descargar el comprobante ha expirado o no es válido.');
        }

        $request->validate([
            'ficha'    => ['nullable', 'integer', 'min:1'],
            'ci'       => ['nullable', 'string', 'max:25'],
            'numero'   => ['nullable', 'string', 'max:20'],
            'fecha'    => ['nullable', 'date'],
            'servicio' => ['nullable', 'string', 'max:255'],
        ]);

        $ficha = null;

        if ($request->filled('ficha')) {
            $ficha = Ficha::with(['servicio', 'sucursal', 'tipoPersona', 'persona.tipoDocumento'])
                ->find((int) $request->query('ficha'));
        }

        if (! $ficha && $request->filled(['ci', 'numero', 'fecha'])) {
            $personaQuery = Persona::where(
                'ci',
                str_replace(' ', '', strtoupper(trim((string) $request->query('ci'))))
            );

            if ($request->filled('tipo_documento_id')) {
                $personaQuery->where('tipo_documento_id', (int) $request->query('tipo_documento_id'));
            }

            if ($request->has('ci_ext')) {
                $personaQuery->where(
                    'ci_ext',
                    str_replace(' ', '', strtoupper(trim((string) $request->query('ci_ext'))))
                );
            }

            $persona = $personaQuery->first();
            if ($persona) {
                $numRaw = trim((string) $request->query('numero'));
                $soloDigitos = preg_replace('/\D+/', '', $numRaw);

                $ficha = Ficha::with(['servicio', 'sucursal', 'tipoPersona', 'persona.tipoDocumento'])
                    ->where('persona_id', $persona->id)
                    ->whereDate('fecha_reserva', (string) $request->query('fecha'))
                    ->when($soloDigitos !== '', fn ($q) => $q->where('numero_ficha', (int) $soloDigitos))
                    ->latest('id')
                    ->first();
            }
        }

        if (! $ficha || ! $ficha->persona) {
            return back()->with('error', 'No se encontró la ficha solicitada.');
        }

        if (empty($ficha->verify_code)) {
            do {
                $code = strtoupper(Str::random(10));
            } while (Ficha::where('verify_code', $code)->exists());

            $ficha->verify_code = $code;
            $ficha->save();
            $ficha->refresh();
        }

        $persona  = $ficha->persona;
        $sucursal = $ficha->sucursal ?? Sucursal::porDefecto();

        $dt = Carbon::parse($ficha->fecha_reserva)->locale('es');
        $abbrs = ['LU', 'MA', 'MI', 'JU', 'VI', 'SA', 'DO'];
        $abbr  = $abbrs[$dt->dayOfWeekIso - 1];
        $fechaBonita = $abbr . ', ' . $dt->isoFormat('DD [de] MMMM [de] YYYY');

        $verificarUrl = route('verificar.show', ['code' => $ficha->verify_code]);

        $data = [
            'ficha'            => $ficha,
            'sucursal'         => $sucursal,
            'numeroFicha'      => $ficha->codigo_completo ?? $ficha->numero_ficha,
            'servicio'         => $ficha->servicio->nombre ?? $request->query('servicio', 'Trámite'),
            'fecha'            => $fechaBonita,
            'hora_atencion'    => $ficha->hora_atencion ? substr((string) $ficha->hora_atencion, 0, 5) : null,
            'nombre_completo'  => trim("{$persona->nombre} {$persona->apellido_paterno} {$persona->apellido_materno}"),
            'tipo_documento'   => $persona->tipoDocumento?->nombre ?? 'CI',
            'ci'               => $persona->ci . ($persona->ci_ext ? " - {$persona->ci_ext}" : ''),
            'verify_code'      => $ficha->verify_code,
            'verificar_url'    => $verificarUrl,
            'codigo_apostilla' => $ficha->codigo_apostilla,
        ];

        $pdf = Pdf::loadView('pdf.ficha', $data);

        return $pdf->download('Ficha-' . ($ficha->codigo_completo ?? $ficha->numero_ficha) . '.pdf');
    }
}
