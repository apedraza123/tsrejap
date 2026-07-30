@extends('layouts.admin')
@section('title', 'Servicios')

@section('content')
<div class="adm-container">
  <h1 class="h1">Servicios</h1>

  @if(session('success'))
    <div class="card" style="border-left:4px solid #10b981; margin-bottom:14px;">{{ session('success') }}</div>
  @endif

  <div style="margin-bottom:14px; display:flex; gap:10px; flex-wrap:wrap;">
    <a href="{{ route('admin.servicios.create') }}" class="btn-logout" style="background:#2563eb">+ Crear servicio</a>
  </div>

  <div class="card" style="overflow-x:auto">
    <table class="tabla-datos">
      <thead>
        <tr>
          <th style="white-space:nowrap">ID</th>
          <th>Nombre del Servicio</th>
          <th>Requisitos</th>
          <th style="white-space:nowrap">Creado</th>
          <th style="width:1%">Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($servicios as $servicio)
          <tr>
            <td>{{ $servicio->id }}</td>
            <td>{{ $servicio->nombre }}</td>
            <td>
              @foreach($servicio->requisitos as $requisito)
                <span>{{ $requisito->nombre }}</span><br>
              @endforeach
            </td>
            <td>{{ optional($servicio->created_at)->format('Y-m-d H:i') }}</td>
            <td style="white-space:nowrap; display:flex; gap:8px;">
              <a href="{{ route('admin.servicios.edit', $servicio) }}" class="btn-logout" style="background:#111">Editar</a>

              {{-- (Opcional) Eliminar --}}
              <form method="POST" action="{{ route('admin.servicios.destroy', $servicio) }}"
                    onsubmit="return confirm('¿Eliminar servicio?');">
                @csrf @method('DELETE')
                <button class="btn-logout" style="background:#b91c1c">Eliminar</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="5">No hay servicios disponibles.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div style="margin-top:10px">
    {{ $servicios->links() }}
  </div>
</div>
@endsection