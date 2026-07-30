@extends('layouts.admin')
@section('title','Editar usuario')

@section('content')
<div class="adm-container">
  <h1 class="h1">Editar usuario</h1>

  @if($errors->any())
    <div class="card" style="border-left:4px solid #ef4444; margin-bottom:14px;">
      <ul style="margin:0; padding-left:18px;">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
      </ul>
    </div>
  @endif

  <form action="{{ route('admin.usuarios.update', ['usuario' => $user->id]) }}" method="POST" class="card" style="max-width:640px;">
    @csrf @method('PUT')
    <div style="display:grid; gap:12px;">
      <div>
        <label>Nombre</label>
        <input type="text" name="name" value="{{ old('name',$user->name) }}" required
               style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px">
      </div>
      <div>
        <label>Correo</label>
        <input type="email" name="email" value="{{ old('email',$user->email) }}" required
               style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div>
          <label>Nueva contraseña (opcional)</label>
          <input type="password" name="password"
                 style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px">
        </div>
        <div>
          <label>Confirmar contraseña</label>
          <input type="password" name="password_confirmation"
                 style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px">
        </div>
      </div>
      <div>
        <label>Rol</label>
        <select name="role_id" required
                style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px">
          @foreach($roles as $r)
            <option value="{{ $r->id }}"
              {{ (old('role_id')==$r->id) || (isset($rolActual) && $rolActual && $rolActual->id==$r->id) ? 'selected' : '' }}>
              {{ $r->name }}
            </option>
          @endforeach
        </select>
      </div>
      <div style="margin-top:6px; display:flex; gap:8px;">
        <a href="{{ route('admin.usuarios.index') }}" class="btn-logout" style="background:#6b7280">Cancelar</a>
        <button class="btn-logout" style="background:#2563eb">Actualizar</button>
      </div>
    </div>
  </form>
</div>
@endsection
