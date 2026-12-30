<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Requisito;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequisitoController extends Controller
{
    public function index()
    {
        $requisitos = Requisito::with(['servicios', 'servicio'])
            ->orderBy('id', 'asc')
            ->paginate(15);

        return view('admin.requisitos.index', compact('requisitos'));
    }

    public function create()
    {
        $servicios = Servicio::orderBy('nombre')->get();

        return view('admin.requisitos.create', compact('servicios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'      => ['required', 'string', 'max:255'],
            'servicios'   => ['nullable', 'array'],
            'servicios.*' => ['integer', 'exists:servicios,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
        ]);

        $servicioIds = $this->extraerServicioIds($validated);

        DB::transaction(function () use ($validated, $servicioIds): void {
            $requisito = Requisito::create([
                'nombre'      => trim($validated['nombre']),
                'servicio_id' => $servicioIds[0] ?? null,
                'activo'      => true,
            ]);

            $requisito->servicios()->sync($servicioIds);
        });

        return redirect()
            ->route('admin.requisitos.index')
            ->with('success', 'Requisito creado correctamente.');
    }

    public function edit(Requisito $requisito)
    {
        $requisito->load('servicios');
        $servicios = Servicio::orderBy('nombre')->get();

        return view('admin.requisitos.edit', compact('requisito', 'servicios'));
    }

    public function update(Request $request, Requisito $requisito)
    {
        $validated = $request->validate([
            'nombre'      => ['required', 'string', 'max:255'],
            'servicios'   => ['nullable', 'array'],
            'servicios.*' => ['integer', 'exists:servicios,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
        ]);

        $servicioIds = $this->extraerServicioIds($validated);

        DB::transaction(function () use ($requisito, $validated, $servicioIds): void {
            $requisito->update([
                'nombre'      => trim($validated['nombre']),
                'servicio_id' => $servicioIds[0] ?? null,
            ]);

            $requisito->servicios()->sync($servicioIds);
        });

        return redirect()
            ->route('admin.requisitos.index')
            ->with('success', 'Requisito actualizado correctamente.');
    }

    public function destroy(Requisito $requisito)
    {
        DB::transaction(function () use ($requisito): void {
            $requisito->servicios()->detach();
            $requisito->delete();
        });

        return redirect()
            ->route('admin.requisitos.index')
            ->with('success', 'Requisito eliminado correctamente.');
    }

    public function deactivate(Requisito $requisito)
    {
        $requisito->update(['activo' => false]);

        return redirect()
            ->route('admin.requisitos.index')
            ->with('success', 'Requisito desactivado correctamente.');
    }

    public function activate(Requisito $requisito)
    {
        $requisito->update(['activo' => true]);

        return redirect()
            ->route('admin.requisitos.index')
            ->with('success', 'Requisito activado correctamente.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, int>
     */
    private function extraerServicioIds(array $validated): array
    {
        if (! empty($validated['servicios']) && is_array($validated['servicios'])) {
            return array_values(array_unique(array_map('intval', $validated['servicios'])));
        }

        if (! empty($validated['servicio_id'])) {
            return [(int) $validated['servicio_id']];
        }

        return [];
    }
}
