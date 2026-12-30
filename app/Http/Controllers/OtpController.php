<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOtpRequest;
use App\Models\EstadoPreReserva;
use App\Models\PreReserva;
use App\Models\Sucursal;
use App\Services\ReenviarOtpService;
use App\Services\ValidarOtpService;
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
     * Muestra el formulario OTP con temporizadores reales de expiración y cooldown.
     */
    public function mostrar(string $uuid): View|RedirectResponse
    {
        $preReserva = PreReserva::with([
            'servicio:id,nombre',
            'estado:id,codigo,nombre',
            'sucursal:id,nombre,departamento',
        ])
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

        $sucursal       = $preReserva->sucursal ?? Sucursal::porDefecto();
        $ttlMinutes     = (int) config('reservas.otp.ttl_minutes', 5);
        $resendCooldown = max(0, (int) config('reservas.otp.resend_cooldown', 60));

        $otpRemainingSeconds = $preReserva->otp_expires_at
            ? max(0, (int) now()->diffInSeconds($preReserva->otp_expires_at, false))
            : 0;

        $preReservaRemainingSeconds = $preReserva->expires_at
            ? max(0, (int) now()->diffInSeconds($preReserva->expires_at, false))
            : 0;

        $resendRemainingSeconds = 0;
        if ($resendCooldown > 0 && $preReserva->last_otp_sent_at !== null) {
            $transcurridos = max(0, (int) $preReserva->last_otp_sent_at->diffInSeconds(now(), false));
            $resendRemainingSeconds = max(0, $resendCooldown - $transcurridos);
        }

        return view('otp.otp', compact(
            'preReserva',
            'sucursal',
            'ttlMinutes',
            'resendCooldown',
            'otpRemainingSeconds',
            'preReservaRemainingSeconds',
            'resendRemainingSeconds'
        ));
    }

    /**
     * Valida el código OTP y redirige a la pantalla firmada de confirmación y descarga.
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

            $descargaUrl = URL::temporarySignedRoute(
                'reserva.descarga',
                now()->addMinutes(30),
                ['ficha' => $resultado['ficha']->id]
            );

            return redirect()->to($descargaUrl)->with([
                'success'           => 'Su reserva fue confirmada exitosamente.',
                'auto_download_pdf' => true,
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
