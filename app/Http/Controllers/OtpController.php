<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOtpRequest;
use App\Models\EstadoPreReserva;
use App\Models\PreReserva;
use App\Services\ReenviarOtpService;
use App\Services\ValidarOtpService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class OtpController extends Controller
{
    public function __construct(
        protected ValidarOtpService $validarOtpService,
        protected ReenviarOtpService $reenviarOtpService,
    ) {}

    /**
     * Muestra el formulario para ingresar el código OTP.
     */
    public function mostrar(string $uuid): View|RedirectResponse
    {
        $preReserva = PreReserva::with(['servicio:id,nombre', 'estado:id,codigo,nombre'])
            ->where('uuid', $uuid)
            ->whereHas('estado', function ($query) {
                $query->where('codigo', EstadoPreReserva::PENDIENTE_OTP);
            })
            ->firstOrFail();

        if ($preReserva->estaExpirada()) {
            $preReserva->marcarComoExpirada();

            return redirect()
                ->route('reserva.index')
                ->with('error', 'La pre-reserva ha expirado. Debe iniciar una nueva solicitud.');
        }

        return view('otp.otp', compact('preReserva'));
    }

    /**
     * Valida el código OTP ingresado por el ciudadano y genera URL firmada temporal del PDF.
     */
    public function verificar(StoreOtpRequest $request, string $uuid): RedirectResponse
    {
        try {
            $resultado = $this->validarOtpService->validar(
                $uuid,
                $request->validated()['codigo']
            );

            if (($resultado['status'] ?? 'error') !== 'ok') {
                return back()
                    ->withErrors(['codigo' => $resultado['message'] ?? 'No fue posible validar el código.'])
                    ->withInput();
            }

            $fechaReservaStr = Carbon::parse($resultado['fecha'])->format('Y-m-d');

            $pdfUrl = URL::temporarySignedRoute(
                'reserva.pdf',
                now()->addMinutes(30),
                [
                    'ficha'  => $resultado['ficha']->id,
                    'ci'     => $resultado['ci'],
                    'numero' => $resultado['numeroFicha'],
                    'fecha'  => $fechaReservaStr,
                ]
            );

            return redirect()->route('reserva.index')->with([
                'success'     => 'La reserva fue creada correctamente.',
                'numeroFicha' => $resultado['numeroFicha'],
                'servicio'    => $resultado['servicio'],
                'fecha'       => $fechaReservaStr,
                'ci'          => $resultado['ci'],
                'pdf_url'     => $pdfUrl,
            ]);
        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (ModelNotFoundException $e) {
            return redirect()
                ->route('reserva.index')
                ->with('error', 'La pre-reserva no existe o ya no está disponible.');
        } catch (Throwable $e) {
            Log::error('Error inesperado verificando OTP', [
                'uuid'      => $uuid,
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Ocurrió un error inesperado al procesar la verificación. Intente nuevamente.'
            );
        }
    }

    /**
     * Reenvía un nuevo código OTP al correo del ciudadano respetando cooldown y vigencia.
     */
    public function reenviar(Request $request, string $uuid): RedirectResponse
    {
        try {
            $this->reenviarOtpService->reenviar($uuid);

            return back()->with(
                'success',
                'Se ha enviado un nuevo código de verificación a su correo electrónico.'
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (ModelNotFoundException $e) {
            return redirect()
                ->route('reserva.index')
                ->with('error', 'La pre-reserva no existe o ya no está disponible.');
        } catch (Throwable $e) {
            Log::error('Error inesperado reenviando OTP', [
                'uuid'      => $uuid,
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'No fue posible reenviar el código en este momento. Intente nuevamente.'
            );
        }
    }
}
