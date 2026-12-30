<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante de Ficha {{ $numeroFicha }}</title>
    <link rel="stylesheet" href="{{ resource_path('css/pdf.css') }}">
</head>
<body>
    @php
        $logoPath = public_path('images/logo-consejo-magistratura.jpg');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('img/LogoSegundo.png');
        }
        $sucursalNombre = $ficha->sucursal->nombre ?? ($sucursal->nombre ?? 'Oficina Central Cochabamba');
        $prefijoFicha   = !empty($numeroFicha) ? strtoupper(substr((string) $numeroFicha, 0, 1)) : 'G';
    @endphp

    <div class="pdf-card">
        {{-- Encabezado institucional oscuro con logo y Distrito dinámico --}}
        <table class="pdf-header-table">
            <tr>
                <td class="pdf-header-logo-cell">
                    <img class="pdf-logo" src="{{ $logoPath }}" alt="Consejo de la Magistratura">
                </td>
                <td class="pdf-header-meta-cell">
                    <p class="pdf-doc-kicker">Sistema de Reserva de Fichas</p>
                    <p class="pdf-doc-title">Comprobante de Reserva</p>
                    <span class="pdf-distrito-badge">
                        Distrito: {{ $ficha->sucursal->departamento ?? 'Cochabamba' }}
                    </span>
                </td>
            </tr>
        </table>

        {{-- Franja delgada tricolor (rojo, amarillo, verde) --}}
        <table class="pdf-tricolor" aria-hidden="true">
            <tr>
                <td class="tri-rojo"></td>
                <td class="tri-amarillo"></td>
                <td class="tri-verde"></td>
            </tr>
        </table>

        {{-- Cuerpo limpio en fondo blanco apto para impresión --}}
        <div class="pdf-body">
            <table class="pdf-ticket-highlight">
                <tr>
                    <td class="pdf-ticket-num-cell">
                        <p class="pdf-caption">Número de Ficha</p>
                        <p class="pdf-ficha-number">{{ $numeroFicha }}</p>
                    </td>
                    <td class="pdf-ticket-date-cell">
                        <p class="pdf-caption">Fecha y Hora Programada</p>
                        <p class="pdf-cita-fecha">{{ $fecha }}</p>
                        <p class="pdf-cita-hora">
                            Hora estimada de atención: {{ !empty($hora_atencion) ? $hora_atencion : 'Según orden de llegada' }}
                        </p>
                    </td>
                </tr>
            </table>

            <table class="pdf-details-table">
                <tr>
                    <th>Sucursal de Atención</th>
                    <td><strong>{{ $sucursalNombre }}</strong> (Distrito {{ $ficha->sucursal->departamento ?? 'Cochabamba' }})</td>
                </tr>
                <tr>
                    <th>Servicio / Trámite</th>
                    <td><strong>{{ $servicio }}</strong></td>
                </tr>
                @if(!empty($codigo_apostilla))
                    <tr>
                        <th>Código del Trámite</th>
                        <td class="pdf-mono">{{ $codigo_apostilla }}</td>
                    </tr>
                @endif
                <tr>
                    <th>Nombre del Ciudadano</th>
                    <td>{{ $nombre_completo }}</td>
                </tr>
                <tr>
                    <th>{{ $tipo_documento ?? 'Documento de Identidad' }}</th>
                    <td class="pdf-mono">{{ $ci }}</td>
                </tr>
                @if(!empty($verify_code))
                    <tr>
                        <th>Código de Verificación</th>
                        <td class="pdf-mono">{{ $verify_code }}</td>
                    </tr>
                @endif
            </table>

            @if(!empty($verify_code) && !empty($verificar_url))
                <div class="pdf-verify-box">
                    <p class="pdf-verify-title">
                        <strong>Autenticidad del Comprobante:</strong> Código <span class="pdf-mono">{{ $verify_code }}</span>
                    </p>
                    <p class="pdf-verify-url">Verificación en línea: {{ $verificar_url }}</p>
                </div>
            @endif

            @if($prefijoFicha !== 'G')
                <div class="pdf-warning-box">
                    <p class="pdf-warning-title">Aviso Obligatorio — Categoría Preferencial ({{ $prefijoFicha }})</p>
                    <p class="pdf-warning-text">
                        Esta ficha fue emitida bajo atención preferencial. Al presentarse en ventanilla es obligatorio exhibir el <strong>documento original vigente</strong> que respalde su condición.
                    </p>
                    <ul class="pdf-warning-list">
                        <li>En caso de no acreditar la condición preferencial, la ficha será anulada en ventanilla.</li>
                        <li>Presentarse al menos 10 minutos antes de la hora estimada con todos los requisitos del trámite.</li>
                    </ul>
                </div>
            @endif
        </div>

        <div class="pdf-footer">
            Consejo de la Magistratura · Distrito {{ $ficha->sucursal->departamento ?? 'Cochabamba' }} · Impreso el {{ now()->format('d/m/Y H:i') }}
        </div>

        <table class="pdf-tricolor" aria-hidden="true">
            <tr>
                <td class="tri-rojo"></td>
                <td class="tri-amarillo"></td>
                <td class="tri-verde"></td>
            </tr>
        </table>
    </div>
</body>
</html>
