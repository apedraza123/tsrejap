@extends('layouts.admin')

@section('title', 'Sucursal y Configuración Global')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <p class="font-bold mb-1">Por favor corrija los siguientes errores:</p>
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.configuracion.update') }}" method="POST" class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        @csrf

        <div class="bg-institucional-header px-6 py-4 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Parámetros Operativos</span>
                <h2 class="text-lg font-bold text-white mt-0.5">Sucursal Activa y Configuración General</h2>
            </div>
            <span class="px-3 py-1 rounded-full bg-white/10 text-arena-200 font-mono text-xs font-bold">
                {{ $sucursal->codigo ?? 'CBBA-CENTRAL' }}
            </span>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <div class="p-6 space-y-6">
            {{-- 1. Datos de la Sucursal / Distrito --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800 border-b border-slate-100 pb-2">
                    1. Identificación del Distrito y Sucursal
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="sucursal_departamento" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Distrito / Departamento <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="sucursal_departamento"
                            name="sucursal_departamento"
                            value="{{ old('sucursal_departamento', $sucursal->departamento ?? 'Cochabamba') }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="sucursal_nombre" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Nombre de la Oficina <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="sucursal_nombre"
                            name="sucursal_nombre"
                            value="{{ old('sucursal_nombre', $sucursal->nombre ?? 'Oficina Central') }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="ratio_preferencial" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Ratio Preferencial (N:1) <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="number"
                            id="ratio_preferencial"
                            name="ratio_preferencial"
                            min="1"
                            max="10"
                            value="{{ old('ratio_preferencial', $sucursal->ratio_preferencial ?? 2) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>
                </div>

                <div>
                    <label for="sucursal_direccion" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Dirección de la Sucursal
                    </label>
                    <input
                        type="text"
                        id="sucursal_direccion"
                        name="sucursal_direccion"
                        value="{{ old('sucursal_direccion', $sucursal->direccion ?? '') }}"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                </div>
            </div>

            {{-- 2. Capacidad Base y Ventanas Horarias --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800 border-b border-slate-100 pb-2">
                    2. Capacidad Diaria Base y Horarios
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="capacidad_global" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Cupo Máximo Diario Base <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="number"
                            id="capacidad_global"
                            name="capacidad_global"
                            min="1"
                            max="2000"
                            value="{{ old('capacidad_global', $config->capacidad_global) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                        <p class="mt-1 text-[11px] text-slate-500">Se sincroniza con los días hábiles activos de la sucursal.</p>
                    </div>

                    <div>
                        <label for="minutos_por_ficha" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Minutos Estimados por Ficha <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="number"
                            id="minutos_por_ficha"
                            name="minutos_por_ficha"
                            min="1"
                            max="60"
                            value="{{ old('minutos_por_ficha', $config->minutos_por_ficha) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl bg-salvia-50/70 border border-salvia-200 p-4 space-y-3">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-salvia-900">Ventana para Sacar Fichas</h4>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="hora_apertura_reserva" class="block text-xs font-semibold text-slate-700 mb-1">Apertura</label>
                                <input
                                    type="time"
                                    id="hora_apertura_reserva"
                                    name="hora_apertura_reserva"
                                    value="{{ old('hora_apertura_reserva', \Carbon\Carbon::parse($sucursal->hora_apertura_reserva ?? $config->hora_apertura_reserva)->format('H:i')) }}"
                                    required
                                    class="w-full rounded-lg border-slate-300 text-sm bg-white focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </div>
                            <div>
                                <label for="hora_cierre_reserva" class="block text-xs font-semibold text-slate-700 mb-1">Cierre</label>
                                <input
                                    type="time"
                                    id="hora_cierre_reserva"
                                    name="hora_cierre_reserva"
                                    value="{{ old('hora_cierre_reserva', \Carbon\Carbon::parse($sucursal->hora_cierre_reserva ?? $config->hora_cierre_reserva)->format('H:i')) }}"
                                    required
                                    class="w-full rounded-lg border-slate-300 text-sm bg-white focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-arena-50 border border-arena-200 p-4 space-y-3">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-arena-700">Horario de Atención en Ventanilla</h4>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="hora_inicio_global" class="block text-xs font-semibold text-slate-700 mb-1">Inicio</label>
                                <input
                                    type="time"
                                    id="hora_inicio_global"
                                    name="hora_inicio_global"
                                    value="{{ old('hora_inicio_global', \Carbon\Carbon::parse($config->hora_inicio_global)->format('H:i')) }}"
                                    required
                                    class="w-full rounded-lg border-slate-300 text-sm bg-white focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </div>
                            <div>
                                <label for="hora_corte_global" class="block text-xs font-semibold text-slate-700 mb-1">Fin / Corte</label>
                                <input
                                    type="time"
                                    id="hora_corte_global"
                                    name="hora_corte_global"
                                    value="{{ old('hora_corte_global', \Carbon\Carbon::parse($config->hora_corte_global)->format('H:i')) }}"
                                    required
                                    class="w-full rounded-lg border-slate-300 text-sm bg-white focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Motor de Disponibilidad --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800 border-b border-slate-100 pb-2">
                    3. Horizonte de Disponibilidad en Calendario
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="modo_reserva" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Modo de Reserva
                        </label>
                        <select
                            id="modo_reserva"
                            name="modo_reserva"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                            <option value="0" {{ (string) old('modo_reserva', $config->modo_reserva) === '0' ? 'selected' : '' }}>
                                Modo Calendario (Ciudadano elige fecha)
                            </option>
                            <option value="1" {{ (string) old('modo_reserva', $config->modo_reserva) === '1' ? 'selected' : '' }}>
                                Modo Siguiente Día Hábil Automático
                            </option>
                        </select>
                    </div>

                    <div id="div_dias_visibles" class="{{ (string) old('modo_reserva', $config->modo_reserva) === '1' ? 'hidden' : '' }}">
                        <label for="dias_habiles_visibles" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Días Hábiles Visibles a Futuro
                        </label>
                        <select
                            id="dias_habiles_visibles"
                            name="dias_habiles_visibles"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" {{ (int) old('dias_habiles_visibles', $sucursal->dias_habiles_visibles ?? $config->dias_habiles_visibles) === $i ? 'selected' : '' }}>
                                    {{ $i }} {{ $i === 1 ? 'día hábil' : 'días hábiles' }}
                                </option>
                            @endfor
                        </select>
                    </div>
                </div>
            </div>

            {{-- 4. Seguridad de Pre-reservas --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800 border-b border-slate-100 pb-2">
                    4. Límites de Pre-reserva Ciudadana
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="ttl_prereserva" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Vigencia Pre-reserva (min)
                        </label>
                        <input
                            type="number"
                            id="ttl_prereserva"
                            name="ttl_prereserva"
                            min="1"
                            max="60"
                            value="{{ old('ttl_prereserva', $config->ttl_prereserva) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="max_prereservas_vencidas" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Máx. Pre-reservas Vencidas
                        </label>
                        <input
                            type="number"
                            id="max_prereservas_vencidas"
                            name="max_prereservas_vencidas"
                            min="1"
                            max="10"
                            value="{{ old('max_prereservas_vencidas', $config->max_prereservas_vencidas) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="horas_bloqueo_temporal" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Bloqueo Temporal (horas)
                        </label>
                        <input
                            type="number"
                            id="horas_bloqueo_temporal"
                            name="horas_bloqueo_temporal"
                            min="1"
                            max="168"
                            value="{{ old('horas_bloqueo_temporal', $config->horas_bloqueo_temporal) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Guardar Configuración
            </button>
        </div>
    </form>
</div>
@endsection
