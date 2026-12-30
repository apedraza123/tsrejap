@php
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

    $aperturaReservaVal = old(
        'hora_apertura_reserva',
        $isEdit
            ? ($workdayRule->hora_apertura_reserva ? substr($workdayRule->hora_apertura_reserva, 0, 5) : '')
            : ''
    );

    $cierreReservaVal = old(
        'hora_cierre_reserva',
        $isEdit
            ? ($workdayRule->hora_cierre_reserva ? substr($workdayRule->hora_cierre_reserva, 0, 5) : '')
            : ''
    );

    $horaInicioVal = old(
        'hora_inicio',
        $isEdit
            ? ($workdayRule->hora_inicio ? substr($workdayRule->hora_inicio, 0, 5) : '')
            : ''
    );

    $corteVal = old(
        'corte_hora',
        $isEdit
            ? ($workdayRule->corte_hora ? substr($workdayRule->corte_hora, 0, 5) : '')
            : ''
    );

    $capacidadVal = old('capacidad', $isEdit ? $workdayRule->capacidad : '');
    $motivoVal    = old('motivo', $isEdit ? $workdayRule->motivo : ($defaults['motivo'] ?? ''));
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="fecha" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                Fecha <span class="text-red-600">*</span>
            </label>
            <input
                id="fecha"
                type="date"
                name="fecha"
                value="{{ $fechaVal }}"
                {{ $isEdit ? 'readonly' : '' }}
                required
                class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 read-only:bg-slate-100"
            >
            @error('fecha')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-end pb-2">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input
                    type="checkbox"
                    name="abierto"
                    value="1"
                    {{ $abiertoVal ? 'checked' : '' }}
                    class="rounded border-slate-300 text-salvia-600 focus:ring-salvia-500"
                >
                <span class="text-sm font-semibold text-slate-800">Día abierto para atención</span>
            </label>
        </div>
    </div>

    <div class="pt-4 border-t border-slate-100 space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800">Ventana para Sacar Fichas</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="hora_apertura_reserva" class="block text-xs font-semibold text-slate-700 mb-1">Hora Apertura Reserva</label>
                <input type="time" name="hora_apertura_reserva" id="hora_apertura_reserva" value="{{ $aperturaReservaVal }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                <p class="mt-1 text-[11px] text-slate-500">Vacío = Global ({{ substr($defaults['hora_apertura_reserva'] ?? '07:00', 0, 5) }})</p>
            </div>
            <div>
                <label for="hora_cierre_reserva" class="block text-xs font-semibold text-slate-700 mb-1">Hora Cierre Reserva</label>
                <input type="time" name="hora_cierre_reserva" id="hora_cierre_reserva" value="{{ $cierreReservaVal }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                <p class="mt-1 text-[11px] text-slate-500">Vacío = Global ({{ substr($defaults['hora_cierre_reserva'] ?? '18:30', 0, 5) }})</p>
            </div>
        </div>
        <div id="error-horas-reserva" class="hidden rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700 font-medium">
            La hora de cierre de reserva debe ser posterior a la hora de apertura.
        </div>
    </div>

    <div class="pt-4 border-t border-slate-100 space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800">Horario de Atención en Ventanilla</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="hora_inicio" class="block text-xs font-semibold text-slate-700 mb-1">Hora de Inicio</label>
                <input type="time" name="hora_inicio" id="hora_inicio" value="{{ $horaInicioVal }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                <p class="mt-1 text-[11px] text-slate-500">Vacío = Global ({{ substr($defaults['hora_inicio'], 0, 5) }})</p>
            </div>
            <div>
                <label for="corte_hora" class="block text-xs font-semibold text-slate-700 mb-1">Hora de Corte</label>
                <input type="time" name="corte_hora" id="corte_hora" value="{{ $corteVal }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                <p class="mt-1 text-[11px] text-slate-500">Vacío = Global ({{ substr($defaults['corte_hora'], 0, 5) }})</p>
            </div>
        </div>
        <div id="error-horas" class="hidden rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700 font-medium">
            La hora de corte debe ser posterior a la hora de inicio.
        </div>
    </div>

    <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="capacidad" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Capacidad del Día</label>
            <input id="capacidad" type="number" name="capacidad" min="1" value="{{ $capacidadVal }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
            <p class="mt-1 text-[11px] text-slate-500">Vacío = Global ({{ $defaults['capacidad'] }})</p>
        </div>

        <div>
            <label for="motivo" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Motivo (Opcional)</label>
            <input id="motivo" type="text" name="motivo" value="{{ $motivoVal }}" placeholder="Ej: Jornada extraordinaria" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
        </div>
    </div>
</div>
