<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkdayRule;
use App\Models\Configuracion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class WorkdayRuleController extends Controller
{
    public function index(Request $request)
    {
        $q = WorkdayRule::query()
            ->when($request->filled('desde'), fn($qb) => $qb->whereDate('fecha','>=',$request->desde))
            ->when($request->filled('hasta'), fn($qb) => $qb->whereDate('fecha','<=',$request->hasta))
            ->orderBy('fecha','desc');

        $rules = $q->paginate(20)->withQueryString();

        $config = Configuracion::firstOrFail();

        $defaults = [
            'hora_apertura_reserva' => $config->hora_apertura_reserva,
            'hora_inicio'           => $config->hora_inicio_global,
            'corte_hora'            => $config->hora_corte_global,
            'hora_cierre_reserva'   => $config->hora_cierre_reserva,
            'capacidad'             => $config->capacidad_global,
        ];

       return view('admin.workdays.index', compact('rules','defaults'));
       
    }

    public function create()
    {
        $config = Configuracion::firstOrFail();

        $defaults = [
            'fecha'                 => now()->toDateString(),
            'abierto'               => true,
            'hora_apertura_reserva' => $config->hora_apertura_reserva,
            'hora_inicio'           => $config->hora_inicio_global,
            'corte_hora'            => $config->hora_corte_global,
            'hora_cierre_reserva'   => $config->hora_cierre_reserva,
            'capacidad'             => $config->capacidad_global,
            'motivo'                => null,
        ];
        
        return view('admin.workdays.create', compact('defaults'));
    }

    public function store(Request $request)
    {
        $data = $this->validarRegla($request);

        $data['abierto'] = (bool)($data['abierto'] ?? false);
        
        // Normalización de los 4 campos de hora para la BD
        $data['hora_apertura_reserva'] = $this->normalizarHora($data['hora_apertura_reserva'] ?? null);
        $data['hora_inicio']           = $this->normalizarHora($data['hora_inicio'] ?? null);
        $data['corte_hora']            = $this->normalizarHora($data['corte_hora'] ?? null);
        $data['hora_cierre_reserva']   = $this->normalizarHora($data['hora_cierre_reserva'] ?? null);

        WorkdayRule::create($data);

        return redirect()->route('admin.workday_rules.index')->with('success','Regla creada.');
    }

    public function edit(WorkdayRule $workdayRule)
    {
        $config = Configuracion::firstOrFail();

        $defaults = [
            'hora_apertura_reserva' => $config->hora_apertura_reserva,
            'hora_inicio'           => $config->hora_inicio_global,
            'corte_hora'            => $config->hora_corte_global,
            'hora_cierre_reserva'   => $config->hora_cierre_reserva,
            'capacidad'             => $config->capacidad_global,
        ];

        return view('admin.workdays.edit', compact('workdayRule', 'defaults'));
    }

    public function update(Request $request, WorkdayRule $workdayRule)
    {
        $data = $this->validarRegla($request, $workdayRule);

        $data['abierto'] = (bool)($data['abierto'] ?? false);
        
        // Normalización de los 4 campos de hora para la BD
        $data['hora_apertura_reserva'] = $this->normalizarHora($data['hora_apertura_reserva'] ?? null);
        $data['hora_inicio']           = $this->normalizarHora($data['hora_inicio'] ?? null);
        $data['corte_hora']            = $this->normalizarHora($data['corte_hora'] ?? null);
        $data['hora_cierre_reserva']   = $this->normalizarHora($data['hora_cierre_reserva'] ?? null);

        $workdayRule->update($data);

        return redirect()->route('admin.workday_rules.index')->with('success','Regla actualizada.');
    }

    public function destroy(WorkdayRule $workdayRule)
    {
        $workdayRule->delete();
        return back()->with('success','Regla eliminada.');
    }
    
    public function toggle(\App\Models\WorkdayRule $rule)
    {
        $rule->abierto = !$rule->abierto;
        $rule->save();

        if (request()->expectsJson()) {
            return response()->json([
                'ok' => true,
                'abierto' => $rule->abierto,
                'label' => $rule->abierto ? 'Abierto' : 'Cerrado',
            ]);
        }
        return back()->with('success', 'Estado actualizado.');
    }

    /**
     * Método privado para extraer y reutilizar la lógica de validación
     * tanto en la creación como en la actualización de las reglas.
     */
    private function validarRegla(Request $request, ?WorkdayRule $workdayRule = null): array
    {
        $rules = [
            'fecha'                 => [
                'required',
                'date',
                $workdayRule
                    ? Rule::unique('workday_rules', 'fecha')->ignore($workdayRule->id)
                    : 'unique:workday_rules,fecha',
            ],
            'abierto'               => ['sometimes', 'boolean'],
            'hora_apertura_reserva' => ['nullable', 'date_format:H:i'],
            'hora_inicio'           => ['nullable', 'date_format:H:i'],
            'corte_hora'            => ['nullable', 'date_format:H:i'],
            'hora_cierre_reserva'   => ['nullable', 'date_format:H:i'],
            'capacidad'             => ['nullable', 'integer', 'min:1'],
            'motivo'                => ['nullable', 'string', 'max:255'],
        ];

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($validator) use ($request) {
            
            // 1. Validación para el horario de Atención
            $inicio = $request->input('hora_inicio');
            $corte  = $request->input('corte_hora');

            if (!empty($inicio) && !empty($corte) && $corte <= $inicio) {
                $validator->errors()->add(
                    'corte_hora',
                    'La hora de cierre debe ser mayor que la hora de inicio.'
                );
            }

            // 2. Validación para la ventana de Reserva
            $aperturaReserva = $request->input('hora_apertura_reserva');
            $cierreReserva   = $request->input('hora_cierre_reserva');

            if (!empty($aperturaReserva) && !empty($cierreReserva) && $cierreReserva <= $aperturaReserva) {
                $validator->errors()->add(
                    'hora_cierre_reserva',
                    'La hora de cierre de reserva debe ser mayor que la hora de apertura de reserva.'
                );
            }
        });

        return $validator->validate();
    }

    /**
     * Método privado para normalizar la hora agregando los segundos
     * requeridos por la base de datos si solo se envían HH:MM
     */
    private function normalizarHora(?string $hora): ?string
    {
        if (!empty($hora) && strlen($hora) === 5) {
            return $hora . ':00';
        }

        return $hora;
    }
}