@extends('layouts.admin')
@section('title', 'Editar Servicio')

@section('content')
<div class="adm-container">
  <h1 class="h1">Editar Servicio</h1>

  @if($errors->any())
    <div class="card" style="border-left:4px solid #ef4444; margin-bottom:14px;">
      <ul style="margin:0; padding-left:18px;">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('admin.servicios.update', $servicio) }}" class="card" style="max-width:640px;">
    @csrf @method('PUT')
    <div style="display:grid; gap:12px;">
      <div>
        <label>Nombre del Servicio</label>
        <input type="text" name="nombre" value="{{ old('nombre', $servicio->nombre) }}" required
               style="width:100%; padding:10px; border:1px solid #e5e7eb; border-radius:8px">
      </div>

      <div>
        <label>Descripción</label>
        <textarea name="descripcion" required
                  style="width:100%; padding:10px; border:1px solid #e5e7eb; border-radius:8px; height:100px;">
          {{ old('descripcion', $servicio->descripcion) }}
        </textarea>
      </div>

      <div>
        <label>Requisitos</label>
        <select name="requisitos[]" multiple required
                style="width:100%; padding:10px; border:1px solid #e5e7eb; border-radius:8px;">
          <option value="">Selecciona los requisitos...</option>
          @foreach($requisitos as $requisito)
            <option value="{{ $requisito->id }}"
              {{ in_array($requisito->id, old('requisitos', $servicio->requisitos->pluck('id')->toArray())) ? 'selected' : '' }}>
              {{ $requisito->nombre }}
            </option>
          @endforeach
        </select>
      </div>

      <div style="margin-top:6px; display:flex; gap:8px;">
        <a href="{{ route('admin.servicios.index') }}" class="btn-logout" style="background:#6b7280">Cancelar</a>
        <button class="btn-logout" style="background:#2563eb">Actualizar Servicio</button>
      </div>
    </div>
  </form>
</div>
@endsection
