@extends('layouts.admin')

@section('title', 'Requisitos Documentales')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Catálogo de Requisitos</h2>
            <p class="text-xs text-slate-500">Requisitos informados al ciudadano según los servicios o trámites vinculados.</p>
        </div>
        <a
            href="{{ route('admin.requisitos.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
        >
            + Nuevo Requisito
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Descripción del Requisito</th>
                        <th>Servicios Vinculados</th>
                        <th>Estado</th>
                        <th>Creado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requisitos as $requisito)
                        @php
                            $nombresServicios = $requisito->servicios->pluck('nombre')->all();
                            if (empty($nombresServicios) && $requisito->servicio) {
                                $nombresServicios = [$requisito->servicio->nombre];
                            }
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500">#{{ $requisito->id }}</td>
                            <td class="font-medium text-slate-900">{{ $requisito->nombre }}</td>
                            <td class="text-xs text-slate-600">
                                @if(! empty($nombresServicios))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($nombresServicios as $nomSrv)
                                            <span class="px-2 py-0.5 rounded-md bg-salvia-50 text-salvia-800 border border-salvia-200 font-medium">
                                                {{ $nomSrv }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400">Sin asignar</span>
                                @endif
                            </td>
                            <td>
                                @if($requisito->activo)
                                    <span class="badge-estado atendido">Activo</span>
                                @else
                                    <span class="badge-estado cancelado">Inactivo</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-500">
                                {{ optional($requisito->created_at)->format('d/m/Y H:i') }}
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.requisitos.edit', $requisito) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition"
                                    >
                                        Editar
                                    </a>

                                    @if($requisito->activo)
                                        <form method="POST" action="{{ route('admin.requisitos.deactivate', $requisito) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-arena-100 hover:bg-arena-200 text-arena-700 text-xs font-semibold transition">
                                                Desactivar
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.requisitos.activate', $requisito) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-salvia-50 hover:bg-salvia-100 text-salvia-700 text-xs font-semibold transition">
                                                Activar
                                            </button>
                                        </form>
                                    @endif

                                    <form
                                        method="POST"
                                        action="{{ route('admin.requisitos.destroy', $requisito) }}"
                                        data-confirm="¿Confirma eliminar este requisito?"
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
                            <td colspan="6" class="text-center py-10 text-sm text-slate-500">
                                No hay requisitos registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $requisitos->links() }}
        </div>
    </div>
</div>
@endsection
