<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarConsultaRequest;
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
            isset($v['tipo_documento_id']) ? (int) $v['tipo_documento_id'] : null,
            $v['tipo_documento'] ?? null,
            true
        );

        if (! $res['success']) {
            return back()->with('error', $res['message']);
        }

        $res = $this->adjuntarUrlPdfAdmin($res);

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
            isset($v['tipo_documento_id']) ? (int) $v['tipo_documento_id'] : null,
            $v['tipo_documento'] ?? null,
            true
        );

        if (! empty($res['success'])) {
            $res = $this->adjuntarUrlPdfAdmin($res);
        }

        return response()->json($res, 200);
    }

    private function adjuntarUrlPdfAdmin(array $res): array
    {
        $meta = $res['_admin_meta'] ?? null;
        unset($res['_admin_meta']);

        if (is_array($meta) && ! empty($meta['ficha_id']) && isset($res['ficha']) && is_array($res['ficha'])) {
            $res['ficha']['pdf_url'] = URL::temporarySignedRoute(
                'admin.reserva.pdf',
                now()->addMinutes(60),
                [
                    'ficha'  => (int) $meta['ficha_id'],
                    'ci'     => $meta['ci'],
                    'numero' => $meta['numero_ficha'],
                    'fecha'  => $meta['fecha_reserva'],
                ]
            );
        }

        return $res;
    }
}
