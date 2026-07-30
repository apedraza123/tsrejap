<?php
// app/Http/Controllers/VerificacionController.php
namespace App\Http\Controllers;

use App\Models\Ficha;
use Illuminate\Http\Request;

class VerificacionController extends Controller
{
    public function form(Request $request)
    {
        $code = trim((string)$request->query('code',''));
        return view('verificacion.form', compact('code'));
    }

    public function show(string $code, Request $request)
    {
        $code = strtoupper(trim($code));
        $ficha = Ficha::with(['persona','servicio','estado','atendidoPor'])
            ->where('verify_code', $code)
            ->first();

        if (!$ficha) {
            // HTML
            if (!$request->expectsJson()) {
                return view('verificacion.show', [
                    'ok' => false,
                    'code' => $code,
                ])->withHeaders(['Cache-Control' => 'no-store']);
            }
            // JSON
            return response()->json(['ok'=>false,'message'=>'Código no encontrado'], 404);
        }

        // HTML
        if (!$request->expectsJson()) {
            return view('verificacion.show', [
                'ok'   => true,
                'code' => $code,
                'ficha'=> $ficha,
            ])->withHeaders(['Cache-Control' => 'no-store']);
        }

        // JSON
        return response()->json([
            'ok'   => true,
            'code' => $code,
            'data' => [
                'numero_ficha' => $ficha->numero_ficha,
                'fecha'        => optional($ficha->fecha_reserva)->toDateString(),
                'servicio'     => $ficha->servicio?->nombre,
                'estado'       => $ficha->estado?->nombre,
                'ci'           => $ficha->persona?->ci,
                'ci_ext'       => $ficha->persona?->ci_ext,
                'nombre'       => trim(($ficha->persona->nombre ?? '').' '.($ficha->persona->apellido_paterno ?? '').' '.($ficha->persona->apellido_materno ?? '')),
            ],
        ]);
    }
}
