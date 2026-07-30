@extends('layouts.admin')
@section('title', 'Gestión de Prioridades')

@section('content')
<div class="adm-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h1 class="h1">Configuración de Prioridades</h1>
            <p style="color: #64748b; margin: 0;">Gestiona el orden de atención y la identidad visual de las fichas.</p>
        </div>
        <button onclick="document.getElementById('modalCrear').style.display='block'" class="btnReFil" style="background: #16a34a; color: white; border: none; cursor: pointer;">
            + Nueva Categoría
        </button>
    </div>

    @if(session('success'))
        <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 20px;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">{{ session('error') }}</div>
    @endif

    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="tabla-datos">
            <thead>
                <tr style="background: #f8fafc;">
                    <th>Prioridad</th>
                    <th>Categoría</th>
                    <th>Sigla</th>
                    <th>Color</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tipos as $t)
                <tr>
                    <form action="{{ route('admin.prioridades.update', $t->id) }}" method="POST" id="form-update-{{ $t->id }}">
                        @csrf @method('PUT')
                        <td><input type="number" name="prioridad" value="{{ $t->prioridad }}" class="control" style="width: 70px;"></td>
                        <td><input type="text" name="nombre" value="{{ $t->nombre }}" class="control" style="width: 100%;"></td>
                        <td class="text-center"><b>{{ $t->sigla }}</b></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="color" name="color_badge" value="{{ $t->color_badge }}" style="border: none; width: 30px; height: 30px; cursor: pointer;">
                                <small>{{ $t->color_badge }}</small>
                            </div>
                        </td>
                        <td>
    <select name="activo" class="control">
        <option value="1" {{ $t->activo ? 'selected' : '' }}>Activo</option>
        <option value="0" {{ !$t->activo ? 'selected' : '' }}>Inactivo</option>
    </select>
</td>
                        <td style="display: flex; gap: 5px; justify-content: center; padding-top: 15px;">
                            <button type="submit" class="btnReFil" style="background: #2563eb; color: white; border: none; cursor: pointer;">💾</button>
                        </td>
                    </form>
                    {{-- COMENTADO PARA QUE NO SE VEA EN LA INTERFAZ --}}
{{-- 
@if($t->sigla != 'G')
<td>
    <form action="{{ route('admin.prioridades.destroy', $t->id) }}" method="POST" onsubmit="return confirm('¿Eliminar esta categoría? Esto podría afectar registros históricos.')">
        @csrf @method('DELETE')
        <button type="submit" class="btnReFil" style="background: #dc2626; color: white; border: none; cursor: pointer;">🗑️</button>
    </form>
</td>
@endif 
--}}
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div id="modalCrear" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);">
    <div class="card" style="width: 400px; margin: 10% auto; padding: 20px;">
        <h2 class="h2">Nueva Categoría</h2>
        <form action="{{ route('admin.prioridades.store') }}" method="POST">
            @csrf
            <label style="font-size: 12px; font-weight: bold;">Nombre</label>
            <input type="text" name="nombre" class="control" style="width: 100%; margin-bottom: 15px;" placeholder="Ej: Veteranos" required>
            
            <label style="font-size: 12px; font-weight: bold;">Sigla (Máx 2 letras)</label>
            <input type="text" name="sigla" class="control" style="width: 100%; margin-bottom: 15px;" placeholder="Ej: V" required>
            
            <label style="font-size: 12px; font-weight: bold;">Nivel Prioridad (Menor a 10 = Preferencial)</label>
            <input type="number" name="prioridad" class="control" style="width: 100%; margin-bottom: 15px;" value="5" required>
            
            <label style="font-size: 12px; font-weight: bold;">Color Badge</label>
            <input type="color" name="color_badge" value="#3b82f6" style="width: 100%; height: 40px; border: none; margin-bottom: 20px;">

            <div style="display: flex; gap: 10px;">
                <button type="button" onclick="document.getElementById('modalCrear').style.display='none'" class="btnReFil" style="background: #64748b; flex: 1;">Cancelar</button>
                <button type="submit" class="btnReFil" style="background: #16a34a; flex: 1;">Crear</button>
            </div>
        </form>
    </div>
</div>
@endsection