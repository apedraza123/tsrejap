<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarConsultaRequest;
use App\Services\ConsultaService;
use Illuminate\Http\Request;

class ConsultaController extends Controller
{
    public function __construct(private ConsultaService $consultaService) {}

    public function index()
    {
        return view('consulta.index');
    }

    public function buscar(BuscarConsultaRequest $request)
    {
        $v   = $request->validated();
        $res = $this->consultaService->buscarPorCI($v['ci'], $v['ci_ext'] ?? null);

        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }

        return view('consulta.index', [
            'persona'     => (object) $res['persona'],
            'ficha'       => (object) $res['ficha'],
            'estado'      => $res['estado'],
            'mostrarPDF'  => true,
        ]);
    }

    public function buscarJson(BuscarConsultaRequest $request)
    {
        $v   = $request->validated();
        $res = $this->consultaService->buscarPorCI($v['ci'], $v['ci_ext'] ?? null);
        return response()->json($res, 200);
    }
}
