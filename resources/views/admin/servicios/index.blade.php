@extends('layouts.admin')

@section('title', 'Servicios y Procedimientos')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Catálogo de Servicios y Trámites</h2>
            <p class="text-xs text-slate-500">Parametrización de tiempos por ficha, entrega, código externo y requisitos asociados.</p>
        </div>
        <a
            href="{{ route('admin.servicios.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
        >
            + Nuevo Servicio
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre del Servicio</th>
                        <th>Estado</th>
                        <th>Parámetros</th>
                        <th>Código Externo</th>
                        <th>Requisitos</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($servicios as $servicio)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs font-bold text-slate-700">
                                {{ $servicio->codigo }}
                            </td>
                            <td>
                                <div class="font-semibold text-slate-900">{{ $servicio->nombre }}</div>
                                <div class="text-xs text-slate-500 max-w-xs truncate" title="{{ $servicio->descripcion }}">
                                    {{ $servicio->descripcion }}
                                </div>
                            </td>
                            <td>
                                @if($servicio->activo)
                                    <span class="badge-estado atendido">Activo</span>
                                @else
                                    <span class="badge-estado cancelado">Inactivo</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-600">
                                <div><strong>{{ $servicio->minutos_por_ficha ?? 2 }} min</strong> / ficha</div>
                                <div>Entrega: <strong>{{ $servicio->dias_entrega ?? 3 }} días</strong></div>
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                @if($servicio->requiere_codigo_externo)
                                    <span class="px-2 py-0.5 rounded bg-arena-100 text-arena-700 font-semibold">
                                        Sí ({{ $servicio->vigencia_codigo_horas ?? 120 }}h)
                                    </span>
                                @else
                                    <span class="text-slate-400">No requiere</span>
                                @endif
                            </td>
                            <td class="text-xs text-slate-600">
                                <span class="font-semibold text-slate-800">{{ $servicio->requisitos->count() }}</span> requisito(s)
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('admin.servicios.edit', $servicio) }}"
                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition"
                                    >
                                        Editar
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.servicios.destroy', $servicio) }}"
                                        data-confirm="¿Desea eliminar o desactivar este servicio?"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-xs font-semibold transition"
                                        >
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-sm text-slate-500">
                                No hay servicios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $servicios->links() }}
        </div>
    </div>
</div>
@endsection
