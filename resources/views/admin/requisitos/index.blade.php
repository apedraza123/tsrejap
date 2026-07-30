@extends('layouts.admin')
@section('title', 'Requisitos')

@section('content')
<div class="adm-container">
    <h1 class="h1">Requisitos</h1>

    @if(session('success'))
        <div class="card" style="border-left:4px solid #10b981; margin-bottom:14px;">
            {{ session('success') }}
        </div>
    @endif

    <div style="margin-bottom:14px; display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('admin.requisitos.create') }}" class="btn-logout" style="background:#2563eb">+ Crear requisito</a>
    </div>

    <div class="card" style="overflow-x:auto">
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th style="white-space:nowrap">ID</th>
                    <th>Nombre</th>
                    <th>Servicio</th>
                    <th>Activo</th>
                    <th style="white-space:nowrap">Creado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requisitos as $requisito)
                    <tr>
                        <td>{{ $requisito->id }}</td>
                        <td>{{ $requisito->nombre }}</td>
                        <td>{{ $requisito->servicio?->nombre ?? 'Sin servicio' }}</td>
                        <td>{{ $requisito->activo ? 'Sí' : 'No' }}</td>
                        <td>{{ optional($requisito->created_at)->format('Y-m-d H:i') }}</td>
                        <td style="white-space:nowrap; display:flex; gap:8px;">
                            <a href="{{ route('admin.requisitos.edit', $requisito) }}" class="btn-logout" style="background:#111">Editar</a>

                            {{-- Eliminar --}}
                            <form method="POST" action="{{ route('admin.requisitos.destroy', $requisito) }}"
                                  onsubmit="return confirm('¿Eliminar requisito?');">
                                @csrf @method('DELETE')
                                <button class="btn-logout" style="background:#b91c1c">Eliminar</button>
                            </form>

                            {{-- Activar/Desactivar --}}
                            @if($requisito->activo)
                                <form method="POST" action="{{ route('admin.requisitos.deactivate', $requisito) }}">
                                    @csrf
                                    <button class="btn-logout" style="background:#f59e0b">Desactivar</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.requisitos.activate', $requisito) }}">
                                    @csrf
                                    <button class="btn-logout" style="background:#10b981">Activar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No hay requisitos disponibles.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:10px">
        {{ $requisitos->links() }}
    </div>
</div>
@endsection