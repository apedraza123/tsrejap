<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Fichas - Consejo de la Magistratura</title>
    <style>
        @page { margin: 1cm; size: letter landscape; }
        body { 
            font-family: 'Helvetica', 'Arial', sans-serif; 
            font-size: 10px; 
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        /* Encabezado Elegante */
        .header { 
            text-align: center; 
            margin-bottom: 25px; 
            padding: 20px;
            background-color: #f8fafc;
            border-bottom: 3px solid #004a99;
            border-radius: 0 0 10px 10px;
        }
        .header h1 { font-size: 20px; margin: 0; color: #004a99; letter-spacing: 1px; }
        .header h2 { font-size: 12px; margin: 5px 0; color: #64748b; font-weight: normal; }
        .meta-info { font-size: 9px; margin-top: 10px; color: #475569; }

        /* Tabla Estilizada */
        table { width: 100%; border-collapse: collapse; table-layout: fixed; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th { 
            background-color: #004a99; 
            color: #ffffff; 
            padding: 10px 5px; 
            text-align: center; 
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #003d80;
        }
        /* Se agregó word-wrap para que los correos largos no rompan la tabla */
        td { padding: 8px 5px; border: 1px solid #e2e8f0; vertical-align: middle; word-wrap: break-word; }
        
        /* Colores de Estado */
        .badge { 
            padding: 3px 7px; 
            border-radius: 10px; 
            font-size: 8px; 
            font-weight: bold; 
            text-transform: uppercase; 
            display: inline-block;
        }
        .bg-atendido { background-color: #dcfce7; color: #166534; }
        .bg-cancelado { background-color: #fee2e2; color: #991b1b; }
        .bg-pendiente { background-color: #fef3c7; color: #92400e; }

        /* Utilidades */
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .row-even { background-color: #ffffff; }
        .row-odd { background-color: #f8fafc; }

        .footer { 
            position: fixed; 
            bottom: -10px; 
            width: 100%; 
            text-align: center; 
            font-size: 8px; 
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>CONSEJO DE LA MAGISTRATURA</h1>
        <h2>{{ $titulo ?? 'REPORTE GENERAL DE GESTIÓN' }}</h2>
        <div class="meta-info">
            Operador: <strong>{{ $operador }}</strong> | 
            Fecha de Emisión: <strong>{{ $fecha }}</strong>
            @if(isset($rango)) <br>Periodo: <strong>{{ $rango }}</strong> @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 8%;">Fecha</th>
                <th style="width: 8%;"># Ficha</th>
                <th style="width: 14%;">Servicio</th>
                <th style="width: 10%;">Estado</th>
                <th style="width: 12%;">Documento</th>
                <th style="width: 22%;">Nombre del Ciudadano</th>
                <th style="width: 18%;">Correo Electrónico</th>
                <th style="width: 8%;">Hora</th>
            </tr>
        </thead>
        <tbody>
            @foreach($fichas as $index => $f)
            <tr class="{{ $index % 2 == 0 ? 'row-even' : 'row-odd' }}">
                <td class="text-center">{{ optional($f->fecha_reserva)->format('d/m/Y') ?? 'S/F' }}</td>
                
                {{-- AQUÍ ESTÁ EL CAMBIO: Número de ficha oscuro, grande y súper negrita --}}
                <td class="text-center">
                    <span style="color: #111827; font-weight: 900; font-size: 11px;">
                        {{ $f->codigo_completo }}
                    </span>
                </td>

                <td>{{ $f->servicio->nombre ?? 'N/A' }}</td>
                <td class="text-center">
                    @php
                        $estadoNom = mb_strtolower($f->estado->nombre ?? 'pendiente');
                        $clase = 'bg-pendiente';
                        if(str_contains($estadoNom, 'atendido')) $clase = 'bg-atendido';
                        if(str_contains($estadoNom, 'cancelado')) $clase = 'bg-cancelado';
                    @endphp
                    <span class="badge {{ $clase }}">{{ $f->estado->nombre ?? 'Pendiente' }}</span>
                </td>
               <td><strong>{{ $f->persona->tipoDocumento->sigla ?? 'CI' }}:</strong> {{ $f->persona->ci ?? 'S/N' }}{{ $f->persona->ci_ext ? ' - '.$f->persona->ci_ext : '' }}</td>
               
               <td style="font-size: 9px;">
                    <strong>
                        {{ trim(($f->persona->nombre ?? '').' '.($f->persona->apellido_paterno ?? '').' '.($f->persona->apellido_materno ?? '')) }}
                    </strong>
                </td>               
                
                {{-- NUEVA COLUMNA DE CORREO --}}
                <td style="font-size: 8px; color: #475569;">
                    {{ $f->persona->email ?? 'Sin correo registrado' }}
                </td>

                <td class="text-center font-bold">{{ $f->atendido_en ? $f->atendido_en->format('H:i') : '--:--' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Este documento es un reporte oficial generado por el sistema de gestión del Consejo de la Magistratura. 
        Página 1 | Generado el: {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>