<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePreReservaRequest;
use App\Models\Configuracion;
use App\Models\Servicio;
use App\Models\TipoDocumento;
use App\Services\DayPolicy;
use App\Services\PreReservaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use App\Exceptions\PreReservaExistenteException;
use App\Exceptions\CupoNoDisponibleException;
use App\Exceptions\UsuarioBloqueoTemporalException;

class PreReservaController extends Controller
{
    public function __construct(
        private readonly PreReservaService $preReservaService,
        private readonly DayPolicy $dayPolicy
    ) {}

    /**
     * PASO 1: Muestra la pantalla inicial del flujo de Pre-Reserva.
     */
    public function index(): View
    {
        $servicios = Servicio::orderBy('nombre')->get();

        $tiposDocumento = TipoDocumento::where('activo', true)
            ->orderBy('nombre')
            ->get();

        $configuracion = Configuracion::firstOrFail();

        return view('public.prereserva.index', compact(
            'servicios',
            'tiposDocumento',
            'configuracion'
        ));
    }

    /**
     * PASO 1.5: Devuelve los requisitos asociados a un servicio vía AJAX.
     */
    public function requisitos(int $servicioId): JsonResponse
    {
        $servicio = Servicio::with(['requisitos' => function ($query) {
            $query->where('requisitos.activo', true)
                  ->orderBy('requisitos.nombre', 'asc');
        }])->findOrFail($servicioId);

        $requisitos = $servicio->requisitos
            ->unique(fn($r) => mb_strtolower(trim($r->nombre)))
            ->map(fn($r) => [
                'id'     => $r->id,
                'nombre' => $r->nombre,
            ])
            ->values();

        return response()->json($requisitos);
    }

    /**
     * PASO 2: Consulta el estado operativo de una fecha vía AJAX.
     */
    public function estadoFecha(Request $request): JsonResponse
    {
        $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d']
        ]);

        $estado = $this->dayPolicy->forDate($request->input('fecha'));

        return response()->json($estado);
    }

    /**
     * PASO 3: Procesa la solicitud, crea la Pre-Reserva y redirige al OTP.
     */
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

    return redirect()
        ->route('otp.mostrar', ['uuid' => $preReserva->uuid])
        ->with(
            'success',
            'Hemos enviado un código de seguridad a su correo electrónico. Por favor, ingréselo para confirmar su reserva.'
        );

} catch (
    PreReservaExistenteException |
    CupoNoDisponibleException |
    UsuarioBloqueoTemporalException $e
) {

    return back()
        ->withInput()
        ->with('error', $e->getMessage());

} catch (\Throwable $e) {

    Log::error('Error crítico al crear Pre-Reserva', [
        'message' => $e->getMessage(),
        'trace'   => $e->getTraceAsString(),
    ]);

    return back()
        ->withInput()
        ->with('error', 'Ocurrió un error inesperado al procesar su solicitud. Por favor, intente nuevamente.');
}
}