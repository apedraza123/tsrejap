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

    <div class="form-group">
        <label>Hora de apertura (HH:MM)</label>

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
        <label>Hora de cierre (HH:MM)</label>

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

    <!-- Contenedor para el error de validación JS (Oculto por defecto) -->
    <div id="error-horas" style="display: none; color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 4px; font-size: 0.9em; margin-bottom: 15px; border-left: 4px solid #dc2626;">
        <strong>Error:</strong> La hora de cierre debe ser posterior a la de apertura.
    </div>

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
        const inicio = document.getElementById('hora_inicio');
        const corte = document.getElementById('corte_hora');
        const errorDiv = document.getElementById('error-horas');
        // Busca el botón de submit (funciona tanto para Create como para Edit)
        const btnGuardar = document.querySelector('button[type="submit"]');

        function validarHoras() {
            if (inicio.value && corte.value) {
                if (corte.value <= inicio.value) {
                    errorDiv.style.display = 'block';
                    if(btnGuardar) {
                        btnGuardar.disabled = true;
                        btnGuardar.style.opacity = '0.5';
                        btnGuardar.style.cursor = 'not-allowed';
                    }
                } else {
                    errorDiv.style.display = 'none';
                    if(btnGuardar) {
                        btnGuardar.disabled = false;
                        btnGuardar.style.opacity = '1';
                        btnGuardar.style.cursor = 'pointer';
                    }
                }
            } else {
                errorDiv.style.display = 'none';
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
        inicio.addEventListener('change', validarHoras);
        corte.addEventListener('change', validarHoras);
    });
</script>