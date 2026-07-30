<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\BuscarConsultaRequest; // Importar Validaciones
use App\Services\ConsultaService;           // Importar Servicio

class ConsultaController extends Controller
{
    public function __construct(private ConsultaService $consultaService) {}

    public function index()
    {
        return view('consulta.index');
    }

    /**
     * Flujo tradicional (Síncrono)
     */
    public function buscar(BuscarConsultaRequest $request)
    {
        $v = $request->validated();
        
        // CAMBIO: Ahora usamos buscarPorDocumento (más genérico)
        $res = $this->consultaService->buscarPorDocumento($v['ci'], $v['ci_ext'] ?? null);

        if (!$res['success']) {
            return back()->with('error', $res['message']);
        }

        return view('consulta.index', [
            'persona'    => (object) $res['persona'],
            'ficha'      => (object) $res['ficha'],
            'estado'     => $res['estado'],
            'mostrarPDF' => true,
        ]);
    }

    /**
     * Endpoint JSON para AJAX (Asíncrono)
     */
    public function buscarJson(BuscarConsultaRequest $request)
    {
        $v = $request->validated();
        
        // CAMBIO: Ahora usamos buscarPorDocumento
        $res = $this->consultaService->buscarPorDocumento($v['ci'], $v['ci_ext'] ?? null);

        // Retornamos el JSON con el nuevo shape (incluye tipo_documento)
        return response()->json($res, 200);
    }
}