@php
  // $workdayRule (edit) o $defaults (create)
  $isEdit = isset($workdayRule);

  $fechaVal = old(
      'fecha',
      $isEdit
          ? $workdayRule->fecha->format('Y-m-d')
          : ($defaults['fecha'] ?? now()->toDateString())
  );

  $abiertoVal = old(
      'abierto',
      $isEdit
          ? (int) $workdayRule->abierto
          : (int) ($defaults['abierto'] ?? 1)
  );

  // Valores de Ventana de Reserva
  $aperturaReservaVal = old(
      'hora_apertura_reserva',
      $isEdit
          ? ($workdayRule->hora_apertura_reserva ? substr($workdayRule->hora_apertura_reserva,0,5) : '')
          : ''
  );

  $cierreReservaVal = old(
      'hora_cierre_reserva',
      $isEdit
          ? ($workdayRule->hora_cierre_reserva ? substr($workdayRule->hora_cierre_reserva,0,5) : '')
          : ''
  );

  // Valores de Horario de Atención
  $horaInicioVal = old(
      'hora_inicio',
      $isEdit
          ? ($workdayRule->hora_inicio ? substr($workdayRule->hora_inicio,0,5) : '')
          : ''
  );

  $corteVal = old(
      'corte_hora',
      $isEdit
          ? ($workdayRule->corte_hora ? substr($workdayRule->corte_hora,0,5) : '')
          : ''
  );

  $capacidadVal = old(
      'capacidad',
      $isEdit
          ? $workdayRule->capacidad
          : ''
  );

  $motivoVal = old(
      'motivo',
      $isEdit
          ? $workdayRule->motivo
          : ($defaults['motivo'] ?? '')
  );
@endphp

