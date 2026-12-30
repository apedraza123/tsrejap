@extends('layouts.admin')

@section('title', 'Auditoría OTP')

@section('content')

<!-- Estilos para el Modal (Se pueden mover a estilos.css luego) -->
<style>
    .modal-overlay {
        display: none; /* Oculto por defecto */
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background-color: rgba(15, 23, 42, 0.6);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(2px);
    }
    .modal-box {
        background: #fff;
        width: 95%;
        max-width: 650px;
        border-radius: 10px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
        padding: 25px;
    }
    .modal-close-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: none;
        border: none;
        font-size: 24px;
        line-height: 1;
        cursor: pointer;
        color: #6b7280;
        transition: color 0.2s;
    }
    .modal-close-btn:hover { color: #ef4444; }
    
    .modal-section-title {
        font-size: 14px;
        text-transform: uppercase;
        font-weight: 700;
        color: #4b5563;
        border-bottom: 2px solid #e5e7eb;
        padding-bottom: 6px;
        margin: 20px 0 10px 0;
    }
    .modal-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        font-size: 14px;
    }
    .modal-grid span { color: #6b7280; display: block; font-size: 12px; margin-bottom: 2px;}
    .modal-grid strong { color: #111827; }
</style>

<div class="adm-container">
    <div class="admin-toolbar" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
        <div style="text-align: left;">
            <h1 class="h1" style="margin-bottom: 4px;">Auditoría de OTP</h1>
            <p class="adm-subtitle" style="margin: 0;">Registro histórico de validaciones (Solo lectura).</p>
        </div>
        <div>
            <a href="{{ route('admin.dashboard') }}" class="btn-ir-panel" style="background: #6b7280;">Volver al Panel</a>
        </div>
    </div>

    <!-- Filtros -->
    <form method="GET" action="{{ route('admin.otp_auditoria.index') }}" class="filtro-grid" style="margin-bottom: 20px;">
        <div>
            <label for="fecha">Filtrar por Fecha</label>
            <input type="date" name="fecha" id="fecha" value="{{ request('fecha') }}" class="control">
        </div>
        <div>
            <label for="resultado">Filtrar por Resultado</label>
            <select name="resultado" id="resultado" class="control">
                <option value="">Todos los eventos</option>
                <option value="VALIDO" {{ request('resultado') == 'VALIDO' ? 'selected' : '' }}>VÁLIDO</option>
                <option value="INVALIDO" {{ request('resultado') == 'INVALIDO' ? 'selected' : '' }}>INVÁLIDO</option>
                <option value="EXPIRADO" {{ request('resultado') == 'EXPIRADO' ? 'selected' : '' }}>EXPIRADO</option>
                <option value="BLOQUEADO" {{ request('resultado') == 'BLOQUEADO' ? 'selected' : '' }}>BLOQUEADO</option>
                <option value="REENVIADO" {{ request('resultado') == 'REENVIADO' ? 'selected' : '' }}>REENVIADO</option>
            </select>
        </div>
        <div style="display: flex; gap: 10px; align-items: flex-end;">
            <button type="submit" class="btnReFil">Filtrar</button>
            @if(request()->anyFilled(['fecha', 'resultado']))
                <a href="{{ route('admin.otp_auditoria.index') }}" class="btnReFil" style="background: #6b7280; text-decoration: none;">Limpiar</a>
            @endif
        </div>
    </form>

    <div class="contenedor-tabla-scroll">
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th style="width: 15%;">Fecha/Hora</th>
                    <th style="width: 25%;">CI / Correo</th>
                    <th style="width: 15%;">Resultado</th>
                    <th style="width: 10%;">Intento</th>
                    <th style="width: 25%;">Motivo</th>
                    <th style="width: 10%; text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditorias as $audit)
                    <tr>
                        <td>{{ $audit->created_at?->format('d/m/Y H:i') ?? 'N/D' }}</td>
                        
                        <td>
                            @if($audit->preReserva)
                                <strong>{{ $audit->preReserva?->ci ?? 'N/D' }}</strong><br>
                                <span style="font-size: 11px; color: #6b7280;">{{ $audit->preReserva?->email ?? 'N/D' }}</span>
                            @else
                                <span style="color: #999;">N/D</span>
                            @endif
                        </td>
                        
                        <td style="text-align: center;">
                            @if($audit->resultado === 'VALIDO')
                                <span class="badge-estado atendido">VÁLIDO</span>
                            @elseif($audit->resultado === 'INVALIDO')
                                <span class="badge-estado pendiente" style="background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171;">INVÁLIDO</span>
                            @elseif($audit->resultado === 'BLOQUEADO')
                                <span class="badge-estado" style="background-color: #111827; color: #fff; border: 1px solid #000;">BLOQUEADO</span>
                            @elseif($audit->resultado === 'EXPIRADO')
                                <span class="badge-estado" style="background-color: #f3f4f6; color: #4b5563; border: 1px solid #d1d5db;">EXPIRADO</span>
                            @elseif($audit->resultado === 'REENVIADO')
                                <span class="badge-estado" style="background-color: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe;">REENVIADO</span>
                            @else
                                <span class="badge-estado">{{ $audit->resultado }}</span>
                            @endif
                        </td>
                        
                        <td style="text-align: center;">{{ $audit->numero_intento }}</td>
                        <td title="{{ $audit->motivo }}">{{ Str::limit($audit->motivo, 30) }}</td>
                        <td style="text-align: center;">
                            <button type="button" class="enlace-ver" onclick="abrirModal({{ $audit->id }})" style="background:none; border:none; cursor:pointer; font-size: 13px; font-weight: bold;">
                                Ver
                            </button>
                        </td>
                    </tr>

                    <!-- ============================================== -->
                    <!-- MODAL PARA ESTE REGISTRO -->
                    <!-- ============================================== -->
                    <div id="modal-{{ $audit->id }}" class="modal-overlay" onclick="cerrarModalAfuera(event, {{ $audit->id }})">
                        <div class="modal-box">
                            <button type="button" class="modal-close-btn" onclick="cerrarModal({{ $audit->id }})">&times;</button>
                            
                            <h2 style="margin: 0 0 5px 0; font-size: 20px; color: #111827;">Detalle de Auditoría OTP</h2>
                            <p style="margin: 0 0 20px 0; font-size: 13px; color: #6b7280;">Inspección técnica (Solo lectura)</p>

                            <!-- PRE-RESERVA -->
                            <div class="modal-section-title" style="color: #047857; border-color: #a7f3d0;">Pre-reserva</div>
                            <div class="modal-grid">
                                <div><span>CI:</span> <strong>{{ $audit->preReserva?->ci ?? 'N/D' }}</strong></div>
                                <div><span>Nombre:</span> <strong>{{ $audit->preReserva?->nombres ?? 'N/D' }} {{ $audit->preReserva?->apellido_paterno ?? '' }}</strong></div>
                                <div><span>Correo:</span> <strong>{{ $audit->preReserva?->email ?? 'N/D' }}</strong></div>
                                <div><span>Servicio:</span> <strong>{{ $audit->preReserva?->servicio?->nombre ?? 'N/D' }}</strong></div>
                                <div><span>Fecha:</span> <strong>{{ $audit->preReserva ? \Carbon\Carbon::parse($audit->preReserva->fecha)->format('d/m/Y') : 'N/D' }}</strong></div>
                            </div>

                            <!-- EVENTO OTP -->
                            <div class="modal-section-title" style="color: #1d4ed8; border-color: #bfdbfe;">Evento OTP</div>
                            <div class="modal-grid">
                                <div><span>Resultado:</span> <strong>{{ $audit->resultado }}</strong></div>
                                <div><span>Intento:</span> <strong>{{ $audit->numero_intento }}</strong></div>
                                <div><span>Fecha/Hora:</span> <strong>{{ $audit->created_at?->format('d/m/Y H:i:s') ?? 'N/D' }}</strong></div>
                                <div style="grid-column: 1 / -1;"><span>Motivo:</span> <strong>{{ $audit->motivo }}</strong></div>
                            </div>

                            <!-- INFORMACIÓN TÉCNICA -->
                            <div class="modal-section-title" style="color: #b45309; border-color: #fde68a;">Información técnica</div>
                            <div class="modal-grid">
                                <div><span>IP:</span> <strong style="font-family: monospace;">{{ $audit->ip_address ?? 'Desconocida' }}</strong></div>
                                <div style="grid-column: 1 / -1;"><span>Device Fingerprint:</span> <strong style="font-family: monospace; word-break: break-all;">{{ $audit->device_fingerprint ?? 'N/D' }}</strong></div>
                                <div style="grid-column: 1 / -1;"><span>User-Agent:</span> <strong style="font-family: monospace; word-break: break-all; color: #92400e;">{{ $audit->user_agent ?? 'N/D' }}</strong></div>
                            </div>
                        </div>
                    </div>
                    <!-- ============================================== -->

                @empty
                    <tr>
                        <td colspan="6" class="mensaje-sin-registros" style="text-align: center; padding: 20px;">
                            No se encontraron registros de auditoría.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="paginacion-container" style="margin-top: 20px;">
        {{ $auditorias->links() }}
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Función para abrir el modal
    function abrirModal(id) {
        document.getElementById('modal-' + id).style.display = 'flex';
        document.body.style.overflow = 'hidden'; // Evitar scroll de fondo
    }

    // Función para cerrar el modal desde la X
    function cerrarModal(id) {
        document.getElementById('modal-' + id).style.display = 'none';
        document.body.style.overflow = 'auto'; // Restaurar scroll
    }

    // Función para cerrar el modal al hacer clic en el fondo oscuro
    function cerrarModalAfuera(event, id) {
        if (event.target.id === 'modal-' + id) {
            cerrarModal(id);
        }
    }
</script>
@endpush