<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOtpRequest;
use App\Models\PreReserva;
use App\Services\ValidarOtpService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class OtpController extends Controller
{
    public function __construct(
        protected ValidarOtpService $validarOtpService,
    ) {}

    /**
     * Muestra el formulario para ingresar el código OTP.
     */
    public function mostrar(string $uuid): View|RedirectResponse
    {
        // Solo permitimos abrir la vista si la pre-reserva sigue PENDIENTE
        $preReserva = PreReserva::with(['servicio', 'estado'])
            ->where('uuid', $uuid)
            ->whereHas('estado', function ($query) {
    $query->where('codigo', 'PENDIENTE_OTP');
            })
            ->firstOrFail();

        // Lógica de expiración delegada al modelo
        if ($preReserva->estaExpirada()) {
            
            $preReserva->marcarComoExpirada();

            return redirect()
                ->route('reserva.index')
                ->with('error', 'La pre-reserva ha expirado. Debe iniciar una nueva solicitud.');
        }

        return view('otp.otp', compact('preReserva'));
    
        }

    /**
     * Valida el código OTP ingresado por el ciudadano.
     */
  public function verificar(
    StoreOtpRequest $request,
    string $uuid
): RedirectResponse {

    try {

   

        $resultado = $this->validarOtpService->validar(
            $uuid,
            $request->validated()['codigo']
        );

        if ($resultado['status'] !== 'ok') {
            return back()
                ->withErrors([
                    'otp' => $resultado['message']
                ])
                ->withInput();
        }

$pdfUrl = route('reserva.pdf', [
    'ci'               => $resultado['ci'],
    'numero'           => $resultado['numeroFicha'],
    'fecha'            => \Carbon\Carbon::parse($resultado['fecha'])->format('Y-m-d'),
    'servicio'         => $resultado['servicio'],
    'codigo_apostilla' => $resultado['ficha']->codigo_apostilla ?? null,
]);


return redirect()->route('reserva.index')->with([
    'success'      => 'La reserva fue creada correctamente.',
    'numeroFicha'  => $resultado['numeroFicha'],
    'servicio'     => $resultado['servicio'],
    'fecha'        => $resultado['fecha']->format('Y-m-d'),
    'ci'           => $resultado['ci'],
    'pdf_url'      => $pdfUrl,
]);

    } catch (ValidationException $e) {

        return back()
            ->withErrors($e->errors())
            ->withInput();

    } catch (ModelNotFoundException $e) {

        return redirect()
            ->route('reserva.index')
            ->with(
                'error',
                'La pre-reserva no existe o ya no está disponible.'
            );

    } catch (Throwable $e) {

        report($e);

        logger()->error('Error verificando OTP', [
            'uuid'    => $uuid,
            'message' => $e->getMessage(),
        ]);

        return back()->with(
            'error',
            'Ocurrió un error inesperado. Intente nuevamente.'
        );
    }
}

    /**
     * Reenvía un nuevo código OTP al correo del ciudadano.
     */
    public function reenviar(Request $request, string $uuid)
    {
        // TODO: Implementar ReenviarOtpService
    }
}