<div class="form-card">

    <div class="form-group">
        <label>Fecha <span class="req">*</span></label>

        <input
            type="date"
            name="fecha"
            class="control"
            value="{{ $fechaVal }}"
            {{ $isEdit ? 'readonly' : '' }}
            required
        >

        @if($isEdit)
            <small class="info-text">
                La fecha no puede modificarse.
            </small>
        @endif

        @error('fecha')
            <small class="req-note">{{ $message }}</small>
        @enderror
    </div>

    <div class="form-group">
        <label>Abierto</label>

        <input
            type="checkbox"
            name="abierto"
            value="1"
            {{ $abiertoVal ? 'checked' : '' }}
        >

        @error('abierto')
            <small class="req-note">{{ $message }}</small>
        @enderror
    </div>

    <hr style="margin: 25px 0; border: 0; border-top: 1px solid #ddd;">
    <h4 style="margin-bottom: 15px; color: #444; font-size: 1.1em;">Ventana para sacar fichas</h4>

    <div class="form-group">
        <label>Hora de apertura reserva (HH:MM)</label>

        <input
            type="time"
            name="hora_apertura_reserva"
            id="hora_apertura_reserva"
            class="control"
            value="{{ $aperturaReservaVal }}"
        >

        @error('hora_apertura_reserva')
            <small class="req-note">{{ $message }}</small>
        @enderror

        <small class="info-text">
            Si lo dejas vacío, usa la configuración global:
            {{ substr($defaults['hora_apertura_reserva'] ?? '06:00',0,5) }}
        </small>
    </div>

    <div class="form-group">
        <label>Hora de cierre reserva (HH:MM)</label>

        <input
            type="time"
            name="hora_cierre_reserva"
            id="hora_cierre_reserva"
            class="control"
            value="{{ $cierreReservaVal }}"
        >

        @error('hora_cierre_reserva')
            <small class="req-note">{{ $message }}</small>
        @enderror

        <small class="info-text">
            Si lo dejas vacío, usa la configuración global:
            {{ substr($defaults['hora_cierre_reserva'] ?? '19:30',0,5) }}
        </small>
    </div>

    <!-- Contenedor para el error de validación JS (Reserva) -->
    <div id="error-horas-reserva" style="display: none; color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 4px; font-size: 0.9em; margin-bottom: 15px; border-left: 4px solid #dc2626;">
        <strong>Error:</strong> La hora de cierre de reserva debe ser posterior a la de apertura.
    </div>

    <hr style="margin: 25px 0; border: 0; border-top: 1px solid #ddd;">
    <h4 style="margin-bottom: 15px; color: #444; font-size: 1.1em;">Horario de atención en ventanilla</h4>

    <div class="form-group">
        <label>Hora de inicio (HH:MM)</label>

        <input
            type="time"
            name="hora_inicio"
            id="hora_inicio"
            class="control"
            value="{{ $horaInicioVal }}"
        >

        @error('hora_inicio')
            <small class="req-note">{{ $message }}</small>
        @enderror

        <small class="info-text">
            Si lo dejas vacío, usa la configuración global:
            {{ substr($defaults['hora_inicio'],0,5) }}
        </small>
    </div>

    <div class="form-group">
        <label>Hora de corte (HH:MM)</label>

        <input
            type="time"
            name="corte_hora"
            id="corte_hora"
            class="control"
            value="{{ $corteVal }}"
        >

        @error('corte_hora')
            <small class="req-note">{{ $message }}</small>
        @enderror

        <small class="info-text">
            Si lo dejas vacío, usa la configuración global:
            {{ substr($defaults['corte_hora'],0,5) }}
        </small>
    </div>

    <!-- Contenedor para el error de validación JS (Atención) -->
    <div id="error-horas" style="display: none; color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 4px; font-size: 0.9em; margin-bottom: 15px; border-left: 4px solid #dc2626;">
        <strong>Error:</strong> La hora de corte debe ser posterior a la de inicio.
    </div>

    <hr style="margin: 25px 0; border: 0; border-top: 1px solid #ddd;">

    <div class="form-group">
        <label>Capacidad</label>

        <input
            type="number"
            name="capacidad"
            class="control"
            min="1"
            value="{{ $capacidadVal }}"
        >

        @error('capacidad')
            <small class="req-note">{{ $message }}</small>
        @enderror

        <small class="info-text">
            Si lo dejas vacío, usa la configuración global:
            {{ $defaults['capacidad'] }}
        </small>
    </div>

    <div class="form-group">
        <label>Motivo (opcional)</label>

        <input
            type="text"
            name="motivo"
            class="control"
            value="{{ $motivoVal }}"
        >

        @error('motivo')
            <small class="req-note">{{ $message }}</small>
        @enderror
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Horarios Reserva
        const aperturaReserva = document.getElementById('hora_apertura_reserva');
        const cierreReserva = document.getElementById('hora_cierre_reserva');
        const errorDivReserva = document.getElementById('error-horas-reserva');
        
        // Horarios Atención
        const inicio = document.getElementById('hora_inicio');
        const corte = document.getElementById('corte_hora');
        const errorDiv = document.getElementById('error-horas');
        
        const btnGuardar = document.querySelector('button[type="submit"]');

        function validarHoras() {
            let errorReserva = false;
            let errorAtencion = false;

            // 1. Validar horas de reserva (si ambas tienen valor)
            if (aperturaReserva.value && cierreReserva.value) {
                if (cierreReserva.value <= aperturaReserva.value) {
                    errorDivReserva.style.display = 'block';
                    errorReserva = true;
                } else {
                    errorDivReserva.style.display = 'none';
                }
            } else {
                errorDivReserva.style.display = 'none';
            }

            // 2. Validar horas de atención (si ambas tienen valor)
            if (inicio.value && corte.value) {
                if (corte.value <= inicio.value) {
                    errorDiv.style.display = 'block';
                    errorAtencion = true;
                } else {
                    errorDiv.style.display = 'none';
                }
            } else {
                errorDiv.style.display = 'none';
            }

            // Controlar el estado del botón si hay algún error
            if (errorReserva || errorAtencion) {
                if(btnGuardar) {
                    btnGuardar.disabled = true;
                    btnGuardar.style.opacity = '0.5';
                    btnGuardar.style.cursor = 'not-allowed';
                }
            } else {
                if(btnGuardar) {
                    btnGuardar.disabled = false;
                    btnGuardar.style.opacity = '1';
                    btnGuardar.style.cursor = 'pointer';
                }
            }
        }

        // Ejecutar al cargar la vista
        validarHoras();

        // Escuchar cambios
        aperturaReserva.addEventListener('change', validarHoras);
        cierreReserva.addEventListener('change', validarHoras);
        inicio.addEventListener('change', validarHoras);
        corte.addEventListener('change', validarHoras);
    });
</script>