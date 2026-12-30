<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Fichas — Consejo de la Magistratura</title>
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
                <div class="inst-title">{{ $titulo ?? 'REPORTE GENERAL DE GESTIÓN DE FICHAS' }}</div>
                <div class="inst-meta">
                    Emitido por: <strong>{{ $operador }}</strong> · Fecha: <strong>{{ $fecha }}</strong>
                    @if(! empty($rango))
                        · {{ $rango }}
                    @endif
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

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-w-fecha">Fecha</th>
                <th class="col-w-ficha"># Ficha</th>
                <th class="col-w-servicio th-left">Servicio</th>
                <th class="col-w-estado">Estado</th>
                <th class="col-w-doc th-left">Documento</th>
                <th class="col-w-nombre th-left">Ciudadano</th>
                <th class="col-w-correo th-left">Correo Electrónico</th>
                <th class="col-w-hora">Hora</th>
            </tr>
        </thead>
        <tbody>
            @forelse($fichas as $index => $f)
                @php
                    $estadoNom = mb_strtolower($f->estado->nombre ?? 'pendiente', 'UTF-8');
                    $clase = 'bg-pendiente';
                    if (str_contains($estadoNom, 'atendido')) {
                        $clase = 'bg-atendido';
                    } elseif (str_contains($estadoNom, 'cancelado')) {
                        $clase = 'bg-cancelado';
                    }
                @endphp
                <tr class="{{ $index % 2 === 0 ? 'row-even' : 'row-odd' }}">
                    <td class="td-center">{{ optional($f->fecha_reserva)->format('d/m/Y') ?? 'S/F' }}</td>
                    <td class="td-center">
                        <span class="ficha-num">{{ $f->codigo_completo }}</span>
                    </td>
                    <td class="td-left">{{ $f->servicio->nombre ?? 'N/A' }}</td>
                    <td class="td-center">
                        <span class="badge {{ $clase }}">{{ $f->estado->nombre ?? 'Pendiente' }}</span>
                    </td>
                    <td class="td-left">
                        <strong>{{ $f->persona->tipoDocumento->sigla ?? 'CI' }}:</strong>
                        {{ $f->persona->ci ?? 'S/N' }}{{ $f->persona?->ci_ext ? ' - ' . $f->persona->ci_ext : '' }}
                    </td>
                    <td class="td-left td-bold">
                        {{ trim(($f->persona->nombre ?? '') . ' ' . ($f->persona->apellido_paterno ?? '') . ' ' . ($f->persona->apellido_materno ?? '')) }}
                    </td>
                    <td class="td-left td-email">
                        {{ $f->persona->email ?? 'Sin correo' }}
                    </td>
                    <td class="td-center td-bold">
                        {{ $f->atendido_en ? $f->atendido_en->format('H:i') : '--:--' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="td-center">No existen fichas registradas para los criterios seleccionados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Consejo de la Magistratura — Distrito {{ $distrito }} · Reporte Oficial · Generado el {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
