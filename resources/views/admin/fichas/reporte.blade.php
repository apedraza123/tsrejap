@extends(auth()->user()->hasRole('Operador') ? 'layouts.operador' : 'layouts.admin')
@section('title','Reportes de Fichas')

@section('content')
@php
    $esOperador = auth()->check() && auth()->user()->hasRole('Operador');
    $hoyISO     = now()->toDateString();
    
    $totalPendientes = $rows->sum('pendientes');
    $totalAtendidas  = $rows->sum('atendidas');
    $totalRevision   = $rows->sum('revision');
    $granTotal       = $rows->sum('total');
@endphp

<div class="adm-container">
    <h1 class="h1">Reportes de Fichas</h1>

    {{-- 1. TARJETAS DE RESUMEN (KPIs) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px;">
        <div class="card" style="border-top: 4px solid #64748b; text-align: center; padding: 15px;">
    @if($esOperador)
        {{-- Diseño para Operador: Muestra PROPIO / GLOBAL --}}
        <span style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: bold;">Mis Fichas / Global</span>
        <div style="font-size: 24px; font-weight: bold; color: #1e293b; display: flex; align-items: baseline; justify-content: center; gap: 5px;">
            <span>{{ $granTotal }}</span>
            <span style="font-size: 14px; color: #94a3b8; font-weight: normal;">/ {{ $totalGlobal ?? $granTotal }}</span>
        </div>
        {{-- Barra de progreso visual opcional --}}
        <div style="width: 100%; background: #f1f5f9; height: 4px; border-radius: 2px; margin-top: 5px;">
            @php $porcentaje = ($totalGlobal > 0) ? ($granTotal / $totalGlobal) * 100 : 0; @endphp
            <div style="background: #64748b; width: {{ $porcentaje }}%; height: 100%; border-radius: 2px;"></div>
        </div>
        <div style="font-size: 9px; color: #64748b; margin-top: 3px;">Partic: {{ round($porcentaje) }}%</div>
    @else
        {{-- Diseño para Admin: Muestra solo el Total --}}
        <span style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: bold;">Total Registradas</span>
        <div style="font-size: 24px; font-weight: bold; color: #1e293b;">{{ $granTotal }}</div>
    @endif
</div>
    </div>

    {{-- 2. FILTROS --}}
    <form method="GET" class="card" style="margin-bottom:20px; padding: 20px;">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:15px; align-items: end;">
            <div>
                <label style="font-size: 12px; font-weight: bold; color: #4b5563;">Nivel</label>
                <select name="nivel" class="control" style="width:100%; margin-top: 5px;">
                    @foreach(['fecha'=>'Por día','mes'=>'Por mes','anio'=>'Por año'] as $k=>$lbl)
                        <option value="{{ $k }}" {{ request('nivel','fecha')===$k?'selected':'' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="font-size: 12px; font-weight: bold; color: #4b5563;">Desde</label>
                <input type="date" name="fecha_desde" value="{{ request('fecha_desde', $esOperador ? $hoyISO : '') }}" 
                       {{ $esOperador ? 'readonly' : '' }} class="control" style="width:100%; margin-top: 5px;">
            </div>
            <div>
                <label style="font-size: 12px; font-weight: bold; color: #4b5563;">Hasta</label>
                <input type="date" name="fecha_hasta" value="{{ request('fecha_hasta', $esOperador ? $hoyISO : '') }}" 
                       {{ $esOperador ? 'readonly' : '' }} class="control" style="width:100%; margin-top: 5px;">
            </div>
            <div>
                <label style="font-size: 12px; font-weight: bold; color: #4b5563;">Servicio</label>
                <select name="servicio_id" class="control" style="width:100%; margin-top: 5px;">
                    <option value="">Todos</option>
                    @foreach($servicios as $s)
                        <option value="{{ $s->id }}" {{ request('servicio_id')==$s->id?'selected':'' }}>{{ $s->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="font-size: 12px; font-weight: bold; color: #4b5563;">Prioridad</label>
                {{-- CAMBIO 1: Prioridad dinámica desde Base de Datos --}}
                <select name="tipo_persona" class="control" style="width:100%; margin-top: 5px;">
                    <option value="">Todas</option>
                    @foreach($tiposPersonas as $tp)
                        <option value="{{ $tp->sigla }}" {{ request('tipo_persona') == $tp->sigla ? 'selected' : '' }}>{{ $tp->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <div class="botones-reporte" style="display: flex; gap: 8px;">
                    <button type="submit" class="btnReFil" style="background:#2563eb; color:white; border:none; cursor:pointer;">Filtrar</button>
                    <a href="#" id="btnExportCsv" class="btnReFil" style="background:#16a34a; text-decoration:none; color:white;">CSV</a>
                    <a href="#" id="btnExportPdf" class="btnReFil" style="background:#dc2626; text-decoration:none; color:white;" target="_blank">PDF</a>
                </div>
            </div>
        </div>
    </form>

    {{-- 3. TABLA DE DATOS --}}
    <div class="card" style="overflow-x:auto; padding: 0; margin-bottom: 25px;">
        <table class="tabla-datos" style="margin: 0;">
            <thead style="background: #f8fafc;">
                <tr>
                    <th style="padding: 15px;">Periodo ({{ ucfirst($nivel) }})</th>
                    <th>Pendientes</th>
                    <th style="color: #0ea5e9;">En Revisión</th>
                    <th style="color: #16a34a;">Atendidas</th>
                    <th style="color: #dc2626;">Canceladas</th>
                    <th style="background: #f1f5f9; font-weight: bold;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 15px; font-weight: bold;">{{ $r->grupo }}</td>
                        <td>{{ $r->pendientes }}</td>
                        <td style="color: #0ea5e9; font-weight: bold;">{{ $r->revision }}</td>
                        <td style="color: #16a34a; font-weight: bold;">{{ $r->atendidas }}</td>
                        <td style="color: #dc2626; font-weight: bold;">{{ $r->canceladas }}</td>
                        <td style="background: #f8fafc; font-weight: bold;">{{ $r->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="padding: 40px; text-align: center; color: #94a3b8;">Sin registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- 4. GRÁFICOS Y TOP --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
        
        {{-- Distribución por Atención DINÁMICA --}}
        <div class="card" style="padding: 20px;">
            <h2 class="h2" style="margin-bottom: 15px; font-size: 16px;">📊 Distribución por Atención</h2>
            @php
                $totalGrafico = array_sum($distribucionPrioridad) ?: 1;
            @endphp
            <div style="display: flex; flex-direction: column; gap: 12px;">
                {{-- CAMBIO 2: Gráfico dinámico basado en las categorías de la DB --}}
                @foreach($tiposPersonas as $tp)
                    @php 
                        $valor = $distribucionPrioridad[$tp->sigla] ?? 0;
                        $porc = ($valor / $totalGrafico) * 100; 
                    @endphp
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                            <span><strong>{{ $tp->nombre }}</strong></span>
                            <span>{{ $valor }} ({{ number_format($porc, 1) }}%)</span>
                        </div>
                        <div style="background:#f1f5f9; height:8px; border-radius:4px; overflow:hidden;">
                            <div style="background:{{ $tp->color_badge }}; width:{{ $porc }}%; height:100%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Top Operadores (Solo Admin) --}}
        @if(!$esOperador)
        <div class="card" style="padding: 20px;">
            <h2 class="h2" style="margin-bottom: 15px; font-size: 16px;">🏆 Top Operadores</h2>
            @forelse($topPorUsuario as $index => $row)
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: {{ !$loop->last ? '1px solid #f1f5f9' : 'none' }};">
                    <span style="font-size: 13px;">{{ $index + 1 }}. {{ $row->atendidoPor->name ?? '—' }}</span>
                    <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                        {{ $row->cantidad }} atendidas
                    </span>
                </div>
            @empty
                <div style="text-align: center; color: #94a3b8; padding: 20px;">Sin datos.</div>
            @endforelse
        </div>
        @endif

    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    function exportar(tipo) {
        // Capturamos los valores de los inputs en el momento del clic
        const nivel = document.querySelector('select[name="nivel"]').value;
        const desde = document.querySelector('input[name="fecha_desde"]').value;
        const hasta = document.querySelector('input[name="fecha_hasta"]').value;
        const servicio = document.querySelector('select[name="servicio_id"]').value;
        const prioridad = document.querySelector('select[name="tipo_persona"]').value;

        // Definimos las rutas base
        const routeCsv = "{{ $esOperador ? route('operador.fichas.csv') : route('admin.fichas.reporte_csv') }}";
       const routePdf = "{{ $esOperador ? route('operador.reportes.pdf_gerencial') : route('admin.reportes.pdf_gerencial') }}";

        
        const baseUrl = (tipo === 'csv') ? routeCsv : routePdf;

        // Construimos la URL con los parámetros actuales
        const params = new URLSearchParams({
            nivel: nivel,
            fecha_desde: desde,
            fecha_hasta: hasta,
            servicio_id: servicio,
            tipo_persona: prioridad
        });

        window.location.href = baseUrl + '?' + params.toString();
    }

    // Vinculamos los eventos a los IDs que pusimos arriba
    const btnCsv = document.getElementById('btnExportCsv');
    const btnPdf = document.getElementById('btnExportPdf');

    if(btnCsv) btnCsv.addEventListener('click', (e) => { e.preventDefault(); exportar('csv'); });
    if(btnPdf) btnPdf.addEventListener('click', (e) => { e.preventDefault(); exportar('pdf'); });
});
</script>
@endpush