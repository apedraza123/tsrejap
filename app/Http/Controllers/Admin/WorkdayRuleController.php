<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bloqueo;
use App\Models\Capacidad;
use App\Models\Configuracion;
use App\Models\Sucursal;
use App\Models\WorkdayRule;
use App\Services\DayPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class WorkdayRuleController extends Controller
{
    public function index(Request $request)
    {
        $sucursal = $this->resolverSucursal();

        $q = WorkdayRule::query()
            ->when($request->filled('desde'), fn ($qb) => $qb->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($qb) => $qb->whereDate('fecha', '<=', $request->hasta))
            ->orderBy('fecha', 'desc');

        $rules  = $q->paginate(20)->withQueryString();
        $config = Configuracion::firstOrFail();

        $capacidadesSemanales = Capacidad::query()
            ->where('sucursal_id', $sucursal->id)
            ->whereNull('procedimiento_id')
            ->whereNull('fecha_especifica')
            ->orderByRaw('CASE WHEN dia_semana = 0 THEN 7 ELSE dia_semana END ASC')
            ->get();

        $defaults = [
            'hora_apertura_reserva' => $sucursal->hora_apertura_reserva ?: $config->hora_apertura_reserva,
            'hora_inicio'           => $config->hora_inicio_global,
            'corte_hora'            => $config->hora_corte_global,
            'hora_cierre_reserva'   => $sucursal->hora_cierre_reserva ?: $config->hora_cierre_reserva,
            'capacidad'             => $config->capacidad_global,
        ];

        return view('admin.workdays.index', compact('rules', 'defaults', 'sucursal', 'capacidadesSemanales'));
    }

    public function updateCapacidadSemanal(Request $request, Capacidad $capacidad)
    {
        $validated = $request->validate([
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin'    => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'cupo_maximo' => ['required', 'integer', 'min:0', 'max:2000'],
            'activo'      => ['nullable', 'boolean'],
        ]);

        $activo = $request->boolean('activo');

        $capacidad->update([
            'hora_inicio' => $this->normalizarHora($validated['hora_inicio']),
            'hora_fin'    => $this->normalizarHora($validated['hora_fin']),
            'cupo_maximo' => $activo ? max(1, (int) $validated['cupo_maximo']) : 0,
            'activo'      => $activo,
        ]);

        DayPolicy::flushCache($capacidad->sucursal_id);

        return back()->with('success', 'Capacidad semanal actualizada correctamente.');
    }

    public function create()
    {
        $sucursal = $this->resolverSucursal();
        $config   = Configuracion::firstOrFail();

        $defaults = [
            'fecha'                 => now()->toDateString(),
            'abierto'               => true,
            'hora_apertura_reserva' => $sucursal->hora_apertura_reserva ?: $config->hora_apertura_reserva,
            'hora_inicio'           => $config->hora_inicio_global,
            'corte_hora'            => $config->hora_corte_global,
            'hora_cierre_reserva'   => $sucursal->hora_cierre_reserva ?: $config->hora_cierre_reserva,
            'capacidad'             => $config->capacidad_global,
            'motivo'                => null,
        ];

        return view('admin.workdays.create', compact('defaults', 'sucursal'));
    }

    public function store(Request $request)
    {
        $sucursal = $this->resolverSucursal();
        $data     = $this->validarRegla($request);

        $data['abierto']               = (bool) ($data['abierto'] ?? false);
        $data['hora_apertura_reserva'] = $this->normalizarHora($data['hora_apertura_reserva'] ?? null);
        $data['hora_inicio']           = $this->normalizarHora($data['hora_inicio'] ?? null);
        $data['corte_hora']            = $this->normalizarHora($data['corte_hora'] ?? null);
        $data['hora_cierre_reserva']   = $this->normalizarHora($data['hora_cierre_reserva'] ?? null);

        DB::transaction(function () use ($data, $sucursal): void {
            $rule = WorkdayRule::create($data);
            $this->sincronizarCapacidadPorFecha($rule, $sucursal);
        });

        DayPolicy::flushCache($sucursal->id, $data['fecha']);

        return redirect()->route('admin.workday_rules.index')->with('success', 'Regla y capacidad específica creadas correctamente.');
    }

    public function edit(WorkdayRule $workdayRule)
    {
        $sucursal = $this->resolverSucursal();
        $config   = Configuracion::firstOrFail();

        $defaults = [
            'hora_apertura_reserva' => $sucursal->hora_apertura_reserva ?: $config->hora_apertura_reserva,
            'hora_inicio'           => $config->hora_inicio_global,
            'corte_hora'            => $config->hora_corte_global,
            'hora_cierre_reserva'   => $sucursal->hora_cierre_reserva ?: $config->hora_cierre_reserva,
            'capacidad'             => $config->capacidad_global,
        ];

        return view('admin.workdays.edit', compact('workdayRule', 'defaults', 'sucursal'));
    }

    public function update(Request $request, WorkdayRule $workdayRule)
    {
        $sucursal = $this->resolverSucursal();
        $data     = $this->validarRegla($request, $workdayRule);

        $data['abierto']               = (bool) ($data['abierto'] ?? false);
        $data['hora_apertura_reserva'] = $this->normalizarHora($data['hora_apertura_reserva'] ?? null);
        $data['hora_inicio']           = $this->normalizarHora($data['hora_inicio'] ?? null);
        $data['corte_hora']            = $this->normalizarHora($data['corte_hora'] ?? null);
        $data['hora_cierre_reserva']   = $this->normalizarHora($data['hora_cierre_reserva'] ?? null);

        DB::transaction(function () use ($workdayRule, $data, $sucursal): void {
            $workdayRule->update($data);
            $this->sincronizarCapacidadPorFecha($workdayRule, $sucursal);
        });

        DayPolicy::flushCache($sucursal->id, $workdayRule->fecha->format('Y-m-d'));

        return redirect()->route('admin.workday_rules.index')->with('success', 'Regla y capacidad específica actualizadas.');
    }

    public function destroy(WorkdayRule $workdayRule)
    {
        $sucursal = $this->resolverSucursal();
        $fechaStr = $workdayRule->fecha->format('Y-m-d');

        DB::transaction(function () use ($workdayRule, $sucursal, $fechaStr): void {
            Capacidad::query()
                ->where('sucursal_id', $sucursal->id)
                ->whereNull('procedimiento_id')
                ->whereDate('fecha_especifica', $fechaStr)
                ->delete();

            $workdayRule->delete();
        });

        DayPolicy::flushCache($sucursal->id, $fechaStr);

        return back()->with('success', 'Regla eliminada.');
    }

    public function toggle(WorkdayRule $rule)
    {
        $sucursal      = $this->resolverSucursal();
        $rule->abierto = ! $rule->abierto;

        DB::transaction(function () use ($rule, $sucursal): void {
            $rule->save();
            $this->sincronizarCapacidadPorFecha($rule, $sucursal);
        });

        DayPolicy::flushCache($sucursal->id, $rule->fecha->format('Y-m-d'));

        if (request()->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'abierto' => $rule->abierto,
                'label'   => $rule->abierto ? 'Abierto' : 'Cerrado',
            ]);
        }

        return back()->with('success', 'Estado actualizado.');
    }

    private function sincronizarCapacidadPorFecha(WorkdayRule $rule, Sucursal $sucursal): void
    {
        $config   = Configuracion::first();
        $fechaStr = $rule->fecha->format('Y-m-d');

        $horaInicio = $rule->hora_inicio ?: ($config?->hora_inicio_global ?: '08:00:00');
        $horaFin    = $rule->corte_hora ?: ($config?->hora_corte_global ?: '15:30:00');
        $cupoMaximo = $rule->abierto
            ? (int) ($rule->capacidad ?? ($config?->capacidad_global ?? 150))
            : 0;

        Capacidad::updateOrCreate(
            [
                'sucursal_id'      => $sucursal->id,
                'procedimiento_id' => null,
                'fecha_especifica' => $fechaStr,
            ],
            [
                'dia_semana'  => null,
                'hora_inicio' => $this->normalizarHora($horaInicio) ?? '08:00:00',
                'hora_fin'    => $this->normalizarHora($horaFin) ?? '15:30:00',
                'cupo_maximo' => $cupoMaximo,
                'activo'      => (bool) $rule->abierto,
            ]
        );

        if (! $rule->abierto) {
            Bloqueo::updateOrCreate(
                [
                    'sucursal_id'      => $sucursal->id,
                    'procedimiento_id' => null,
                    'tipo'             => Bloqueo::TIPO_BLOQUEO,
                    'fecha_inicio'     => $fechaStr,
                    'fecha_fin'        => $fechaStr,
                ],
                [
                    'recurrente_anual' => false,
                    'motivo'           => $rule->motivo ?: 'Fecha cerrada por regla específica.',
                    'usuario_id'       => Auth::id(),
                    'activo'           => true,
                ]
            );
        }
    }

    private function resolverSucursal(): Sucursal
    {
        $user = Auth::user();

        return ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();
    }

    private function validarRegla(Request $request, ?WorkdayRule $workdayRule = null): array
    {
        $rules = [
            'fecha' => [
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
            $inicio = $request->input('hora_inicio');
            $corte  = $request->input('corte_hora');

            if (! empty($inicio) && ! empty($corte) && $corte <= $inicio) {
                $validator->errors()->add(
                    'corte_hora',
                    'La hora de cierre debe ser mayor que la hora de inicio.'
                );
            }

            $aperturaReserva = $request->input('hora_apertura_reserva');
            $cierreReserva   = $request->input('hora_cierre_reserva');

            if (! empty($aperturaReserva) && ! empty($cierreReserva) && $cierreReserva <= $aperturaReserva) {
                $validator->errors()->add(
                    'hora_cierre_reserva',
                    'La hora de cierre de reserva debe ser mayor que la hora de apertura de reserva.'
                );
            }
        });

        return $validator->validate();
    }

    private function normalizarHora(?string $hora): ?string
    {
        if (! empty($hora) && strlen($hora) === 5) {
            return $hora . ':00';
        }

        return $hora;
    }
}
