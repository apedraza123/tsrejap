@extends('layouts.admin')
@section('title','Reglas de días')

@section('content')
<div class="container">
  <div class="form-section" style="width:100%">
    <h2>Reglas de días (aperturas, corte y capacidad)</h2>

    @if(session('success'))
      <div style="background:#d1fae5;color:#065f46;padding:8px 12px;border-radius:6px;margin-bottom:10px">
        {{ session('success') }}
      </div>
    @endif

    <form method="GET" class="form-card" style="margin-bottom:14px">
      <div class="filtro-grid" style="grid-template-columns: repeat(6,1fr); gap:12px; align-items:end;">
        <div>
          <label>Desde</label>
          <input type="date" name="desde" class="control" value="{{ request('desde') }}">
        </div>
        <div>
          <label>Hasta</label>
          <input type="date" name="hasta" class="control" value="{{ request('hasta') }}">
        </div>
        <div>
          <label>&nbsp;</label>
          <button class="btn-registrar" type="submit">Filtrar</button>
        </div>
        <div>
          <label>&nbsp;</label>
          <a class="btn-consultar" href="{{ route('admin.workday_rules.create') }}">Nueva regla</a>
        </div>
      </div>
    </form>

    <div class="card" style="overflow-x:auto;">
      <table class="tabla-datos">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Abierto</th>
            <th>Ap. Reserva</th>
            <th>Cierre Reserva</th>
            <th>Inicio Atención</th>
            <th>Corte Atención</th>
            <th>Capacidad</th>
            <th>Motivo</th>
            <th style="width:1%">Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rules as $r)
            <tr>
              <td>{{ $r->fecha->format('Y-m-d') }}</td>
              <td>
                @if($r->abierto)
                  <span class="badge-estado atendido">Sí</span>
                @else
                  <span class="badge-estado pendiente">No</span>
                @endif
              </td>
              <!-- Hora Apertura Reserva con Fallback -->
              <td>
                @if(!is_null($r->hora_apertura_reserva))
                    {{ \Carbon\Carbon::parse($r->hora_apertura_reserva)->format('H:i') }}
                @else
                    <span style="color:#6b7280;font-size:0.85em;">Global ({{ \Carbon\Carbon::parse($defaults['hora_apertura_reserva'])->format('H:i') }})</span>
                @endif
              </td>
              <!-- Hora Cierre Reserva con Fallback -->
              <td>
                @if(!is_null($r->hora_cierre_reserva))
                    {{ \Carbon\Carbon::parse($r->hora_cierre_reserva)->format('H:i') }}
                @else
                    <span style="color:#6b7280;font-size:0.85em;">Global ({{ \Carbon\Carbon::parse($defaults['hora_cierre_reserva'])->format('H:i') }})</span>
                @endif
              </td>
              <!-- Hora Inicio Atención con Fallback -->
              <td>
                @if(!is_null($r->hora_inicio))
                    {{ \Carbon\Carbon::parse($r->hora_inicio)->format('H:i') }}
                @else
                    <span style="color:#6b7280;font-size:0.85em;">Global ({{ \Carbon\Carbon::parse($defaults['hora_inicio'])->format('H:i') }})</span>
                @endif
              </td>
              <!-- Hora Corte Atención con Fallback -->
              <td>
                @if(!is_null($r->corte_hora))
                    {{ \Carbon\Carbon::parse($r->corte_hora)->format('H:i') }}
                @else
                    <span style="color:#6b7280;font-size:0.85em;">Global ({{ \Carbon\Carbon::parse($defaults['corte_hora'])->format('H:i') }})</span>
                @endif
              </td>
              <!-- Capacidad con Fallback -->
              <td>
                @if(!is_null($r->capacidad))
                    {{ $r->capacidad }}
                @else
                    <span style="color:#6b7280;font-size:0.85em;">Global ({{ $defaults['capacidad'] }})</span>
                @endif
              </td>
              <td>{{ $r->motivo ?: '—' }}</td>
              <td>
                <div style="display: flex; gap: 5px;">
                  <a href="{{ route('admin.workday_rules.edit',$r) }}" class="btn-registrar" style="padding:6px 10px">Editar</a>
                  <form action="{{ route('admin.workday_rules.destroy',$r) }}" method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar regla?')">
                    @csrf @method('DELETE')
                    <button class="btn-logout" type="submit" style="padding:6px 10px">Eliminar</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <!-- Ajustado el colspan de 7 a 9 por las nuevas columnas -->
            <tr><td colspan="9" style="text-align: center;">Sin reglas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:10px">{{ $rules->links() }}</div>
  </div>
</div>
@endsection