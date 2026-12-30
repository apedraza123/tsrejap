@extends('layouts.app')

@section('title', 'Reservar Ficha')

@section('content')
<div
    id="reserva-wizard-root"
    class="space-y-5"
    data-old-servicio="{{ old('servicio_id', '') }}"
    data-old-fecha="{{ old('fecha', '') }}"
    data-has-errors="{{ ($errors->any() || session('error')) ? '1' : '0' }}"
>
    {{-- Alertas del servidor --}}
    @if(session('error'))
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm flex items-start gap-3">
            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700 font-bold text-xs">!</span>
            <div>
                <p class="font-semibold">No se pudo completar la solicitud</p>
                <p class="mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm">
            <p class="font-semibold mb-1">Por favor, revise los siguientes campos:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tarjeta principal del Wizard --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden">
        {{-- Cabecera del Wizard + Stepper de 4 pasos --}}
        <div class="bg-arena-50/70 border-b border-slate-200 px-4 sm:px-7 py-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Solicitud de Ficha de Atención</h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Complete los 4 pasos para recibir su código de verificación por correo electrónico.</p>
                </div>
                <span id="horario-ventana-badge" class="self-start sm:self-auto inline-flex items-center rounded-lg bg-salvia-50 border border-salvia-200 px-3 py-1 text-xs font-semibold text-salvia-800">
                    Reservas: {{ substr((string) $sucursal->hora_apertura_reserva, 0, 5) }} a {{ substr((string) $sucursal->hora_cierre_reserva, 0, 5) }}
                </span>
            </div>

            <ol aria-label="Progreso de la reserva" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <li data-step-indicator="1" class="wizard-step-pill is-active flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2">
                    <span class="wizard-step-num inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-600">1</span>
                    <span class="wizard-step-label text-xs text-slate-600 truncate">Servicio</span>
                </li>
                <li data-step-indicator="2" class="wizard-step-pill flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2">
                    <span class="wizard-step-num inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-600">2</span>
                    <span class="wizard-step-label text-xs text-slate-600 truncate">Fecha y Cupo</span>
                </li>
                <li data-step-indicator="3" class="wizard-step-pill flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2">
                    <span class="wizard-step-num inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-600">3</span>
                    <span class="wizard-step-label text-xs text-slate-600 truncate">Datos y Requisitos</span>
                </li>
                <li data-step-indicator="4" class="wizard-step-pill flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2">
                    <span class="wizard-step-num inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-600">4</span>
                    <span class="wizard-step-label text-xs text-slate-600 truncate">Confirmación</span>
                </li>
            </ol>
        </div>

        <form id="form-pre-reserva" action="{{ route('reserva.store') }}" method="POST" novalidate class="p-4 sm:p-7">
            @csrf

            <input type="hidden" id="servicio_id" name="servicio_id" value="{{ old('servicio_id', '') }}">

            {{-- ============================================================
                 PASO 1: SUCURSAL (SI > 1) + SELECCIÓN ESCALABLE DE SERVICIO
                 ============================================================ --}}
            <section data-step-panel="1" class="space-y-5">
                @if($sucursales->count() > 1)
                    <div class="rounded-xl border border-arena-200 bg-arena-50/50 p-4">
                        <label for="sucursal_id" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Oficina / Sucursal de Atención <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="sucursal_id"
                            name="sucursal_id"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                            @foreach($sucursales as $suc)
                                <option
                                    value="{{ $suc->id }}"
                                    data-nombre="{{ $suc->nombre }}"
                                    data-departamento="{{ $suc->departamento }}"
                                    data-apertura="{{ substr((string) $suc->hora_apertura_reserva, 0, 5) }}"
                                    data-cierre="{{ substr((string) $suc->hora_cierre_reserva, 0, 5) }}"
                                    {{ (int) old('sucursal_id', $sucursal->id) === (int) $suc->id ? 'selected' : '' }}
                                >
                                    {{ $suc->nombre }} — Distrito {{ $suc->departamento }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input
                        type="hidden"
                        id="sucursal_id"
                        name="sucursal_id"
                        value="{{ $sucursal->id }}"
                        data-nombre="{{ $sucursal->nombre }}"
                        data-departamento="{{ $sucursal->departamento }}"
                    >
                @endif

                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2.5">
                        <label for="buscador-servicios" class="text-sm font-semibold text-slate-800">
                            Seleccione el trámite o servicio <span class="text-red-600">*</span>
                        </label>
                        <span id="contador-servicios" class="text-xs font-medium text-slate-500">
                            {{ $servicios->count() }} {{ $servicios->count() === 1 ? 'servicio disponible' : 'servicios disponibles' }}
                        </span>
                    </div>

                    {{-- Buscador rápido en tiempo real --}}
                    <div class="relative mb-3">
                        <input
                            type="search"
                            id="buscador-servicios"
                            placeholder="Buscar trámite por nombre o código..."
                            autocomplete="off"
                            class="w-full rounded-xl border-slate-300 pl-3.5 pr-4 py-2.5 text-sm focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                    </div>

                    {{-- Grid compacto con altura máxima y scroll interno suave --}}
                    <div
                        id="grid-servicios"
                        role="radiogroup"
                        aria-label="Servicios disponibles"
                        class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-72 overflow-y-auto pr-1 servicios-scroll"
                    >
                        @foreach($servicios as $srv)
                            <button
                                type="button"
                                class="servicio-card group w-full text-left rounded-xl border border-slate-200 bg-white p-3.5 hover:border-salvia-500 focus:outline-none focus:ring-2 focus:ring-salvia-500 flex items-start justify-between gap-3"
                                data-servicio-card="1"
                                data-id="{{ $srv->id }}"
                                data-nombre="{{ $srv->nombre }}"
                                data-codigo="{{ $srv->codigo }}"
                                data-search="{{ mb_strtolower($srv->nombre . ' ' . $srv->codigo . ' ' . ($srv->descripcion ?? ''), 'UTF-8') }}"
                                data-requiere-codigo="{{ $srv->requiere_codigo_externo ? '1' : '0' }}"
                                data-vigencia-horas="{{ $srv->vigencia_codigo_horas ?? '' }}"
                                data-hora-limite="{{ $srv->hora_limite_codigo ?? '' }}"
                                data-codigo-min="{{ $srv->codigo_min_len ?? 5 }}"
                                data-codigo-max="{{ $srv->codigo_max_len ?? 50 }}"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-bold text-slate-900 group-hover:text-salvia-800">{{ $srv->nombre }}</span>
                                        <span class="inline-flex items-center rounded-md bg-arena-100 px-2 py-0.5 text-[11px] font-semibold text-arena-700">
                                            {{ $srv->codigo }}
                                        </span>
                                    </div>
                                    @if(!empty($srv->descripcion))
                                        <p class="mt-1 text-xs text-slate-500 line-clamp-2">{{ $srv->descripcion }}</p>
                                    @endif
                                </div>
                                <span class="servicio-check mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-300 text-transparent text-xs font-bold">
                                    ✓
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <p id="sin-resultados-servicios" class="hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 py-6 text-center text-sm text-slate-500 mt-2">
                        No se encontraron servicios que coincidan con su búsqueda.
                    </p>
                </div>

                {{-- Bloque dinámico para trámites con código externo parametrizado (ej. Apostilla) --}}
                <div id="seccion-codigo-externo" class="hidden rounded-xl border border-arena-300 bg-arena-50/70 p-4 space-y-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Verificación de Código Previo del Trámite</h2>
                        <p id="ayuda-vigencia-codigo" class="text-xs text-slate-600 mt-0.5"></p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="codigo_apostilla" class="block text-xs font-semibold text-slate-700 mb-1">
                                Código de Verificación <span class="text-red-600">*</span>
                            </label>
                            <input
                                type="text"
                                id="codigo_apostilla"
                                name="codigo_apostilla"
                                value="{{ old('codigo_apostilla', '') }}"
                                placeholder="Ingrese el código del trámite"
                                autocomplete="off"
                                class="w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                            >
                        </div>

                        <div>
                            <label for="fecha_emision_apostilla" class="block text-xs font-semibold text-slate-700 mb-1">
                                Fecha de Emisión del Código <span class="text-red-600">*</span>
                            </label>
                            <input
                                type="date"
                                id="fecha_emision_apostilla"
                                name="fecha_emision_apostilla"
                                value="{{ old('fecha_emision_apostilla', '') }}"
                                max="{{ now()->toDateString() }}"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                            >
                        </div>
                    </div>
                </div>

                <p id="step1-error" class="hidden text-xs font-semibold text-red-600"></p>

                <div class="pt-2 flex flex-col sm:flex-row sm:justify-end gap-3 border-t border-slate-100">
                    <button
                        type="button"
                        id="btn-step1-next"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-salvia-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        Siguiente: Elegir Fecha
                    </button>
                </div>
            </section>

            {{-- ============================================================
                 PASO 2: CALENDARIO DINÁMICO CON CUPOS REALES
                 ============================================================ --}}
            <section data-step-panel="2" class="hidden space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Seleccione la Fecha de su Cita</h2>
                        <p class="text-xs sm:text-sm text-slate-600">
                            Trámite: <strong id="step2-servicio-nombre" class="text-salvia-800">—</strong>
                        </p>
                    </div>
                    <span id="step2-cargando" class="hidden text-xs font-semibold text-salvia-700">
                        Actualizando disponibilidad...
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                    <div class="md:col-span-7 calendario-wrapper">
                        <input
                            type="text"
                            id="fecha"
                            name="fecha"
                            value="{{ old('fecha', '') }}"
                            readonly
                            class="sr-only"
                            aria-label="Fecha de reserva"
                        >
                        <div id="calendario-inline-anchor"></div>
                    </div>

                    <div class="md:col-span-5 space-y-4">
                        {{-- Tarjeta en vivo de cupos disponibles para la fecha elegida --}}
                        <div id="panel-cupo-fecha" class="rounded-xl border border-salvia-200 bg-salvia-50/70 p-4 space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-salvia-800">Disponibilidad del Día</p>
                            <p id="cupo-fecha-titulo" class="text-sm font-bold text-slate-900">Seleccione un día habilitado en el calendario</p>
                            <p id="cupo-fecha-detalle" class="text-xs text-slate-700">Los cupos disponibles y el horario de atención se mostrarán aquí en tiempo real.</p>
                        </div>

                        {{-- Leyenda accesible --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs text-slate-700">
                            <p class="font-semibold text-slate-800 mb-1">Referencias del calendario</p>
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-3.5 w-3.5 rounded bg-salvia-600"></span>
                                <span>Fecha seleccionada</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-3.5 w-3.5 rounded bg-amber-100 border border-amber-300"></span>
                                <span>Feriado institucional / nacional</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-3.5 w-3.5 rounded bg-red-100 border border-red-300"></span>
                                <span>Cupos agotados</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-3.5 w-3.5 rounded bg-slate-200 border border-slate-300"></span>
                                <span>Día no laborable o cerrado</span>
                            </div>
                        </div>
                    </div>
                </div>

                <p id="step2-error" class="hidden text-xs font-semibold text-red-600"></p>

                <div class="pt-3 flex flex-col-reverse sm:flex-row sm:justify-between gap-3 border-t border-slate-100">
                    <button
                        type="button"
                        data-go-step="1"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Anterior
                    </button>
                    <button
                        type="button"
                        id="btn-step2-next"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-salvia-700 transition"
                    >
                        Siguiente: Datos y Requisitos
                    </button>
                </div>
            </section>

            {{-- ============================================================
                 PASO 3: REQUISITOS DINÁMICOS + DOCUMENTO (CON COMPLEMENTO) + DATOS
                 ============================================================ --}}
            <section data-step-panel="3" class="hidden space-y-5">
                {{-- Requisitos dinámicos / Declaración Jurada --}}
                <div id="requisitos-container" class="hidden rounded-xl border border-arena-300 bg-arena-50/60 p-4 space-y-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Declaración Jurada de Requisitos Obligatorios</h2>
                        <p class="text-xs text-slate-600">Marque cada requisito para confirmar que presentará la documentación el día de su cita.</p>
                    </div>
                    <div id="lista-requisitos" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
                </div>

                {{-- Categoría / Tipo de atención --}}
                <div>
                    <label for="tipo_persona_id" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        Tipo de Atención <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="tipo_persona_id"
                        name="tipo_persona_id"
                        required
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                    >
                        @foreach($tiposPersonas as $tipo)
                            <option
                                value="{{ $tipo->id }}"
                                data-sigla="{{ $tipo->sigla }}"
                                data-nombre="{{ $tipo->nombre }}"
                                {{ (old('tipo_persona_id') == $tipo->id || (!old('tipo_persona_id') && $tipo->sigla === 'G')) ? 'selected' : '' }}
                            >
                                {{ $tipo->nombre }}{{ $tipo->sigla !== 'G' ? ' (Atención Preferencial)' : '' }}
                            </option>
                        @endforeach
                    </select>

                    <div id="alerta-preferencial" class="hidden mt-2.5 rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                        <p class="font-bold">Atención Preferencial Seleccionada</p>
                        <p class="mt-0.5">En ventanilla deberá presentar el documento original que respalde esta condición; de lo contrario, la ficha será anulada.</p>
                    </div>
                </div>

                {{-- Documento: apilado en 1 columna en móvil y en fila (Tipo | Número | Complemento) en escritorio --}}
                <div class="space-y-1.5">
                    <span class="block text-sm font-semibold text-slate-800">
                        Documento de Identidad <span class="text-red-600">*</span>
                    </span>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                        <div class="sm:col-span-4">
                            <label for="tipo_documento" class="block text-xs font-medium text-slate-600 mb-1">Tipo</label>
                            <select
                                id="tipo_documento"
                                name="tipo_documento_id"
                                required
                                class="w-full rounded-xl border-slate-300 text-sm font-semibold focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                            >
                                @foreach($tiposDocumentos as $doc)
                                    @php
                                        $etiquetaDoc = match (strtoupper($doc->sigla)) {
                                            'CI'    => 'CI',
                                            'PAS'   => 'PASAPORTE',
                                            'CE'    => 'C. EXT.',
                                            default => strtoupper($doc->sigla),
                                        };
                                    @endphp
                                    <option
                                        value="{{ $doc->id }}"
                                        data-sigla="{{ strtoupper($doc->sigla) }}"
                                        data-etiqueta="{{ $etiquetaDoc }}"
                                        {{ (old('tipo_documento_id') == $doc->id || (!old('tipo_documento_id') && strtoupper($doc->sigla) === 'CI')) ? 'selected' : '' }}
                                    >
                                        {{ $etiquetaDoc }} — {{ $doc->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="contenedor-numero-doc" class="sm:col-span-5">
                            <label for="ci" class="block text-xs font-medium text-slate-600 mb-1">Número de documento</label>
                            <input
                                type="text"
                                id="ci"
                                name="ci"
                                value="{{ old('ci', '') }}"
                                placeholder="Ej. 12345678"
                                required
                                autocomplete="off"
                                class="w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                            >
                        </div>

                        <div id="contenedor-complemento" class="sm:col-span-3">
                            <label for="ci_ext" class="block text-xs font-medium text-slate-600 mb-1">Complemento (Opc.)</label>
                            <input
                                type="text"
                                id="ci_ext"
                                name="ci_ext"
                                value="{{ old('ci_ext', '') }}"
                                placeholder="Ej. 1B"
                                maxlength="5"
                                autocomplete="off"
                                class="w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                            >
                        </div>
                    </div>

                    <p id="ci-help" class="text-xs text-slate-500">El complemento alfanumérico es opcional y aplica únicamente para Cédula de Identidad (Ej: 1B, 2A).</p>
                    <p id="ci-error" class="hidden text-xs font-semibold text-red-600"></p>
                </div>

                {{-- Nombres y Apellidos --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="nombre" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nombres <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            value="{{ old('nombre', '') }}"
                            required
                            maxlength="100"
                            class="solo-letras w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                    </div>

                    <div>
                        <label for="apellido_paterno" class="block text-xs font-semibold text-slate-700 mb-1">
                            Apellido Paterno <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="apellido_paterno"
                            name="apellido_paterno"
                            value="{{ old('apellido_paterno', '') }}"
                            required
                            maxlength="100"
                            class="solo-letras w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                    </div>

                    <div>
                        <label for="apellido_materno" class="block text-xs font-semibold text-slate-700 mb-1">
                            Apellido Materno
                        </label>
                        <input
                            type="text"
                            id="apellido_materno"
                            name="apellido_materno"
                            value="{{ old('apellido_materno', '') }}"
                            maxlength="100"
                            class="solo-letras w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                    </div>
                </div>

                {{-- Correo electrónico --}}
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">
                        Correo Electrónico (Recepción de código OTP) <span class="text-red-600">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', '') }}"
                        placeholder="ciudadano@ejemplo.com"
                        required
                        maxlength="150"
                        autocomplete="email"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                    >
                    <p class="mt-1 text-xs text-slate-500">Verifique que su correo esté escrito correctamente; allí enviaremos el código de 6 dígitos para confirmar su ficha.</p>
                </div>

                <p id="step3-error" class="hidden text-xs font-semibold text-red-600"></p>

                <div class="pt-3 flex flex-col-reverse sm:flex-row sm:justify-between gap-3 border-t border-slate-100">
                    <button
                        type="button"
                        data-go-step="2"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Anterior
                    </button>
                    <button
                        type="button"
                        id="btn-step3-next"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-salvia-700 transition"
                    >
                        Siguiente: Revisar y Confirmar
                    </button>
                </div>
            </section>

            {{-- ============================================================
                 PASO 4: RESUMEN DE SOLICITUD + CLOUDFLARE TURNSTILE
                 ============================================================ --}}
            <section data-step-panel="4" class="hidden space-y-5">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Verifique sus Datos antes de Solicitar el Código</h2>
                    <p class="text-xs sm:text-sm text-slate-600">Revise el resumen y complete la verificación de seguridad para recibir su código OTP.</p>
                </div>

                <dl class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Sucursal / Distrito</dt>
                        <dd id="resumen-sucursal" class="font-semibold text-slate-900">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Trámite</dt>
                        <dd id="resumen-servicio" class="font-semibold text-salvia-800">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Fecha Seleccionada</dt>
                        <dd id="resumen-fecha" class="font-semibold text-slate-900">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tipo de Atención</dt>
                        <dd id="resumen-atencion" class="font-semibold text-slate-900">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Ciudadano</dt>
                        <dd id="resumen-ciudadano" class="font-semibold text-slate-900">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Documento</dt>
                        <dd id="resumen-documento" class="font-semibold text-slate-900">—</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Correo Electrónico para Código OTP</dt>
                        <dd id="resumen-email" class="font-semibold text-slate-900 break-all">—</dd>
                    </div>
                </dl>

                {{-- Desafío Cloudflare Turnstile --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col items-center justify-center gap-2">
                    <div
                        class="cf-turnstile"
                        data-sitekey="{{ config('services.turnstile.key') }}"
                        data-callback="onReservaTurnstileSuccess"
                        data-expired-callback="onReservaTurnstileExpired"
                        data-error-callback="onReservaTurnstileExpired"
                    ></div>
                    @error('cf-turnstile-response')
                        <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <p id="step4-error" class="hidden text-xs font-semibold text-red-600 text-center"></p>

                <div class="pt-3 flex flex-col-reverse sm:flex-row sm:justify-between gap-3 border-t border-slate-100">
                    <button
                        type="button"
                        data-go-step="3"
                        class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Anterior
                    </button>
                    <button
                        type="submit"
                        id="btn-registrar"
                        disabled
                        class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-7 py-3 text-sm font-bold text-white shadow-sm hover:bg-salvia-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        Solicitar Código de Verificación
                    </button>
                </div>
            </section>
        </form>
    </div>
</div>
@endsection

@section('scripts')
    @vite('resources/js/reserva.js')
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endsection
