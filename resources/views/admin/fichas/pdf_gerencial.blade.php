<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte Gerencial — Consejo de la Magistratura</title>
    <link rel="stylesheet" href="{{ resource_path('css/pdf_reportes.css') }}">
</head>
<body>
@php
    $logoPath = public_path('images/logo-consejo-magistratura.jpg');
    $distrito = isset($sucursal) && $sucursal?->departamento ? $sucursal->departamento : 'Cochabamba';
@endphp

    <table class="header-box">
        <tr>
            <td class="header-logo-cell">
                @if(file_exists($logoPath))
                    <img src="{{ $logoPath }}" alt="Consejo de la Magistratura" class="header-logo">
                @endif
            </td>
            <td class="header-title-cell">
                <div class="inst-kicker">Consejo de la Magistratura · Distrito: <span class="inst-distrito">{{ $distrito }}</span></div>
                <div class="inst-title">REPORTE EJECUTIVO DE GESTIÓN</div>
                <div class="inst-meta">
                    Responsable: <strong>{{ $operador }}</strong> · Periodo: <strong>{{ $rango }}</strong> · Emisión: {{ $fecha_emision }}
                </div>
            </td>
        </tr>
    </table>
    <table class="tricolor-table">
        <tr>
            <td class="tri-rojo">&nbsp;</td>
            <td class="tri-amarillo">&nbsp;</td>
            <td class="tri-verde">&nbsp;</td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box kpi-dark">
                <span class="kpi-label">Gestionadas / Global</span>
                <span class="kpi-num">{{ $totalRegistradas }} / {{ $globalRegistradas }}</span>
                <div class="kpi-sub">
                    Participación: {{ $globalRegistradas > 0 ? round(($totalRegistradas / $globalRegistradas) * 100) : 0 }}%
                </div>
            </td>
            <td class="kpi-box kpi-salvia">
                <span class="kpi-label">Atendidas</span>
                <span class="kpi-num kpi-num-salvia">{{ $totalAtendidas }}</span>
                <div class="kpi-sub">Trámites concluidos</div>
            </td>
            <td class="kpi-box kpi-arena">
                <span class="kpi-label">En Revisión</span>
                <span class="kpi-num kpi-num-arena">{{ $totalRevision }}</span>
                <div class="kpi-sub">En ventanilla</div>
            </td>
            <td class="kpi-box kpi-salvia">
                <span class="kpi-label">Eficiencia</span>
                <span class="kpi-num kpi-num-salvia">{{ $eficiencia }}%</span>
                <div class="kpi-sub">Tasa de resolución</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Detalle Consolidado por Fecha</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="th-left">Fecha</th>
                <th>Pendientes</th>
                <th>En Revisión</th>
                <th>Atendidas</th>
                <th>Canceladas</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tablaResumen as $fecha => $d)
                <tr class="{{ $loop->even ? 'row-odd' : 'row-even' }}">
                    <td class="td-left td-bold">{{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}</td>
                    <td class="td-center">{{ $d['pendientes'] }}</td>
                    <td class="td-center td-revision">{{ $d['revision'] }}</td>
                    <td class="td-center td-atendido">{{ $d['atendidas'] }}</td>
                    <td class="td-center td-cancelado">{{ $d['canceladas'] }}</td>
                    <td class="td-center td-total">{{ $d['total'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="td-center">Sin registros en este periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Distribución por Categoría de Atención</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="th-left">Categoría</th>
                <th>Cantidad</th>
                <th>Porcentaje</th>
            </tr>
        </thead>
        <tbody>
            @forelse($distribucion as $nombre => $cant)
                <tr class="{{ $loop->even ? 'row-odd' : 'row-even' }}">
                    <td class="td-left">{{ $nombre ?: 'General' }}</td>
                    <td class="td-center td-bold">{{ $cant }}</td>
                    <td class="td-center">{{ $totalRegistradas > 0 ? number_format(($cant / $totalRegistradas) * 100, 1) : 0 }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="td-center">Sin datos de distribución.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Consejo de la Magistratura — Distrito {{ $distrito }} · Reporte Oficial del Sistema de Fichas · {{ $fecha_emision }}
    </div>
</body>
</html>
