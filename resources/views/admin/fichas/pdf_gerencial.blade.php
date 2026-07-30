<!DOCTYPE html>
<html>
<head>
    <title>Reporte de Gestión</title>
    <style>
        body { font-family: sans-serif; color: #333; font-size: 11px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 3px solid #004a99; padding-bottom: 10px; }
        
        /* Simulación de Grid con Tablas para los KPIs */
        .kpi-table { width: 100%; border-spacing: 10px; margin-bottom: 20px; }
        .kpi-box { 
            text-align: center; padding: 10px; 
            border: 1px solid #e2e8f0; background: #fff; 
            width: 25%;
        }
        .kpi-num { font-size: 20px; font-weight: bold; display: block; margin-top: 5px; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #555; font-weight: bold;}

        /* Bordes de colores */
        .b-total { border-top: 4px solid #64748b; }
        .b-atend { border-top: 4px solid #16a34a; }
        .b-rev   { border-top: 4px solid #0ea5e9; }
        .b-efi   { border-top: 4px solid #f59e0b; }

        /* Tablas de Datos */
        .section-title { 
            font-size: 12px; font-weight: bold; margin-top: 25px; margin-bottom: 5px; 
            color: #004a99; border-left: 4px solid #004a99; padding-left: 5px; 
        }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th { background: #f1f5f9; padding: 8px; text-align: center; border-bottom: 2px solid #ccc; font-size: 10px; text-transform: uppercase;}
        td { border-bottom: 1px solid #eee; padding: 6px; text-align: center; }
        
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #999; border-top: 1px solid #eee; padding-top: 5px;}
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin:0; color:#004a99;">CONSEJO DE LA MAGISTRATURA</h2>
        <h4 style="margin:5px 0; color:#666;">REPORTE DE GESTIÓN ({{ $operador }})</h4>
        <div style="font-size: 9px;">Periodo: {{ $rango }} | Emisión: {{ $fecha_emision }}</div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box b-total">
                <span class="kpi-label">Mis Fichas / Global</span>
                <span class="kpi-num" style="color:#1e293b">
                    {{ $totalRegistradas }} <span style="font-size: 12px; color: #64748b;">/ {{ $globalRegistradas }}</span>
                </span>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px;">
                    Partic: {{ $globalRegistradas > 0 ? round(($totalRegistradas / $globalRegistradas)*100) : 0 }}%
                </div>
            </td>
            
            <td class="kpi-box b-atend">
                <span class="kpi-label">Atendidas</span>
                <span class="kpi-num" style="color:#16a34a">{{ $totalAtendidas }}</span>
            </td>
            <td class="kpi-box b-rev">
                <span class="kpi-label">En Revisión</span>
                <span class="kpi-num" style="color:#0ea5e9">{{ $totalRevision }}</span>
            </td>
            <td class="kpi-box b-efi">
                <span class="kpi-label">Eficiencia</span>
                <span class="kpi-num" style="color:#b45309">{{ $eficiencia }}%</span>
            </td>
        </tr>
    </table>

    <div class="section-title">DETALLE POR PERIODO</div>
    <table>
        <thead>
            <tr>
                <th style="text-align: left;">Fecha</th>
                <th>Pendientes</th>
                <th style="color:#0ea5e9;">Revisión</th>
                <th style="color:#16a34a;">Atendidas</th>
                <th style="color:#dc2626;">Canceladas</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tablaResumen as $fecha => $d)
            <tr>
                <td style="text-align: left; font-weight:bold;">{{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}</td>
                <td>{{ $d['pendientes'] }}</td>
                <td style="color:#0369a1; font-weight:bold;">{{ $d['revision'] }}</td>
                <td style="color:#15803d; font-weight:bold;">{{ $d['atendidas'] }}</td>
                <td style="color:#b91c1c; font-weight:bold;">{{ $d['canceladas'] }}</td>
                <td style="background:#f8fafc; font-weight:bold;">{{ $d['total'] }}</td>
            </tr>
            @empty
            <tr><td colspan="6">Sin registros en este periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">DISTRIBUCIÓN POR TIPO DE ATENCIÓN</div>
    <table>
        <thead>
            <tr>
                <th style="text-align: left; background:#475569; color:white;">Categoría</th>
                <th style="background:#475569; color:white;">Cantidad</th>
                <th style="background:#475569; color:white;">%</th>
            </tr>
        </thead>
        <tbody>
            @foreach($distribucion as $nombre => $cant)
            <tr>
                <td style="text-align: left;">{{ $nombre }}</td>
                <td>{{ $cant }}</td>
                <td>{{ $totalRegistradas > 0 ? number_format(($cant/$totalRegistradas)*100, 1) : 0 }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Documento generado por el Sistema de Fichas. Página 1
    </div>
</body>
</html>