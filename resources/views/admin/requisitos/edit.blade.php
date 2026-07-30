@extends('layouts.admin')
@section('title', 'Editar Requisito')

@section('content')
<div class="adm-container">
    <h1 class="h1">Editar Requisito</h1>

    @if($errors->any())
        <div class="card" style="border-left:4px solid #ef4444; margin-bottom:14px;">
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.requisitos.update', $requisito) }}" class="card" style="max-width:640px;">
        @csrf @method('PUT')
        <div style="display:grid; gap:12px;">
            <div>
                <label>Nombre del Requisito</label>
                <input type="text" name="nombre" value="{{ old('nombre', $requisito->nombre) }}" required
                       style="width:100%; padding:10px; border:1px solid #e5e7eb; border-radius:8px;">
            </div>

            <div>
                <label>Servicio</label>
                <select name="servicio_id" required
                        style="width:100%; padding:10px; border:1px solid #e5e7eb; border-radius:8px;">
                    @foreach($servicios as $servicio)
                        <option value="{{ $servicio->id }}" {{ $requisito->servicio_id == $servicio->id ? 'selected' : '' }}>
                            {{ $servicio->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="margin-top:6px">
                <a href="{{ route('admin.requisitos.index') }}" class="btn-logout" style="background:#6b7280">Cancelar</a>
                <button class="btn-logout" style="background:#2563eb">Actualizar Requisito</button>
            </div>
        </div>
    </form>
</div>
@endsection
