@extends('layouts.operador')

@section('title', 'Atención de Fichas de Hoy')

@section('content')
@php
    $idPendiente = optional($estados->firstWhere('nombre', 'Pendiente'))->id;
    $idAtendido  = optional($estados->firstWhere('nombre', 'Atendido'))->id;
    $esAdmin     = auth()->user()->hasRole('Administrador') || auth()->user()->hasRole('admin');
    $miId        = auth()->id();
@endphp

<div
    id="operador-panel-config"
    class="space-y-5"
    data-estados='@json($estados->pluck("nombre", "id"))'
    data-mi-id="{{ $miId }}"
    data-es-admin="{{ $esAdmin ? '1' : '0' }}"
    data-url-siguiente="{{ route('fichas.atenderSiguiente') }}"
    data-url-polling="{{ route('operador.fichas.polling') }}"
    data-url-fichas-base="{{ url('fichas') }}"
    data-url-verificar-base="{{ url('verificar') }}"
    data-ultima-consulta="{{ now()->toDateTimeString() }}"
>
    {{-- KPIs del turno --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 border-l-4 border-l-salvia-600 rounded-xl p-4 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">En Espera Total</h2>
            <div id="kpi-espera-total" class="mt-1 text-3xl font-extrabold text-slate-900">{{ $esperandoTotal }}</div>
        </div>

        <div class="bg-white border border-slate-200 border-l-4 border-l-arena-500 rounded-xl p-4 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wide text-arena-700">Mis Prioritarios Atendidos</h2>
            <div id="kpi-prioritarios-hoy" class="mt-1 text-3xl font-extrabold text-arena-700">{{ $prioritariosEspera }}</div>
        </div>

        <div class="bg-white border border-slate-200 border-l-4 border-l-salvia-500 rounded-xl p-4 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wide text-salvia-700">Mis Atendidos Hoy</h2>
            <div id="kpi-atendidos-hoy" class="mt-1 text-3xl font-extrabold text-salvia-700">{{ $misAtendidosHoy }}</div>
        </div>
    </div>

    {{-- Barra de búsqueda en vivo + botón de llamado --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <x-ci-live-filter :oneField="true" :suggestUrl="route('operador.fichas.suggest')" />

        <button
            type="button"
            id="btnAtenderSiguiente"
            class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-bold shadow-sm transition disabled:opacity-60"
        >
            Llamar Siguiente Ficha
        </button>
    </div>

    {{-- Tabla responsiva de fichas de hoy --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        @if($fichas->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                No hay fichas registradas para el día de hoy con los criterios actuales.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="adm-table tabla-fichas">
                    <thead>
                        <tr>
                            <th># Ficha</th>
                            <th>Ciudadano</th>
                            <th>Documento</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Cód. Externo</th>
                            <th>Verificación</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fichas as $ficha)
                            @php
                                $prioridadNum = (int) ($ficha->tipoPersona->prioridad ?? 99);
                                $esPreferencial = $prioridadNum < 5;
                                $estadoNom = $ficha->estado->nombre ?? 'Pendiente';
                                $estadoClass = mb_strtolower(trim($estadoNom), 'UTF-8');
                                $nombreCiudadano = trim(($ficha->persona->nombre ?? '') . ' ' . ($ficha->persona->apellido_paterno ?? '') . ' ' . ($ficha->persona->apellido_materno ?? ''));
                                $ciCompleto = trim(($ficha->persona->ci ?? '') . (! empty($ficha->persona->ci_ext) ? ' - ' . $ficha->persona->ci_ext : ''));
                            @endphp
                            <tr data-row-id="{{ $ficha->id }}" data-prioridad="{{ $prioridadNum }}">
                                <td>
                                    <span class="ficha-chip {{ $esPreferencial ? 'ficha-chip-preferencial' : 'ficha-chip-general' }}">
                                        {{ $ficha->codigo_completo }}
                                    </span>
                                </td>
                                <td class="font-medium text-slate-900">
                                    {{ $nombreCiudadano }}
                                </td>
                                <td class="whitespace-nowrap font-mono text-xs text-slate-700">
                                    {{ $ciCompleto }}
                                </td>
                                <td class="whitespace-nowrap text-slate-600">
                                    {{ \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y') }}
                                </td>
                                <td>
                                    <span class="badge-estado {{ $estadoClass }}">
                                        {{ $estadoNom }}
                                    </span>
                                    <div class="operador-info text-[11px] font-semibold text-arena-700 mt-1">
                                        @if($ficha->operador_asignado_id && $ficha->operador_asignado_id != $miId)
                                            {{ $ficha->operadorAsignado->name ?? '' }}
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    @if($ficha->codigo_apostilla)
                                        <span class="font-mono font-bold text-salvia-800">{{ $ficha->codigo_apostilla }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">No requiere</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if($ficha->verify_code)
                                        <a
                                            href="{{ route('verificar.show', $ficha->verify_code) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="font-mono text-xs font-semibold text-salvia-700 hover:underline"
                                        >
                                            {{ $ficha->verify_code }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="btn-ver inline-flex items-center px-3 py-1.5 rounded-lg bg-salvia-50 hover:bg-salvia-600 text-salvia-800 hover:text-white border border-salvia-200 text-xs font-bold transition"
                                        data-url="{{ route('fichas.update', $ficha->id) }}"
                                        data-tipo-doc="{{ $ficha->persona->tipoDocumento->sigla ?? 'CI' }}"
                                        data-estado-id="{{ $ficha->estado_id }}"
                                        data-asignado-id="{{ $ficha->operador_asignado_id ?? '' }}"
                                        data-persona="{{ $nombreCiudadano }}"
                                        data-fecha="{{ \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y') }}"
                                        data-codigo-ver="{{ $ficha->verify_code }}"
                                        data-num-ficha="{{ $ficha->codigo_completo }}"
                                        data-ci="{{ $ciCompleto }}"
                                        data-apostilla="{{ $ficha->codigo_apostilla ?? '' }}"
                                    >
                                        Atender / Ver
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                {{ $fichas->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/operadorPanel.js'])
@endpush
