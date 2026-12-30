<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Requisito;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicioController extends Controller
{
    public function index()
    {
        $servicios = Servicio::with('requisitos')
            ->orderBy('id', 'asc')
            ->paginate(10);

        return view('admin.servicios.index', compact('servicios'));
    }

    public function create()
    {
        $requisitos = Requisito::where('activo', true)->orderBy('nombre')->get();

        return view('admin.servicios.create', compact('requisitos'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateServicio($request);

        $servicio = Servicio::create($validated['attributes']);
        $servicio->requisitos()->sync($validated['requisitos']);

        return redirect()
            ->route('admin.servicios.index')
            ->with('success', 'Servicio o procedimiento creado correctamente.');
    }

    public function edit($id)
    {
        $servicio   = Servicio::with('requisitos')->findOrFail($id);
        $requisitos = Requisito::orderBy('nombre')->get();

        return view('admin.servicios.edit', compact('servicio', 'requisitos'));
    }

    public function update(Request $request, $id)
    {
        $servicio  = Servicio::findOrFail($id);
        $validated = $this->validateServicio($request, $servicio);

        $servicio->update($validated['attributes']);
        $servicio->requisitos()->sync($validated['requisitos']);

        return redirect()
            ->route('admin.servicios.index')
            ->with('success', 'Servicio o procedimiento actualizado correctamente.');
    }

    public function destroy($id)
    {
        $servicio = Servicio::findOrFail($id);

        if ($servicio->fichas()->exists()) {
            $servicio->deactivate();

            return redirect()
                ->route('admin.servicios.index')
                ->with('success', 'El servicio posee fichas históricas; fue desactivado de forma segura.');
        }

        $servicio->delete();

        return redirect()
            ->route('admin.servicios.index')
            ->with('success', 'Servicio eliminado correctamente.');
    }

    private function validateServicio(Request $request, ?Servicio $servicio = null): array
    {
        $requiereCodigo = $request->boolean('requiere_codigo_externo');

        $data = $request->validate([
            'nombre'                  => ['required', 'string', 'max:255'],
            'codigo'                  => [
                'nullable',
                'string',
                'max:40',
                $servicio
                    ? Rule::unique('servicios', 'codigo')->ignore($servicio->id)
                    : 'unique:servicios,codigo',
            ],
            'descripcion'             => ['required', 'string', 'max:1000'],
            'activo'                  => ['nullable', 'boolean'],
            'minutos_por_ficha'       => ['required', 'integer', 'min:1', 'max:120'],
            'dias_entrega'            => ['required', 'integer', 'min:0', 'max:90'],
            'requiere_codigo_externo' => ['nullable', 'boolean'],
            'vigencia_codigo_horas'   => ['nullable', 'integer', 'min:1', 'max:720'],
            'hora_limite_codigo'      => ['nullable', 'date_format:H:i'],
            'codigo_min_len'          => ['nullable', 'integer', 'min:1', 'max:50'],
            'codigo_max_len'          => ['nullable', 'integer', 'min:1', 'max:50', 'gte:codigo_min_len'],
            'requisitos'              => ['nullable', 'array'],
            'requisitos.*'            => ['exists:requisitos,id'],
        ]);

        $horaLimite = ! empty($data['hora_limite_codigo'])
            ? (strlen($data['hora_limite_codigo']) === 5 ? $data['hora_limite_codigo'] . ':00' : $data['hora_limite_codigo'])
            : ($requiereCodigo ? '12:00:00' : null);

        return [
            'attributes' => [
                'nombre'                  => trim($data['nombre']),
                'codigo'                  => ! empty($data['codigo']) ? strtoupper(trim($data['codigo'])) : ($servicio?->codigo),
                'descripcion'             => trim($data['descripcion']),
                'activo'                  => $request->has('activo') ? $request->boolean('activo') : true,
                'minutos_por_ficha'       => (int) $data['minutos_por_ficha'],
                'dias_entrega'            => (int) $data['dias_entrega'],
                'requiere_codigo_externo' => $requiereCodigo,
                'vigencia_codigo_horas'   => $requiereCodigo ? ($data['vigencia_codigo_horas'] ?? 120) : null,
                'hora_limite_codigo'      => $requiereCodigo ? $horaLimite : null,
                'codigo_min_len'          => $requiereCodigo ? ($data['codigo_min_len'] ?? 4) : null,
                'codigo_max_len'          => $requiereCodigo ? ($data['codigo_max_len'] ?? 25) : null,
            ],
            'requisitos' => $data['requisitos'] ?? [],
        ];
    }
}
