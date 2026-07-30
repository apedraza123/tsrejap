@extends('layouts.operador')

@section('content')
@php
  $idPendiente = optional($estados->firstWhere('nombre','Pendiente'))->id;
  $idAtendido  = optional($estados->firstWhere('nombre','Atendido'))->id;
  $roleName    = auth()->user()->hasRole('Operador') ? 'operador' : 'admin';
  $miId        = auth()->id();
@endphp
<meta name="estado-pendiente-id" content="{{ $idPendiente }}">
<meta name="estado-atendido-id"  content="{{ $idAtendido }}">
<meta name="app-role"            content="{{ $roleName }}">

<div class="cards cards-3 mb-4" style="display: flex; gap: 15px; margin-bottom: 25px;">
    <div class="card" style="flex: 1; border-left: 5px solid #2563eb; padding: 15px; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 8px;">
        <h3 style="margin:0; font-size: 0.9rem; color: #64748b;">En Espera Total</h3>
        <div style="font-size: 1.8rem; font-weight: 800; color: #1e293b;">{{ $esperandoTotal }}</div>
    </div>
    <div class="card" style="flex: 1; border-left: 5px solid #f59e0b; padding: 15px; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 8px;">
        <h3 style="margin:0; font-size: 0.9rem; color: #b45309;">Mis Prioritarios Atendidos</h3>
        <div style="font-size: 1.8rem; font-weight: 800; color: #92400e;">{{ $prioritariosEspera }}</div>
    </div>
    <div class="card" style="flex: 1; border-left: 5px solid #16a34a; padding: 15px; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 8px;">
        <h3 style="margin:0; font-size: 0.9rem; color: #15803d;">Mis Atendidos Hoy</h3>
        <div style="font-size: 1.8rem; font-weight: 800; color: #166534;">{{ $misAtendidosHoy }}</div>
    </div>
</div>

<div class="filtro-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
  <x-ci-live-filter :oneField="true" :suggestUrl="route('operador.fichas.suggest')" />
  
  <button id="btnAtenderSiguiente" class="btn-consultar" 
          style="background-color: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; cursor: pointer;">
    ⚡ ATENDER SIGUIENTE FICHA
  </button>
</div>

@if($fichas->isEmpty())
  <p class="mensaje-vacio">No hay fichas registradas hoy.</p>
