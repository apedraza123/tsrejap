@extends($operadorMode ? 'layouts.operador' : 'layouts.admin')

@section('title', $operadorMode ? 'Listado y Filtros de Hoy' : 'Gestión y Búsqueda de Fichas')

@section('content')
@php
    $operadorMode = $operadorMode ?? false;
    $user = auth()->user();
    $hoy  = now()->toDateString();
    $baseRouteCsv = $operadorMode ? 'operador.fichas.csv_gestion' : 'admin.fichas.csv';
    $baseRoutePdf = $operadorMode ? 'operador.fichas.pdf_gestion' : 'admin.fichas.pdf';
    $resetRoute   = $operadorMode ? route('operador.fichas.index') : route('admin.fichas.index');
@endphp

<div
    id="admin-fichas-config"
    class="space-y-5"
    data-estados='@json($estados->pluck("nombre", "id"))'
    data-operador-mode="{{ $operadorMode ? '1' : '0' }}"
    data-url-csv="{{ route($baseRouteCsv) }}"
    data-url-pdf="{{ route($baseRoutePdf) }}"
>
    {{-- Tarjeta de filtros --}}
    <form method="GET" class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="f_fecha_desde" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Desde</label>
                <input
                    id="f_fecha_desde"
                    type="date"
                    name="fecha_desde"
                    value="{{ $operadorMode ? $hoy : request('fecha_desde') }}"
                    {{ $operadorMode ? 'disabled' : '' }}
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 disabled:bg-slate-100"
                >
                @if($operadorMode)
                    <input type="hidden" name="fecha_desde" value="{{ $hoy }}">
                @endif
            </div>

            <div>
                <label for="f_fecha_hasta" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Hasta</label>
                <input
                    id="f_fecha_hasta"
                    type="date"
                    name="fecha_hasta"
                    value="{{ $operadorMode ? $hoy : request('fecha_hasta') }}"
                    {{ $operadorMode ? 'disabled' : '' }}
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 disabled:bg-slate-100"
                >
                @if($operadorMode)
                    <input type="hidden" name="fecha_hasta" value="{{ $hoy }}">
                @endif
            </div>

            <div>
                <label for="f_estado_id" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Estado</label>
                <select id="f_estado_id" name="estado_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    <option value="">Todos los estados</option>
                    @foreach($estados as $e)
                        <option value="{{ $e->id }}" {{ (string) request('estado_id') === (string) $e->id ? 'selected' : '' }}>
                            {{ $e->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="f_servicio_id" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Servicio / Trámite</label>
                <select id="f_servicio_id" name="servicio_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    <option value="">Todos los servicios</option>
                    @foreach($servicios as $s)
                        <option value="{{ $s->id }}" {{ (string) request('servicio_id') === (string) $s->id ? 'selected' : '' }}>
                            {{ $s->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="f_tipo_persona" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Prioridad</label>
                <select id="f_tipo_persona" name="tipo_persona" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    <option value="">Todas las categorías</option>
                    @foreach($tiposPersonas as $tp)
                        <option value="{{ $tp->sigla }}" {{ request('tipo_persona') === $tp->sigla ? 'selected' : '' }}>
                            {{ $tp->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="f_atendido_por" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Atendido por</label>
                @if($operadorMode)
                    <select id="f_atendido_por" class="w-full rounded-lg border-slate-300 text-sm bg-slate-100" disabled>
                        <option value="{{ $user->id }}" selected>{{ $user->name }}</option>
                    </select>
                @else
                    <select id="f_atendido_por" name="atendido_por" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                        <option value="">Todos los operadores</option>
                        @foreach($usuarios as $u)
                            <option value="{{ $u->id }}" {{ (string) request('atendido_por') === (string) $u->id ? 'selected' : '' }}>
                                {{ $u->name }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div>
                <label for="f_ci" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Documento (CI / Pasaporte)</label>
                <input
                    id="f_ci"
                    type="text"
                    name="ci"
                    value="{{ request('ci') }}"
                    placeholder="Ej: 8383001"
                    maxlength="25"
                    class="w-full rounded-lg border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600"
                >
            </div>

            <div>
                <label for="f_verify_code" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Cód. Verificación</label>
                <input
                    id="f_verify_code"
                    type="text"
                    name="verify_code"
                    value="{{ request('verify_code') }}"
                    placeholder="Ej: NQCDYSRE06"
                    maxlength="20"
                    data-alnum-upper
                    class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-salvia-600 focus:ring-salvia-600"
                >
            </div>
        </div>

        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
                >
                    Aplicar Filtros
                </button>
                <a
                    href="{{ $resetRoute }}"
                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
                >
                    Limpiar
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    id="btnExportarCsv"
                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-salvia-50 hover:bg-salvia-100 text-salvia-800 border border-salvia-200 text-xs font-bold transition"
                >
                    Exportar CSV
                </button>
                <button
                    type="button"
                    id="btnExportarPdf"
                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-arena-100 hover:bg-arena-200 text-arena-800 border border-arena-300 text-xs font-bold transition"
                >
                    Reporte PDF
                </button>
            </div>
        </div>
    </form>

    {{-- Tabla responsiva --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th># Ficha</th>
                        <th>Ciudadano</th>
                        <th>Documento</th>
                        <th>Correo</th>
                        <th>Servicio</th>
                        <th>Estado</th>
                        <th>Atendido por</th>
                        <th>Cód. Externo</th>
                        <th>Verificación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fichas as $f)
                        @php
                            $prioridadNum = (int) ($f->tipoPersona->prioridad ?? 9);
                            $esPreferencial = $prioridadNum < 5;
                            $estadoNom = $f->estado->nombre ?? 'Pendiente';
                            $estadoClass = mb_strtolower(trim($estadoNom), 'UTF-8');
                            $nombreCompleto = trim(($f->persona->nombre ?? '') . ' ' . ($f->persona->apellido_paterno ?? '') . ' ' . ($f->persona->apellido_materno ?? ''));
                            $docCompleto = ($f->persona->ci ?? '') . ($f->persona?->ci_ext ? ' - ' . $f->persona->ci_ext : '');
                        @endphp
                        <tr data-row-id="{{ $f->id }}">
                            <td class="whitespace-nowrap text-slate-600">
                                {{ optional($f->fecha_reserva)->format('d/m/Y') ?? $f->fecha_reserva }}
                            </td>
                            <td>
                                <span class="ficha-chip {{ $esPreferencial ? 'ficha-chip-preferencial' : 'ficha-chip-general' }}">
                                    {{ $f->codigo_completo }}
                                </span>
                            </td>
                            <td class="font-medium text-slate-900">
                                {{ $nombreCompleto }}
                            </td>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-700">
                                {{ $docCompleto }}
                            </td>
                            <td class="text-xs text-slate-600 max-w-[180px] truncate" title="{{ $f->persona->email ?? '' }}">
                                {{ $f->persona->email ?? '—' }}
                            </td>
                            <td class="text-xs text-slate-700">
                                {{ $f->servicio->nombre ?? '—' }}
                            </td>
                            <td>
                                <span class="badge-estado {{ $estadoClass }}">
                                    {{ $estadoNom }}
                                </span>
                            </td>
                            <td class="cell-atendido-por text-xs text-slate-600">
                                @if($f->atendidoPor)
                                    {{ $f->atendidoPor->name }}
                                @elseif($f->operadorAsignado)
                                    <span class="text-arena-700 font-medium">{{ $f->operadorAsignado->name }} (Revisión)</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($f->codigo_apostilla)
                                    <span class="font-mono text-xs font-bold text-salvia-800">{{ $f->codigo_apostilla }}</span>
                                @else
                                    <span class="text-xs text-slate-400">No requiere</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($f->verify_code)
                                    <a
                                        href="{{ route('verificar.show', $f->verify_code) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="font-mono text-xs font-semibold text-salvia-700 hover:underline"
                                    >
                                        {{ $f->verify_code }}
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="btn-ver inline-flex items-center px-2.5 py-1.5 rounded-lg bg-salvia-50 hover:bg-salvia-600 text-salvia-800 hover:text-white border border-salvia-200 text-xs font-bold transition"
                                        data-url="{{ route('fichas.update', $f->id) }}"
                                        data-estado-id="{{ $f->estado_id }}"
                                        data-num-ficha="{{ $f->codigo_completo }}"
                                        data-persona="{{ $nombreCompleto }}"
                                        data-fecha="{{ optional($f->fecha_reserva)->format('d/m/Y') ?? \Carbon\Carbon::parse($f->fecha_reserva)->format('d/m/Y') }}"
                                        data-ci="{{ $docCompleto }}"
                                    >
                                        Estado
                                    </button>

                                    @if(! empty($f->signed_pdf_url))
                                        <a
                                            href="{{ $f->signed_pdf_url }}"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-arena-50 hover:bg-arena-200 text-arena-700 border border-arena-300 text-xs font-bold transition"
                                            title="Descargar comprobante PDF firmado"
                                        >
                                            PDF
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-10 text-sm text-slate-500">
                                No se encontraron fichas con los criterios seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $fichas->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/adminFichas.js'])
@endpush
