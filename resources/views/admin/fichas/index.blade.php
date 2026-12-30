@extends($operadorMode ? 'layouts.operador' : 'layouts.admin')
@section('title','Fichas')

@section('content')

@php
  $operadorMode = $operadorMode ?? false;
  $user = auth()->user();
  $hoy  = now()->toDateString();
@endphp

<div class="adm-container">
  <h1 class="h1">Fichas ({{ $operadorMode ? 'operador' : 'admin' }})</h1>

  <form method="GET" class="card form-card" >
    <div class="filtro-grid">
      
      {{-- Desde --}}
      <div>
        <label>Desde</label>
        <input type="date" name="fecha_desde" class="control"
               value="{{ $operadorMode ? $hoy : request('fecha_desde') }}"
               {{ $operadorMode ? 'disabled' : '' }}>
        @if($operadorMode)
          <input type="hidden" name="fecha_desde" value="{{ $hoy }}">
        @endif
      </div>

      {{-- Hasta --}}
      <div>
        <label>Hasta</label>
        <input type="date" name="fecha_hasta" class="control"
               value="{{ $operadorMode ? $hoy : request('fecha_hasta') }}"
               {{ $operadorMode ? 'disabled' : '' }}>
        @if($operadorMode)
          <input type="hidden" name="fecha_hasta" value="{{ $hoy }}">
        @endif
      </div>

      <div>
        <label>Estado</label>
        <select name="estado_id" class="control">
          <option value="">Todos</option>
          @foreach($estados as $e)
            <option value="{{ $e->id }}" {{ request('estado_id')==$e->id?'selected':'' }}>{{ $e->nombre }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label>Servicio</label>
        <select name="servicio_id" class="control"> 
          <option value="">Todos</option>
          @foreach($servicios as $s)
            <option value="{{ $s->id }}" {{ request('servicio_id')==$s->id?'selected':'' }}>{{ $s->nombre }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label>Prioridad</label>
        {{-- CAMBIO DINÁMICO: Cargamos las opciones desde la base de datos --}}
        <select name="tipo_persona" class="control">
          <option value="">Todas</option>
          @foreach($tiposPersonas as $tp)
            <option value="{{ $tp->sigla }}" {{ request('tipo_persona') == $tp->sigla ? 'selected' : '' }}>
                {{ $tp->nombre }}
            </option>
          @endforeach
        </select>
      </div>

      <div>
        <label>Atendido por</label>
        @if($operadorMode)
          <select class="control" disabled>
            <option value="{{ $user->id }}" selected>{{ $user->name }}</option>
          </select>
        @else
          <select name="atendido_por" class="control">
            <option value="">Todos</option>
            @foreach($usuarios as $u)
              <option value="{{ $u->id }}" {{ request('atendido_por')==$u->id ? 'selected' : '' }}>
                {{ $u->name }}
              </option>
            @endforeach
          </select>
        @endif
      </div>

      <div>
        <label>CI / Código verificación</label>
        <div class="filtro-duo">
          <input type="text" name="ci" value="{{ request('ci') }}" placeholder="Ej: 8383001" class="control inp inp-ci"/>
          <input type="text" name="verify_code" value="{{ request('verify_code') }}" placeholder="Ej: NQCDYSRE06" maxlength="20" oninput="this.value=this.value.replace(/[^A-Za-z0-9]/g,'').toUpperCase()" class="control inp inp-verify"/>
        </div>
      </div>
    </div>

    <div class="acciones-filtro" style="display: flex; gap: 10px; align-items: center;">
        <button type="submit" class="btnReFil" style="background:#2563eb; color:white; border:none; cursor:pointer;">
            <i class="fas fa-filter"></i> Filtrar
        </button>

        @php 
            $baseRouteCsv = $operadorMode ? 'operador.fichas.csv_gestion' : 'admin.fichas.csv'; 
            $baseRoutePdf = $operadorMode ? 'operador.fichas.pdf_gestion' : 'admin.fichas.pdf';
        @endphp

        <a href="#" id="btnExportarCsv" class="btnReFil" style="background-color: #16a34a; color:white; text-decoration:none;">
            <i class="fas fa-file-csv"></i> Exportar CSV
        </a>

        <a href="#" id="btnExportarPdf" class="btnReFil" style="background-color: #c0392b; color:white; text-decoration:none;" target="_blank">
            <i class="fas fa-file-pdf"></i> Descargar PDF
        </a>
    </div>
  </form>

  <div class="card contenedor-tabla-scroll">
    <table class="tabla-datos">
      <colgroup>
        <col class="col-fecha">
        <col class="col-num">
        <col class="col-nombre">
        <col class="col-ci">
        <col class="col-email">
        <col class="col-servicio">
        <col class="col-estado">
        <col class="col-atendido">
        <col class="col-codigo-apostilla"> <col class="col-codigo">
        <col class="col-acciones">
      </colgroup>

      <thead>
        <tr>
          <th>Fecha</th>
          <th>#</th>
          <th>Nombre</th>
          <th>CI</th>
          <th>Correo</th>
          <th>Servicio</th>
          <th>Estado</th>
          <th>Atendido por</th>
          <th>Apostilla</th> <th>Código verificación</th>
          <th>Acciones</th>
        </tr>
      </thead>

      <tbody>
        @forelse($fichas as $f)
          <tr data-row-id="{{ $f->id }}">
            <td>{{ optional($f->fecha_reserva)->format('Y-m-d') ?? $f->fecha_reserva }}</td>
            <td>
                {{-- CAMBIO DINÁMICO: Badge con color de Base de Datos --}}
                @php 
                    $color = $f->tipoPersona->color_badge ?? '#f1f5f9';
                    $texto = ($f->tipoPersona->prioridad ?? 9) < 5 ? '#92400e' : '#374151';
                @endphp
                <span style="background-color: {{ $color }}; color: {{ $texto }}; padding: 4px 8px; border-radius: 6px; font-weight: 800; border: 1px solid rgba(0,0,0,0.1); display: inline-block;">
                    {{ $f->codigo_completo }}
                </span>
            </td>
            <td>
              {{ $f->persona->nombre ?? '' }}
              {{ $f->persona->apellido_paterno ?? '' }}
              {{ $f->persona->apellido_materno ?? '' }}
            </td>
            <td>
                {{ $f->persona->ci ?? '' }}
                @if($f->persona?->ci_ext)
                    - {{ $f->persona->ci_ext }}
                @endif
            </td>

            <td>
                {{ $f->persona->email ?? '—' }}
            </td>

            <td>
                {{ $f->servicio->nombre ?? '' }}
            </td>
            <td>
                <span class="badge-estado {{ ($f->estado->nombre ?? '') === 'Atendido'
                    ? 'atendido'
                    : (mb_strtolower($f->estado->nombre ?? '', 'UTF-8')) }}">
                {{ $f->estado->nombre ?? 'Pendiente' }}
              </span>
            </td>
            <td class="cell-atendido-por">
                @if($f->atendidoPor)
                    {{ $f->atendidoPor->name }}
                @elseif($f->operadorAsignado)
                    <span class="text-muted">{{ $f->operadorAsignado->name }} (En revisión)</span>
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            {{-- CELDA DE APOSTILLA --}}
            <td>
                @if($f->codigo_apostilla)
                    <span style="color: #2563eb; font-weight: bold; font-family: monospace;">{{ $f->codigo_apostilla }}</span>
                @else
                    <span class="text-muted">No requiere</span>
                @endif
            </td>
            <td>
              @if($f->verify_code)
                <a href="{{ route('verificar.show', $f->verify_code) }}" target="_blank" rel="noopener">
                  {{ $f->verify_code }}
                </a>
              @else
                <span class="text-muted">—</span>
              @endif
            </td>
            <td class="cell-acciones">
              <a href="#"
                 class="btn-logout btn-ver"
                 data-url="{{ route('fichas.update', $f->id) }}"
                 data-estado-id="{{ $f->estado_id }}"
                 data-persona="{{ trim(($f->persona->nombre ?? '').' '.($f->persona->apellido_paterno ?? '').' '.($f->persona->apellido_materno ?? '')) }}"
                 data-fecha="{{ optional($f->fecha_reserva)->format('d/m/Y') ?? \Carbon\Carbon::parse($f->fecha_reserva)->format('d/m/Y') }}"
                 data-ci="{{ ($f->persona->ci ?? '') . ($f->persona?->ci_ext ? ' - '.$f->persona->ci_ext : '') }}">
                Editar
              </a>
            </td>
          </tr>
        @empty
          <tr><td colspan="11">Sin resultados.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="paginacion-admin" style="margin-top: 20px; display: flex; justify-content: center;">
      {{ $fichas->links() }}
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const ESTADOS_ALL   = @json($estados->pluck('nombre','id')); 
  const OPERADOR_MODE = @json($operadorMode);
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  function norm(s){ return (s||'').toString().trim().toLowerCase(); }

  function idByName(name) {
    const target = norm(name);
    for (const [id, nombre] of Object.entries(ESTADOS_ALL)) {
      if (norm(nombre) === target) return String(id);
    }
    return null;
  }

  const ID_PENDIENTE = idByName('Pendiente');
  const ID_REVISION  = idByName('Revisión') || idByName('Revision');
  const ID_ATENDIDO  = idByName('Atendido');
  const ID_CANCELADO = idByName('Cancelado');

  function badgeClassFrom(nombre) {
    const n = norm(nombre);
    if (n === 'atendido')  return 'atendido';
    if (n === 'pendiente') return 'pendiente';
    if (n === 'revision' || n === 'revisión') return 'revision';
    if (n === 'observado') return 'observado';
    if (n === 'cancelado') return 'cancelado';
    return 'pendiente';
  }

  function allowedTransitions(fromId) {
    const f = String(fromId);
    
    // Si ya está atendido o cancelado, no permitimos cambiar el estado
    if (f === String(ID_ATENDIDO) || f === String(ID_CANCELADO)) return [];
    
    // ¡LA MAGIA AQUÍ TAMBIÉN! Desde Pendiente o Revisión permitimos todo lo útil
    if (f === String(ID_PENDIENTE) || f === String(ID_REVISION)) {
      return [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
    }
    
    return [];
  }

  function buildSelectHtml(currentId) {
    // Si es ADMIN, le mostramos todos los estados sin restricción
    if (!OPERADOR_MODE) {
      let html = '<select id="swEstado" class="swal2-select" style="min-width:240px">';
      for (const [id, nombre] of Object.entries(ESTADOS_ALL)) {
        html += `<option value="${id}" ${String(id)===String(currentId)?'selected':''}>${nombre}</option>`;
      }
      html += '</select>';
      return html;
    }

    // Si es OPERADOR, aplicamos las reglas de transición
    const allowed = allowedTransitions(currentId);
    
    if (!allowed.length) {
      return `<div style="margin-top:10px;color:#b00;font-weight:bold;">Ficha finalizada. No puedes cambiar el estado.</div>`;
    }

    // Definimos el orden en el que queremos que aparezcan
    const ordered = [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);

    let html = '<select id="swEstado" class="swal2-select" style="min-width:240px">';
    for (const id of ordered) {
      // Validamos que el ID esté permitido Y que NO sea el estado actual
      if (allowed.includes(String(id)) && String(id) !== String(currentId)) {
        html += `<option value="${id}">${ESTADOS_ALL[id]}</option>`;
      }
    }
    html += '</select>';
    
    return html;
  }

  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('.btn-ver');
    if (!btn) return;
    ev.preventDefault();

    const url       = btn.dataset.url;
    const persona   = btn.dataset.persona || '';
    const fecha     = btn.dataset.fecha || '';
    const ci        = btn.dataset.ci || '';
    const estadoId  = btn.dataset.estadoId;

    const { value: nuevoEstado } = await Swal.fire({
      title: 'Editar estado',
      html: `
        <div style="text-align:left;margin-bottom:8px">
          <div><strong>Persona:</strong> ${persona}</div>
          <div><strong>CI:</strong> ${ci}</div>
          <div><strong>Fecha de reserva:</strong> ${fecha}</div>
        </div>
        ${buildSelectHtml(estadoId)}
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'Guardar',
      cancelButtonText: 'Cancelar',
      preConfirm: () => {
        const sel = document.getElementById('swEstado');
        return sel ? sel.value : null;
      }
    });

    if (!nuevoEstado) return;

    try {
      const res = await fetch(url, {
        method: 'PUT',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ estado_id: nuevoEstado })
      });

      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message || 'No se pudo actualizar');

      const row   = btn.closest('tr');
      const badge = row.querySelector('.badge-estado');
      const cellAtendidoPor = row.querySelector('.cell-atendido-por');

      if (badge) {
        badge.textContent = data.estado;
        badge.className   = 'badge-estado ' + (data.badge_class || badgeClassFrom(data.estado));
      }

      btn.dataset.estadoId = data.estado_id;

      if (cellAtendidoPor) {
        cellAtendidoPor.textContent = data.atendido_por || '—';
      }

      Swal.fire({ icon: 'success', title: 'Actualizado', timer: 1200, showConfirmButton: false });
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Ocurrió un problema' });
    }
  });
})();

document.addEventListener('DOMContentLoaded', function() {
    function ejecutarExportacion(tipo) {
        const params = new URLSearchParams({
            fecha_desde: document.querySelector('input[name="fecha_desde"]').value,
            fecha_hasta: document.querySelector('input[name="fecha_hasta"]').value,
            estado_id: document.querySelector('select[name="estado_id"]').value,
            servicio_id: document.querySelector('select[name="servicio_id"]').value,
            tipo_persona: document.querySelector('select[name="tipo_persona"]').value,
            ci: document.querySelector('input[name="ci"]').value,
            verify_code: document.querySelector('input[name="verify_code"]').value,
            atendido_por: document.querySelector('select[name="atendido_por"]')?.value || ''
        });

        const baseUrl = (tipo === 'csv') 
            ? "{{ route($baseRouteCsv) }}" 
            : "{{ route($baseRoutePdf) }}";

        window.location.href = baseUrl + '?' + params.toString();
    }

    document.getElementById('btnExportarCsv').addEventListener('click', e => { e.preventDefault(); ejecutarExportacion('csv'); });
    document.getElementById('btnExportarPdf').addEventListener('click', e => { e.preventDefault(); ejecutarExportacion('pdf'); });
});
</script>
@endpush