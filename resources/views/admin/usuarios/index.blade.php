@extends('layouts.admin')
@section('title','Usuarios')

@section('content')
<div class="adm-container">
  <h1 class="h1">Usuarios</h1>

  @if(session('success'))
    <div class="card" style="border-left:4px solid #10b981; margin-bottom:14px; padding: 10px;">{{ session('success') }}</div>
  @endif

  @if(session('error'))
    <div class="card" style="border-left:4px solid #ef4444; margin-bottom:14px; padding: 10px; color: #b91c1c;">{{ session('error') }}</div>
  @endif

  <div style="margin-bottom:14px; display:flex; gap:10px; flex-wrap:wrap;">
    <a href="{{ route('admin.usuarios.create') }}" class="btn-logout" style="background:#2563eb; text-decoration: none;">+ Crear usuario</a>
  </div>

  <div class="card" style="overflow-x:auto">
    <table class="tabla-datos">
      <thead>
        <tr>
          <th style="white-space:nowrap">ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Rol</th>
          <th style="white-space:nowrap">Creado</th>
          <th style="width:1%">Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($usuarios as $u)
          <tr>
            <td>{{ $u->id }}</td>
            <td>{{ $u->name }}</td>
            <td>{{ $u->email }}</td>
            <td>{{ $u->getRoleNames()->implode(', ') ?: '—' }}</td>
            <td>{{ optional($u->created_at)->format('Y-m-d H:i') }}</td>
            
            <td style="white-space:nowrap;">
    <div style="display: flex; gap: 8px; align-items: center;">
        
        {{-- 1. Botón Editar (Siempre visible) --}}
        <a href="{{ route('admin.usuarios.edit', $u->id) }}" class="btn-logout" style="background:#111; font-size: 12px; text-decoration: none;">Editar</a>

        {{-- 2. Botón Activar/Desactivar (Solo si NO soy yo mismo) --}}
        @if(auth()->id() !== $u->id)
            <form action="{{ route('admin.usuarios.toggle-active', $u->id) }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" 
                        style="background-color: {{ $u->active ? '#f39c12' : '#27ae60' }}; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; min-width: 90px;">
                    {{ $u->active ? 'Desactivar' : 'Activar' }}
                </button>
            </form>

            {{-- 3. Botón Eliminar (Solo si NO soy yo mismo) --}}
            <form method="POST" action="{{ route('admin.usuarios.destroy', $u->id) }}"
                  onsubmit="return confirm('¿Seguro que deseas eliminar permanentemente?');" style="margin:0;">
                @csrf @method('DELETE')
                <button class="btn-logout" style="background:#b91c1c; font-size: 12px;">Eliminar</button>
            </form>
        @else
            {{-- Etiqueta visual para tu propia cuenta --}}
            <span style="font-size: 11px; color: #6b7280; font-style: italic;">(Cuenta actual)</span>
        @endif

    </div>
</td>
          </tr>
        @empty
          <tr><td colspan="6">No hay usuarios.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div style="margin-top:10px">
    {{ $usuarios->links() }}
  </div>
</div>
@endsection