<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarConsultaRequest;
use App\Models\Ficha;
use App\Models\Persona;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use App\Services\ConsultaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class ConsultaController extends Controller
{
    public function __construct(
        private ConsultaService $consultaService
    ) {}

    public function index()
    {
        $user = Auth::user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $tiposDocumentos = TipoDocumento::where('activo', true)
            ->orderBy('id', 'asc')
            ->get(['id', 'nombre', 'sigla']);

        return view('admin.consulta.index', [
            'sucursal'        => $sucursal,
            'tiposDocumentos' => $tiposDocumentos,
        ]);
    }

    public function buscar(BuscarConsultaRequest $request)
    {
        $v   = $request->validated();
        $res = $this->consultaService->buscarPorCI(
            $v['ci'],
            $v['ci_ext'] ?? null,
            isset($v['tipo_documento_id']) ? (int) $v['tipo_documento_id'] : null
        );

        if (! $res['success']) {
            return back()->with('error', $res['message']);
        }

        $res = $this->adjuntarUrlPdfAdmin($res, $v['ci']);

        $user = Auth::user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $tiposDocumentos = TipoDocumento::where('activo', true)
            ->orderBy('id', 'asc')
            ->get(['id', 'nombre', 'sigla']);

        return view('admin.consulta.index', [
            'sucursal'        => $sucursal,
            'tiposDocumentos' => $tiposDocumentos,
            'persona'         => (object) $res['persona'],
            'ficha'           => (object) $res['ficha'],
            'estado'          => $res['estado'],
            'mostrarPDF'      => true,
        ]);
    }

    public function buscarJson(BuscarConsultaRequest $request)
    {
        $v   = $request->validated();
        $res = $this->consultaService->buscarPorCI(
            $v['ci'],
            $v['ci_ext'] ?? null,
            isset($v['tipo_documento_id']) ? (int) $v['tipo_documento_id'] : null
        );

        if (! empty($res['success'])) {
            $res = $this->adjuntarUrlPdfAdmin($res, $v['ci']);
        }

        return response()->json($res, 200);
    }

    private function adjuntarUrlPdfAdmin(array $res, string $ci): array
    {
        $persona = Persona::where('ci', strtoupper(trim($ci)))->first();
        if (! $persona) {
            return $res;
        }

        $ficha = Ficha::where('persona_id', $persona->id)
            ->latest('fecha_reserva')
            ->latest('id')
            ->first();

        if ($ficha && isset($res['ficha']) && is_array($res['ficha'])) {
            $res['ficha']['pdf_url'] = URL::temporarySignedRoute(
                'admin.reserva.pdf',
                now()->addMinutes(60),
                [
                    'ficha'  => $ficha->id,
                    'ci'     => $persona->ci,
                    'numero' => $ficha->numero_ficha,
                    'fecha'  => $ficha->fecha_reserva?->format('Y-m-d'),
                ]
            );
        }

        return $res;
    }
}
