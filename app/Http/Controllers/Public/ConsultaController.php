<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarConsultaRequest;
use App\Models\Sucursal;
use App\Models\TipoDocumento;
use App\Services\ConsultaService;

class ConsultaController extends Controller
{
    public function __construct(private ConsultaService $consultaService) {}

    public function index()
    {
        return view('consulta.index', [
            'sucursal'        => Sucursal::porDefecto(),
            'tiposDocumentos' => TipoDocumento::where('activo', true)
                ->orderBy('id', 'asc')
                ->get(['id', 'nombre', 'sigla']),
        ]);
    }

    public function buscar(BuscarConsultaRequest $request)
    {
        $v   = $request->validated();
        $res = $this->consultaService->buscarPorDocumento(
            $v['ci'],
            $v['ci_ext'] ?? null,
            isset($v['tipo_documento_id']) ? (int) $v['tipo_documento_id'] : null,
            $v['tipo_documento'] ?? null
        );

        if (! $res['success']) {
            return back()->with('error', $res['message']);
        }

        return view('consulta.index', [
            'sucursal'        => Sucursal::porDefecto(),
            'tiposDocumentos' => TipoDocumento::where('activo', true)->orderBy('id', 'asc')->get(['id', 'nombre', 'sigla']),
            'persona'         => (object) $res['persona'],
            'ficha'           => (object) $res['ficha'],
            'estado'          => $res['estado'],
            'mostrarPDF'      => true,
        ]);
    }

    public function buscarJson(BuscarConsultaRequest $request)
    {
        $v   = $request->validated();
        $res = $this->consultaService->buscarPorDocumento(
            $v['ci'],
            $v['ci_ext'] ?? null,
            isset($v['tipo_documento_id']) ? (int) $v['tipo_documento_id'] : null,
            $v['tipo_documento'] ?? null
        );

        return response()->json($res, 200);
    }
}
