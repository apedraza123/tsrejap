@extends('layouts.admin')

@section('title', 'Capacidades y Reglas por Fecha')

@section('content')
@php
    $diasNombres = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        0 => 'Domingo',
    ];
@endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Capacidades Semanales Base de la Sucursal --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    Capacidades Semanales — {{ $sucursal->nombre ?? 'Oficina Central' }} ({{ $sucursal->departamento ?? 'Cochabamba' }})
                </h2>
                <p class="text-xs text-slate-500">Cupo diario base y horario de atención por día de la semana.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Día</th>
                        <th>Habilitado</th>
                        <th>Inicio Atención</th>
                        <th>Fin Atención</th>
                        <th>Cupo Máximo</th>
                        <th>Guardar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($capacidadesSemanales as $cap)
                        @php $fId = 'form-cap-sem-' . $cap->id; @endphp
                        <tr>
                            <td class="font-bold text-slate-900">
                                <form id="{{ $fId }}" method="POST" action="{{ route('admin.workday_rules.capacidad_semanal', $cap) }}">
                                    @csrf
                                    @method('PUT')
                                </form>
                                {{ $diasNombres[$cap->dia_semana] ?? ('Día ' . $cap->dia_semana) }}
                            </td>
                            <td>
                                <select form="{{ $fId }}" name="activo" class="rounded-lg border-slate-300 text-xs py-1.5 focus:border-salvia-600 focus:ring-salvia-600">
                                    <option value="1" {{ $cap->activo ? 'selected' : '' }}>Abierto</option>
                                    <option value="0" {{ ! $cap->activo ? 'selected' : '' }}>Cerrado</option>
                                </select>
                            </td>
                            <td>
                                <input
                                    form="{{ $fId }}"
                                    type="time"
                                    name="hora_inicio"
                                    value="{{ substr((string) $cap->hora_inicio, 0, 5) }}"
                                    required
                                    class="rounded-lg border-slate-300 text-xs py-1.5 focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </td>
                            <td>
                                <input
                                    form="{{ $fId }}"
                                    type="time"
                                    name="hora_fin"
                                    value="{{ substr((string) $cap->hora_fin, 0, 5) }}"
                                    required
                                    class="rounded-lg border-slate-300 text-xs py-1.5 focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </td>
                            <td>
                                <input
                                    form="{{ $fId }}"
                                    type="number"
                                    name="cupo_maximo"
                                    min="0"
                                    max="2000"
                                    value="{{ $cap->cupo_maximo }}"
                                    required
                                    class="w-24 rounded-lg border-slate-300 text-xs py-1.5 focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </td>
                            <td>
                                <button
                                    form="{{ $fId }}"
                                    type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold transition"
                                >
                                    Actualizar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-6 text-xs text-slate-500">
                                No se encontraron capacidades semanales configuradas para esta sucursal.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- 2. Excepciones y Reglas por Fecha Específica --}}
    <section class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Excepciones por Fecha Específica</h2>
                <p class="text-xs text-slate-500">Sobrescribe capacidad u horario en fechas puntuales con mayor precedencia que el horario semanal.</p>
            </div>
            <a
                href="{{ route('admin.workday_rules.create') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
            >
                + Nueva Regla por Fecha
            </a>
        </div>

        <form method="GET" class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-3">
            <div>
                <label for="w_desde" class="block text-xs font-bold uppercase text-slate-600 mb-1">Desde</label>
                <input id="w_desde" type="date" name="desde" value="{{ request('desde') }}" class="rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
            </div>
            <div>
                <label for="w_hasta" class="block text-xs font-bold uppercase text-slate-600 mb-1">Hasta</label>
                <input id="w_hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold uppercase tracking-wider transition">
                Filtrar
            </button>
            @if(request()->anyFilled(['desde', 'hasta']))
                <a href="{{ route('admin.workday_rules.index') }}" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Limpiar
                </a>
            @endif
        </form>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Abierto</th>
                            <th>Ap. Reserva</th>
                            <th>Cierre Reserva</th>
                            <th>Inicio Atención</th>
                            <th>Corte Atención</th>
                            <th>Capacidad</th>
                            <th>Motivo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $r)
                            <tr>
                                <td class="whitespace-nowrap font-mono font-semibold text-slate-900">{{ $r->fecha->format('d/m/Y') }}</td>
                                <td>
                                    @if($r->abierto)
                                        <span class="badge-estado atendido">Sí</span>
                                    @else
                                        <span class="badge-estado cancelado">No</span>
                                    @endif
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ ! is_null($r->hora_apertura_reserva) ? \Carbon\Carbon::parse($r->hora_apertura_reserva)->format('H:i') : 'Global (' . \Carbon\Carbon::parse($defaults['hora_apertura_reserva'])->format('H:i') . ')' }}
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ ! is_null($r->hora_cierre_reserva) ? \Carbon\Carbon::parse($r->hora_cierre_reserva)->format('H:i') : 'Global (' . \Carbon\Carbon::parse($defaults['hora_cierre_reserva'])->format('H:i') . ')' }}
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ ! is_null($r->hora_inicio) ? \Carbon\Carbon::parse($r->hora_inicio)->format('H:i') : 'Global (' . \Carbon\Carbon::parse($defaults['hora_inicio'])->format('H:i') . ')' }}
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ ! is_null($r->corte_hora) ? \Carbon\Carbon::parse($r->corte_hora)->format('H:i') : 'Global (' . \Carbon\Carbon::parse($defaults['corte_hora'])->format('H:i') . ')' }}
                                </td>
                                <td class="font-semibold text-slate-800">
                                    {{ ! is_null($r->capacidad) ? $r->capacidad : 'Global (' . $defaults['capacidad'] . ')' }}
                                </td>
                                <td class="text-xs text-slate-600">{{ $r->motivo ?: '—' }}</td>
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('admin.workday_rules.edit', $r) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">
                                            Editar
                                        </a>
                                        <form
                                            action="{{ route('admin.workday_rules.destroy', $r) }}"
                                            method="POST"
                                            data-confirm="¿Eliminar esta regla específica?"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-xs font-semibold transition">
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-8 text-sm text-slate-500">
                                    Sin reglas específicas por fecha registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                {{ $rules->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
