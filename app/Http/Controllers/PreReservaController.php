<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\CorreoNoCoincideException;
use App\Exceptions\CupoNoDisponibleException;
use App\Exceptions\PreReservaExistenteException;
use App\Exceptions\UsuarioBloqueoTemporalException;
use App\Http\Requests\StorePreReservaRequest;
use App\Models\Configuracion;
use App\Models\Servicio;
use App\Models\TipoDocumento;
use App\Services\DayPolicy;
use App\Services\PreReservaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PreReservaController extends Controller
{
    public function __construct(
        private readonly PreReservaService $preReservaService,
        private readonly DayPolicy $dayPolicy
    ) {}

    public function index(): View
    {
        $servicios = Servicio::activos()->orderBy('nombre')->get();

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

    public function requisitos(int $servicioId): JsonResponse
    {
        $servicio = Servicio::activos()
            ->with(['requisitos' => function ($query) {
                $query->where('requisitos.activo', true)
                      ->orderBy('requisitos.nombre', 'asc');
            }])
            ->findOrFail($servicioId);

        $requisitos = $servicio->requisitos
            ->unique(fn ($r) => mb_strtolower(trim($r->nombre)))
            ->map(fn ($r) => [
                'id'     => $r->id,
                'nombre' => $r->nombre,
            ])
            ->values();

        return response()->json($requisitos);
    }

    public function estadoFecha(Request $request): JsonResponse
    {
        $request->validate([
            'fecha'       => ['required', 'date_format:Y-m-d'],
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursales,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
        ]);

        $estado = $this->dayPolicy->forDate(
            date: (string) $request->input('fecha'),
            sucursalId: $request->filled('sucursal_id') ? (int) $request->input('sucursal_id') : null,
            procedimientoId: $request->filled('servicio_id') ? (int) $request->input('servicio_id') : null
        );

        return response()->json($estado);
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

            return redirect()
                ->route('otp.mostrar', ['uuid' => $preReserva->uuid])
                ->with(
                    'success',
                    'Hemos enviado un código de seguridad a su correo electrónico. Por favor, ingréselo para confirmar su reserva.'
                );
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
            Log::error('Error crítico al crear Pre-Reserva', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
                'ip'        => $request->ip(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Ocurrió un error inesperado al procesar su solicitud. Por favor, intente nuevamente.');
        }
    }
}
