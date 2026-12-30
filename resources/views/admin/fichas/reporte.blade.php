@extends(auth()->user()->hasRole('Operador') ? 'layouts.operador' : 'layouts.admin')

@section('title', 'Reportes y Estadísticas de Fichas')

@section('content')
@php
    $esOperador = auth()->check() && auth()->user()->hasRole('Operador');
    $hoyISO     = now()->toDateString();

    $totalPendientes = $rows->sum('pendientes');
    $totalAtendidas  = $rows->sum('atendidas');
    $totalRevision   = $rows->sum('revision');
    $totalCanceladas = $rows->sum('canceladas');
    $granTotal       = $rows->sum('total');

    $porcentajePartic = ($esOperador && ($totalGlobal ?? 0) > 0)
        ? round(($granTotal / $totalGlobal) * 100)
        : 100;

    $routeCsv = $esOperador ? route('operador.fichas.csv') : route('admin.fichas.reporte_csv');
    $routePdf = $esOperador ? route('operador.reportes.pdf_gerencial') : route('admin.reportes.pdf_gerencial');
@endphp

<div
    id="admin-reporte-config"
    class="space-y-6"
    data-url-csv="{{ $routeCsv }}"
    data-url-pdf="{{ $routePdf }}"
>
    {{-- 1. Indicadores KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 border-t-4 border-t-slate-800 rounded-xl p-4 shadow-sm">
            @if($esOperador)
                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Mis Fichas / Global</span>
                <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-slate-900">{{ $granTotal }}</span>
                    <span class="text-sm text-slate-400">/ {{ $totalGlobal ?? $granTotal }}</span>
                </div>
                <progress class="adm-progress mt-2" value="{{ $porcentajePartic }}" max="100"></progress>
                <div class="text-[11px] text-slate-500 mt-1">Participación: {{ $porcentajePartic }}%</div>
            @else
                <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Total Registradas</span>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $granTotal }}</div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 border-t-4 border-t-salvia-600 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-salvia-700">Atendidas</span>
            <div class="mt-2 text-2xl font-extrabold text-salvia-700">{{ $totalAtendidas }}</div>
        </div>

        <div class="bg-white border border-slate-200 border-t-4 border-t-arena-500 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-arena-700">Pendientes / En Revisión</span>
            <div class="mt-2 text-2xl font-extrabold text-arena-700">{{ $totalPendientes + $totalRevision }}</div>
        </div>

        <div class="bg-white border border-slate-200 border-t-4 border-t-salvia-500 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Tasa de Atención</span>
            <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $eficiencia ?? 0 }}%</div>
        </div>
    </div>

    {{-- 2. Filtros y exportación --}}
    <form method="GET" class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label for="rep_nivel" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Agrupación</label>
                <select id="rep_nivel" name="nivel" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    @foreach(['fecha' => 'Por día', 'mes' => 'Por mes', 'anio' => 'Por año'] as $k => $lbl)
                        <option value="{{ $k }}" {{ request('nivel', 'fecha') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rep_desde" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Desde</label>
                <input
                    id="rep_desde"
                    type="date"
                    name="fecha_desde"
                    value="{{ request('fecha_desde', $esOperador ? $hoyISO : '') }}"
                    {{ $esOperador ? 'readonly' : '' }}
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 read-only:bg-slate-100"
                >
            </div>

            <div>
                <label for="rep_hasta" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Hasta</label>
                <input
                    id="rep_hasta"
                    type="date"
                    name="fecha_hasta"
                    value="{{ request('fecha_hasta', $esOperador ? $hoyISO : '') }}"
                    {{ $esOperador ? 'readonly' : '' }}
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 read-only:bg-slate-100"
                >
            </div>

            <div>
                <label for="rep_servicio" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Servicio</label>
                <select id="rep_servicio" name="servicio_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    <option value="">Todos los servicios</option>
                    @foreach($servicios as $s)
                        <option value="{{ $s->id }}" {{ (string) request('servicio_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rep_prioridad" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Prioridad</label>
                <select id="rep_prioridad" name="tipo_persona" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    <option value="">Todas las categorías</option>
                    @foreach($tiposPersonas as $tp)
                        <option value="{{ $tp->sigla }}" {{ request('tipo_persona') === $tp->sigla ? 'selected' : '' }}>{{ $tp->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <button type="submit" class="px-4 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Actualizar Reporte
            </button>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    id="btnReporteCsv"
                    class="px-3.5 py-2 rounded-lg bg-salvia-50 hover:bg-salvia-100 text-salvia-800 border border-salvia-200 text-xs font-bold transition"
                >
                    Exportar CSV
                </button>
                <button
                    type="button"
                    id="btnReportePdf"
                    class="px-3.5 py-2 rounded-lg bg-arena-100 hover:bg-arena-200 text-arena-800 border border-arena-300 text-xs font-bold transition"
                >
                    Descargar PDF Gerencial
                </button>
            </div>
        </div>
    </form>

    {{-- 3. Tabla de resumen por periodo --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Periodo ({{ ucfirst($nivel) }})</th>
                        <th>Pendientes</th>
                        <th>En Revisión</th>
                        <th>Atendidas</th>
                        <th>Canceladas</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td class="font-bold text-slate-900">{{ $r->grupo }}</td>
                            <td class="font-mono text-slate-700">{{ $r->pendientes }}</td>
                            <td class="font-mono font-semibold text-sky-700">{{ $r->revision }}</td>
                            <td class="font-mono font-semibold text-salvia-700">{{ $r->atendidas }}</td>
                            <td class="font-mono font-semibold text-red-700">{{ $r->canceladas }}</td>
                            <td class="font-mono font-extrabold text-slate-900 bg-slate-50">{{ $r->total }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-sm text-slate-500">
                                Sin registros para el periodo seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. Distribución por categoría y Top Operadores --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2">
                Distribución por Categoría de Atención
            </h3>
            @php $totalGrafico = array_sum($distribucionPrioridad) ?: 1; @endphp
            <div class="space-y-3.5">
                @foreach($tiposPersonas as $tp)
                    @php
                        $valor = $distribucionPrioridad[$tp->sigla] ?? 0;
                        $porc  = ($valor / $totalGrafico) * 100;
                        $esPref = ($tp->prioridad ?? 10) < 5;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-slate-800">{{ $tp->nombre }} ({{ $tp->sigla }})</span>
                            <span class="font-mono text-slate-600">{{ $valor }} ({{ number_format($porc, 1) }}%)</span>
                        </div>
                        <progress
                            class="adm-progress {{ $esPref ? 'adm-progress-arena' : '' }}"
                            value="{{ round($porc, 1) }}"
                            max="100"
                        ></progress>
                    </div>
                @endforeach
            </div>
        </section>

        @if(! $esOperador)
            <section class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2">
                    Productividad por Operador
                </h3>

                <div class="divide-y divide-slate-100">
                    @forelse($topPorUsuario as $index => $row)
                        <div class="py-2.5 flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-800">
                                <strong class="text-salvia-700 mr-1">#{{ $index + 1 }}</strong>
                                {{ $row->atendidoPor->name ?? 'Sin asignar' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-salvia-50 text-salvia-800 border border-salvia-200 text-xs font-bold">
                                {{ $row->cantidad }} atendidas
                            </span>
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-slate-400">
                            Sin atenciones registradas en este rango.
                        </div>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
