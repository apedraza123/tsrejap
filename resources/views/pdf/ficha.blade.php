<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Ficha de Reserva</title>
  <style>
    /* CSS incrustado para evitar problemas de ruta con DomPDF */
    body {
        font-family: Arial, sans-serif;
        font-size: 12pt;
        color: #333;
    }
    .container {
        width: 100%;
        max-width: 700px;
        margin: 0 auto;
        padding: 20px;
    }
    .logo {
        display: block;
        margin-bottom: 20px;
    }
    h2 {
        color: #2563eb;
        border-bottom: 2px solid #2563eb;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }
    p {
        margin-bottom: 8px;
        line-height: 1.5;
    }
    .lbl {
        font-weight: bold;
        color: #000;
        margin-right: 5px;
    }
    .small {
        font-size: 10pt;
        color: #555;
        margin-top: 15px;
    }
    
    /* Estilos de la Advertencia */
    .advertencia-box {
        margin-top: 40px; 
        border: 2px solid #dc2626; 
        background-color: #fef2f2;
        padding: 15px; 
        border-radius: 8px;
    }
    .advertencia-titulo {
        color: #dc2626; 
        margin-top: 0; 
        text-align: center;
        font-size: 12pt;
        font-weight: bold;
        text-transform: uppercase;
        margin-bottom: 10px;
    }
    .advertencia-texto {
        font-size: 10pt; 
        line-height: 1.4;
        color: #dc2626;
        text-align: justify;
    }
    .advertencia-lista {
        font-size: 9pt; 
        color: #991b1b;
        margin-top: 5px;
        padding-left: 20px;
    }
    .advertencia-lista li {
        margin-bottom: 4px;
    }
  </style>
</head>
<body>
  <div class="container">
    {{-- Logo: Usamos public_path para asegurar que DomPDF lo encuentre --}}
    <img class="logo" src="{{ public_path('img/LogoSegundo.png') }}" width="150" alt="Logo">
    
    <h2>Ficha de Reserva</h2>

    <p><span class="lbl">Número de Ficha:</span> <span style="font-size: 1.4em; font-weight: bold;">{{ $numeroFicha }}</span></p>
    
    <p><span class="lbl">Servicio:</span> {{ $servicio }}</p>
    
    @if(!empty($codigo_apostilla))
        <p><span class="lbl">Código de Apostilla:</span> <span style="font-family: monospace; font-size: 1.1em;">{{ $codigo_apostilla }}</span></p>
    @endif

    <p><span class="lbl">Fecha de Cita:</span> {{ $fecha }}</p>
    @if(!empty($hora_atencion))
        <p><span class="lbl">Hora Estimada de Atención:</span> <span style="font-size: 1.1em; font-weight: bold; color: #2563eb;">{{ $hora_atencion }}</span></p>
    @endif
    <p><span class="lbl">Nombre Completo:</span> {{ $nombre_completo }}</p>
  
{{-- DINAMICO DEL DOCUMENTO --}}
    <p><span class="lbl">{{ $tipo_documento ?? 'CI' }}:</span> {{ $ci }}</p>

    @if(!empty($verify_code))
      <div style="margin-top: 20px; padding: 10px; background: #f1f5f9; border-radius: 5px;">
        <p style="margin:0;"><span class="lbl">Código de Verificación:</span> <strong>{{ $verify_code }}</strong></p>
        @if(!empty($verificar_url))
          <p style="margin:5px 0 0 0; font-size: 9pt;">Verificar en: <a href="{{ $verificar_url }}">{{ $verificar_url }}</a></p>
        @endif
      </div>
    @endif

    {{-- Lógica de Advertencia Prioritaria --}}
    @if(isset($numeroFicha) && $numeroFicha[0] !== 'G')
        <div class="advertencia-box">
            <h3 class="advertencia-titulo">Advertencia de Seguridad</h3>
            
            <p class="advertencia-texto">
                Usted ha registrado esta reserva bajo una <strong>Categoría Preferencial ({{ substr($numeroFicha, 0, 1) }})</strong>.
            </p>

            <p class="advertencia-texto">
                <strong>IMPORTANTE:</strong> El uso indebido de categorías prioritarias (Adulto Mayor, Discapacidad, Embarazada) es una falta grave. Al momento de su atención, <strong>es obligatorio presentar el documento original</strong> que acredite su condición.
            </p>

            <ul class="advertencia-lista">
                <li>Si no presenta el documento, su ficha será <strong>ANULADA INMEDIATAMENTE</strong>.</li>
                <li>Deberá generar una nueva reserva y esperar un nuevo turno.</li>
            </ul>
        </div>
    @endif

  </div>
</body>
</html>