@else
<div class="contenedor-tabla contenedor-tabla-scroll">
  <table class="tabla-fichas tabla-datos"> 
    <colgroup>
        <col class="col-num">
        <col class="col-nombre">
        <col class="col-ci">
        <col class="col-fecha">
        <col class="col-estado">
        <col class="col-codigo-apostilla"> 
        <col class="col-codigo">
        <col class="col-acciones">
    </colgroup>

    <thead>
      <tr>
        <th>#</th>
        <th>Nombre Completo</th>
        <th>Documento</th>
        <th>Fecha de reserva</th>
        <th>Estado</th>
        <th>Apostilla</th> 
        <th>Código verificación</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
    @foreach ($fichas as $ficha)
      <tr data-row-id="{{ $ficha->id }}" data-prioridad="{{ $ficha->tipoPersona->prioridad ?? 99 }}">
        <td>
            @php 
                $bg = $ficha->tipoPersona->color_badge ?? '#f1f5f9';
                $txt = ($ficha->tipoPersona->prioridad ?? 99) < 5 ? '#92400e' : '#374151';
            @endphp
            <span style="background-color: {{ $bg }}; color: {{ $txt }}; padding: 4px 8px; border-radius: 6px; font-weight: 800; border: 1px solid rgba(0,0,0,0.1); display: inline-block;">
                {{ $ficha->codigo_completo }}
            </span>
        </td>
        <td>
          {{ trim(($ficha->persona->nombre ?? '') . ' ' . ($ficha->persona->apellido_paterno ?? '') . ' ' . ($ficha->persona->apellido_materno ?? '')) }}
        </td>
        <td>
           {{-- Columna de documento limpia, sin etiquetas "CI:" previas --}}
           {{ $ficha->persona->ci ?? '' }}
           @if(!empty($ficha->persona->ci_ext)) 
               - {{ $ficha->persona->ci_ext }} 
           @endif
        </td>
        <td>{{ \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y') }}</td>

        <td>
          <span class="badge-estado {{ ($ficha->estado->nombre ?? '') === 'Atendido' ? 'atendido' : (mb_strtolower($ficha->estado->nombre ?? '', 'UTF-8')) }}">
            {{ $ficha->estado->nombre ?? 'Pendiente' }}
          </span>
          <div class="operador-info" style="font-size: 0.7rem; color: #d63384; margin-top: 4px; font-weight: bold;">
            @if($ficha->operador_asignado_id && $ficha->operador_asignado_id != $miId)
               {{ $ficha->operadorAsignado->name ?? '' }}
            @endif
          </div>
        </td>

        <td>
          @if($ficha->codigo_apostilla)
            <span style="color: #2563eb; font-weight: bold; font-family: monospace;">{{ $ficha->codigo_apostilla }}</span>
          @else
            <span class="text-muted">No requiere</span>
          @endif
        </td>

        <td>
          @if($ficha->verify_code)
            <a href="{{ route('verificar.show', $ficha->verify_code) }}" target="_blank" rel="noopener">
              {{ $ficha->verify_code }}
            </a>
          @else
            <span class="text-muted">—</span>
          @endif
        </td>

        <td>
          <a href="#"
             class="enlace-ver btn-ver"
             data-url="{{ route('fichas.update', $ficha->id) }}"
             data-tipo-doc="{{ $ficha->persona->tipoDocumento->sigla ?? 'CI' }}"
             data-estado-id="{{ $ficha->estado_id }}"
             data-asignado-id="{{ $ficha->operador_asignado_id ?? '' }}"
             data-persona="{{ trim(($ficha->persona->nombre ?? '').' '.($ficha->persona->apellido_paterno ?? '').' '.($ficha->persona->apellido_materno ?? '')) }}"
             data-fecha="{{ \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y') }}"
             data-codigo-ver="{{ $ficha->verify_code }}"
             data-num-ficha="{{ $ficha->codigo_completo }}"
             data-ci="{{ trim(($ficha->persona->ci ?? '') . (!empty($ficha->persona->ci_ext) ? ' - ' . $ficha->persona->ci_ext : '')) }}"
             data-apostilla="{{ $ficha->codigo_apostilla ?? '' }}">
            Ver
          </a>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
<div class="paginacion-container" style="margin-top: 20px; display: flex; justify-content: center;">
    {{ $fichas->links() }}
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const ESTADOS = @json($estados->pluck('nombre','id'));
    const token   = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const MI_ID    = "{{ auth()->id() }}";
    const ES_ADMIN = {{ auth()->user()->hasRole('Administrador') || auth()->user()->hasRole('admin') ? 'true' : 'false' }};

    const btnSiguiente = document.getElementById('btnAtenderSiguiente');
    if (btnSiguiente) {
        btnSiguiente.addEventListener('click', function() {
            this.disabled = true; 
            this.innerHTML = 'Buscando prioridad...';

            fetch("{{ route('fichas.atenderSiguiente') }}", {
                method: 'POST', 
                headers: { 
                    'X-CSRF-TOKEN': token, 
                    'Accept': 'application/json', 
                    'X-Requested-With': 'XMLHttpRequest' 
                }
            })
            // --- CAMBIO AQUÍ: Manejo seguro de la respuesta JSON ---
            .then(async res => {
                if (!res.ok) {
                    // Si hay un error HTTP real (ej. 500), intentamos leer el JSON, sino lanzamos error genérico
                    const errData = await res.json().catch(() => null);
                    throw new Error((errData && errData.message) ? errData.message : 'Error en la conexión al servidor.');
                }
                return res.json();
            })
            .then(data => {
                this.disabled = false; 
                this.innerHTML = '⚡ ATENDER SIGUIENTE FICHA';

                if (data.ok) {
                    ejecutarCorroboracion({
                        url: `{{ url('fichas') }}/${data.ficha_id}`,
                        tipo_documento: data.tipo_documento,
                        persona: data.persona_nombre,
                        ci: data.persona_ci,
                        codigoVer: data.verify_code,
                        estadoId: data.estado_id,
                        numFicha: data.num_ficha_display, 
                        fecha: data.fecha_reserva,
                        apostilla: data.codigo_apostilla
                    });
                } else { 
                    // Esto se ejecutará cuando el controlador mande el JSON con 'ok': false y status 200
                    Swal.fire('Aviso', data.message, 'info'); 
                }
            })
            .catch(err => {
                this.disabled = false; 
                this.innerHTML = '⚡ ATENDER SIGUIENTE FICHA';
                console.error(err);
                // Si llegamos aquí por un error de red o un error 500, mostramos el mensaje visualmente
                Swal.fire('Error', err.message || 'Ocurrió un problema de conexión. Intente de nuevo.', 'error');
            });
        });
    }

    function norm(s){ return (s||'').toString().trim().toLowerCase(); }
    
    function idByName(name) {
        const target = norm(name);
        for (const [id, nombre] of Object.entries(ESTADOS)) {
            if (norm(nombre) === target) return String(id);
        }
        return null;
    }

    const ID_PENDIENTE = idByName('Pendiente');
    const ID_REVISION  = idByName('Revisión') || idByName('Revision');
    const ID_ATENDIDO  = idByName('Atendido');
    const ID_CANCELADO = idByName('Cancelado');

    function allowedTransitions(fromId) {
        const f = String(fromId);
        
        // Si ya está atendido o cancelado, el modal no debe dejar cambiar nada
        if (f === String(ID_ATENDIDO) || f === String(ID_CANCELADO)) return [];
        
        // ¡LA MAGIA AQUÍ! Si está en Pendiente o en Revisión, le damos todas las opciones
        if (f === String(ID_PENDIENTE) || f === String(ID_REVISION)) {
            return [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
        }
        
        return [];
    }

    function buildSelectHtml(currentId) {
        const allowed = allowedTransitions(currentId);
        
        if (!allowed.length) return `<div style="margin-top:10px;color:#b00">Ficha finalizada. No puedes cambiar el estado.</div>`;
        
        // El orden en el que quieres que aparezcan en la lista
        const ordered = [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
        
        let html = '<select id="swEstado" class="swal2-select" style="min-width:240px">';
        
        for (const id of ordered) { 
            // Solo mostramos la opción si está permitida Y SI NO ES el estado actual de la ficha
            if (allowed.includes(String(id)) && String(id) !== String(currentId)) {
                html += `<option value="${id}">${ESTADOS[id]}</option>`; 
            }
        }
        html += '</select>';
        
        return html;
    }

    function badgeClassFrom(nombre) {
        const n = (nombre||'').toLowerCase();
        if (n === 'atendido')  return 'atendido';
        if (n === 'pendiente') return 'pendiente';
        if (n === 'revision' || n === 'revisión') return 'revision';
        if (n === 'cancelado') return 'cancelado';
        return 'pendiente';
    }

    function renderRow(e) {
        const tbody = document.querySelector('.tabla-fichas tbody');
        if (!tbody || document.querySelector(`tr[data-row-id="${e.id}"]`)) return false;

        const tr = document.createElement('tr');
        tr.setAttribute('data-row-id', e.id);
        tr.setAttribute('data-prioridad', e.prioridad || 5); 
        tr.style.backgroundColor = "#fff9db"; 
        tr.style.transition = "background-color 2s ease";

        const colorBg = e.color_badge || '#fef3c7';
        const colorTxt = '#374151'; 

        tr.innerHTML = `
            <td>
                <span style="background-color: ${colorBg}; color: ${colorTxt}; padding: 4px 8px; border-radius: 6px; font-weight: 800; border: 1px solid rgba(0,0,0,0.1); display: inline-block;">
                    ${e.codigo_completo || (e.tipo_persona ? e.tipo_persona + '-' + e.numero_ficha : e.numero_ficha)}
                </span>
            </td>
            <td>${e.nombre || ''}</td>
            <td>
                ${e.ci || ''}
                ${e.ci_ext ? ' - ' + e.ci_ext : ''}
            </td>
            <td>${e.fecha || ''}</td>
            <td>
                <span class="badge-estado pendiente">Pendiente</span>
                <div class="operador-info" style="font-size: 0.7rem; color: #d63384; margin-top: 4px; font-weight: bold;"></div>
            </td>
            <td>${e.codigo_apostilla ? `<span style="color: #2563eb; font-weight: bold;">${e.codigo_apostilla}</span>` : '<span class="text-muted">No requiere</span>'}</td>
            <td>${e.verify_code ? `<a href="/verificar/${e.verify_code}" target="_blank">${e.verify_code}</a>` : '—'}</td>
            <td>
                <a href="#" class="enlace-ver btn-ver"
                    data-url="/fichas/${e.id}" 
                    data-estado-id="${ID_PENDIENTE}"
                    data-tipo-doc="${e.tipo_documento || 'CI'}"
                    data-persona="${e.nombre || ''}" 
                    data-fecha="${e.fecha || ''}"
                    data-ci="${e.ci || ''}${e.ci_ext ? ' - ' + e.ci_ext : ''}" 
                    data-codigo-ver="${e.verify_code || ''}"
                    data-num-ficha="${e.codigo_completo || (e.tipo_persona ? e.tipo_persona + '-' + e.numero_ficha : e.numero_ficha)}" 
                    data-apostilla="${e.codigo_apostilla || ''}"> Ver
                </a>
            </td>
        `;

        const filas = Array.from(tbody.querySelectorAll('tr'));
        const pesoNuevo = parseInt(e.prioridad) || 5; 
        let insertada = false;

        for (let fila of filas) {
            const btn = fila.querySelector('.btn-ver');
            if (btn && String(btn.dataset.estadoId) === String(ID_PENDIENTE)) {
                const pesoFila = parseInt(fila.getAttribute('data-prioridad')) || 5;
                if (pesoNuevo < pesoFila) {
                    tbody.insertBefore(tr, fila);
                    insertada = true; 
                    break;
                }
            }
        }

        if (!insertada) {
            const ultimaPendiente = [...tbody.querySelectorAll('tr')].reverse().find(r => {
                const b = r.querySelector('.btn-ver');
                return b && String(b.dataset.estadoId) === String(ID_PENDIENTE);
            });
            
            if (ultimaPendiente) {
                ultimaPendiente.after(tr);
            } else {
                tbody.prepend(tr);
            }
        }

        setTimeout(() => { tr.style.backgroundColor = ""; }, 3000);
        return true;
    }

    function initRealtime() {
        if(!window.Echo) return;
        window.Echo.channel('fichas')
            .listen('.ficha.creada', (e) => { 
                const esFilaNueva = renderRow(e); 
                if (esFilaNueva) {
                    const total = document.querySelector('.card:nth-child(1) div');
                    if(total) total.textContent = parseInt(total.textContent) + 1;
                }
            })
            .listen('.ficha.estado.cambiado', (e) => {
                const row = document.querySelector(`tr[data-row-id="${e.id}"]`);
                if (!row) return;
                
                const badge = row.querySelector('.badge-estado');
                if (badge) {
                    badge.textContent = e.estado || '';
                    badge.className = 'badge-estado ' + (e.badge_class || badgeClassFrom(e.estado));
                }
                
                const infoOperador = row.querySelector('.operador-info');
                if (infoOperador) {
                    infoOperador.textContent = (String(e.operador_asignado_id) !== String(MI_ID)) ? (e.asignado_a || '') : '';
                }
                
                const btn = row.querySelector('.btn-ver');
                if (btn) {
                    btn.dataset.estadoId = e.estado_id;
                    btn.setAttribute('data-asignado-id', e.operador_asignado_id || '');
                }
                
                if (String(e.estado_id) !== String(ID_PENDIENTE)) {
                    const tbody = document.querySelector('.tabla-fichas tbody');
                    const filas = Array.from(tbody.querySelectorAll('tr'));
                    const filasPendientes = filas.filter(f => {
                        const b = f.querySelector('.btn-ver');
                        return b && String(b.dataset.estadoId) === String(ID_PENDIENTE) && f !== row;
                    });
                    
                    if (filasPendientes.length > 0) {
                        const ultimoPendiente = filasPendientes[filasPendientes.length - 1];
                        ultimoPendiente.after(row);
                    } else {
                        tbody.prepend(row);
                    }
                    row.style.backgroundColor = "#e0f2fe"; 
                    setTimeout(() => { row.style.backgroundColor = ""; }, 2000);
                }
                
                if (String(e.estado_id) === String(ID_ATENDIDO) || String(e.estado_id) === String(ID_CANCELADO)) {
                    const totalCard = document.querySelector('.card:nth-child(1) div');
                    if(totalCard) totalCard.textContent = Math.max(0, parseInt(totalCard.textContent) - 1);
                    
                    if(e.es_preferencial) {
                        const prefCard = document.querySelector('.card:nth-child(2) div');
                        if(prefCard) prefCard.textContent = parseInt(prefCard.textContent) + 1;
                    }
                    if(String(e.operador_asignado_id) === String(MI_ID)) {
                        const atendidos = document.querySelector('.card:nth-child(3) div');
                        if(atendidos) atendidos.textContent = parseInt(atendidos.textContent) + 1;
                    }
                }
            });
    }

    // =========================================================
    // NUEVO MOTOR DE POLLING
    // =========================================================
    
    let ultimaConsulta = "{{ now()->toDateTimeString() }}";

    function initPollingLocal() {
        setInterval(async () => {
            if (Swal.isVisible()) return;

            if (!Swal.isVisible() && document.querySelector('.swal2-container')) {
                console.log("Limpiando fondo fantasma...");
                document.querySelectorAll('.swal2-container').forEach(el => el.remove());
                document.body.classList.remove('swal2-shown', 'swal2-height-auto');
                document.body.style.overflow = 'auto'; 
            }

            try {
                // Agregamos encodeURIComponent para proteger la fecha y hora
                const url = `{{ route('operador.fichas.polling') }}?desde=${encodeURIComponent(ultimaConsulta)}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                
                if (!res.ok) throw new Error("Error en la respuesta del servidor");
                
                const data = await res.json();
                ultimaConsulta = data.timestamp_actual;

                // 1. DIBUJAR NUEVAS FICHAS 
                if (data.nuevas && data.nuevas.length > 0) {
                    data.nuevas.forEach(e => {
                        const esFilaNueva = renderRow(e); 
                        if (esFilaNueva) {
                            const total = document.querySelector('.card:nth-child(1) div');
                            if(total) total.textContent = parseInt(total.textContent) + 1;
                        }
                    });
                }

                // 2. ACTUALIZAR ESTADOS Y MOVER FILAS
                if (data.actualizadas && data.actualizadas.length > 0) {
                    data.actualizadas.forEach(e => {
                        const row = document.querySelector(`tr[data-row-id="${e.id}"]`);
                        if (!row) return;
                        
                        const badge = row.querySelector('.badge-estado');
                        if (badge) {
                            badge.textContent = e.estado || '';
                            badge.className = 'badge-estado ' + (e.badge_class || badgeClassFrom(e.estado));
                        }
                        
                        const infoOperador = row.querySelector('.operador-info');
                        if (infoOperador) {
                            infoOperador.textContent = (String(e.operador_asignado_id) !== String(MI_ID)) ? (e.asignado_a || '') : '';
                        }
                        
                        const btn = row.querySelector('.btn-ver');
                        if (btn) {
                            btn.dataset.estadoId = e.estado_id;
                            btn.setAttribute('data-asignado-id', e.operador_asignado_id || '');
                        }
                        
                        if (String(e.estado_id) !== String(ID_PENDIENTE)) {
                            const tbody = document.querySelector('.tabla-fichas tbody');
                            const filas = Array.from(tbody.querySelectorAll('tr'));
                            const filasPendientes = filas.filter(f => {
                                const b = f.querySelector('.btn-ver');
                                return b && String(b.dataset.estadoId) === String(ID_PENDIENTE) && f !== row;
                            });
                            
                            if (filasPendientes.length > 0) {
                                const ultimoPendiente = filasPendientes[filasPendientes.length - 1];
                                ultimoPendiente.after(row);
                            } else {
                                tbody.prepend(row);
                            }
                            row.style.backgroundColor = "#e0f2fe"; 
                            setTimeout(() => { row.style.backgroundColor = ""; }, 2000);
                        }
                        
                        if (String(e.estado_id) === String(ID_ATENDIDO) || String(e.estado_id) === String(ID_CANCELADO)) {
                            const totalCard = document.querySelector('.card:nth-child(1) div');
                            if(totalCard) totalCard.textContent = Math.max(0, parseInt(totalCard.textContent) - 1);
                            
                            if(e.es_preferencial) {
                                const prefCard = document.querySelector('.card:nth-child(2) div');
                                if(prefCard) prefCard.textContent = parseInt(prefCard.textContent) + 1;
                            }
                            if(String(e.operador_asignado_id) === String(MI_ID)) {
                                const atendidos = document.querySelector('.card:nth-child(3) div');
                                if(atendidos) atendidos.textContent = parseInt(atendidos.textContent) + 1;
                            }
                        }
                    });
                }
            } catch (error) {
                console.warn("Fallo de conexión local. Se reintentará en 30 seg.", error);
            }
        }, 30000); 
    }

    initPollingLocal();
    initRealtime();

    // =========================================================
    async function ejecutarCorroboracion(datos) {
        const { value: nuevoEstado } = await Swal.fire({
            title: '<span style="color:#1e293b">VERIFICACIÓN DE ATENCIÓN</span>',
            html: `
                <div style="text-align:left; background:#f8fafc; padding:15px; border-radius:10px; border:1px solid #e2e8f0;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:12px; border-bottom:1px solid #e2e8f0; padding-bottom:8px;">
                        <span><b>FICHA:</b> <span style="color:#f59e0b; font-size:1.2rem; font-weight:900;">${datos.numFicha || 'S/N'}</span></span>
                        <span><b>FECHA:</b> <span style="color:#64748b;">${datos.fecha || ''}</span></span>
                    </div>
                    <p style="margin:5px 0;"><b>Nombre:</b> ${datos.persona}</p>
                    <p style="margin:5px 0;">
                    <b>Documento:</b> 
                    <span style="background:#e2e8f0; color:#475569; padding:2px 6px; border-radius:4px; font-weight:bold; font-size:0.85rem; border:1px solid #cbd5e1; text-transform: uppercase;">
                        ${datos.tipo_documento || 'CI'}
                    </span> 
                    <span style="margin-left:5px; font-weight: bold;">${datos.ci}</span>
                </p>

                    
                    <p style="margin:8px 0; padding: 10px; background: #e0f2fe; border-radius: 6px; border: 1px solid #bae6fd;">
                        <b>Cód. Apostilla:</b> 
                        <span style="color:#2563eb; font-weight:900; font-family: monospace; font-size: 1.5rem; display: block; text-align: center; margin-top: 5px;">
                            ${datos.apostilla || '<span style="color:#64748b; font-weight:normal; font-size:1rem;">No requiere</span>'}
                        </span>
                    </p>

                    <p style="margin:5px 0;"><b>Código Verif Ficha:</b> <span style="color:#4b5563; font-weight:normal;">${datos.codigoVer || '—'}</span></p>
                </div>
                <div style="margin-top:15px">
                    <label style="font-weight:bold; display:block; margin-bottom:5px;">Seleccionar Resultado:</label>
                    ${buildSelectHtml(datos.estadoId)}
                </div>`,
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cerrar',
            confirmButtonColor: '#16a34a',
            preConfirm: () => document.getElementById('swEstado')?.value
        });

        if (nuevoEstado) {
            try {
                const res = await fetch(datos.url, {
                    method: 'PUT',
                    headers: { 
                        'Content-Type': 'application/json', 
                        'X-CSRF-TOKEN': token, 
                        'X-Requested-With': 'XMLHttpRequest' 
                    },
                    body: JSON.stringify({ estado_id: nuevoEstado })
                });
                const data = await res.json();
                if (data.ok) {
                    Swal.fire({ icon: 'success', title: 'Actualizado', timer: 1200, showConfirmButton: false })
                    .then(() => window.location.reload());
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            } catch (err) { Swal.fire('Error', 'No se pudo conectar con el servidor', 'error'); }
        }
    }

    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('.btn-ver');
        if (!btn) return;
        ev.preventDefault();
        const asignadoId = btn.getAttribute('data-asignado-id');
        if (!ES_ADMIN && asignadoId && asignadoId !== "" && String(asignadoId) !== String(MI_ID)) {
            Swal.fire({ icon: 'error', title: 'Ficha Ocupada', text: 'Esta ficha ya está siendo atendida por otro operador.' });
            return;
        }
        ejecutarCorroboracion({
            url: btn.dataset.url,
            tipo_documento: btn.dataset.tipoDoc,
            persona: btn.dataset.persona,
            ci: btn.dataset.ci,
            codigoVer: btn.dataset.codigoVer,
            estadoId: btn.dataset.estadoId,
            numFicha: btn.dataset.numFicha,
            fecha: btn.dataset.fecha,
            apostilla: btn.dataset.apostilla
        });
    });
})();
</script>
@endpush