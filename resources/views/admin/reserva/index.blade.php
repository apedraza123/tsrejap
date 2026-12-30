@extends('layouts.admin')

@section('title', 'Reserva Interna en Ventanilla')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    {{-- Alertas de sesión y validación --}}
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <p class="font-bold mb-1">Revise los siguientes campos:</p>
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Comprobante emitido con enlace firmado admin.reserva.pdf --}}
    @if(! empty($reservaConfirmada))
        <section class="bg-white border-2 border-salvia-500 rounded-2xl shadow-md overflow-hidden">
            <div class="bg-institucional-header px-6 py-4 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Ficha Emitida Exitosamente</span>
                    <h2 class="text-lg font-bold text-white">
                        Ficha Nº {{ $reservaConfirmada['numeroFicha'] }} — {{ $reservaConfirmada['servicio'] }}
                    </h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-salvia-600 text-white text-xs font-bold">
                    Distrito: {{ $reservaConfirmada['departamento'] ?? 'Cochabamba' }}
                </span>
            </div>
            <div class="tricolor-bar" aria-hidden="true"></div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-500 block">Ciudadano</span>
                    <strong class="text-slate-900">{{ $reservaConfirmada['nombre'] }}</strong>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-500 block">Documento</span>
                    <strong class="text-slate-900 font-mono">{{ $reservaConfirmada['documento'] }}</strong>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-500 block">Fecha y Hora Estimada</span>
                    <strong class="text-slate-900">
                        {{ $reservaConfirmada['fecha'] }}
                        @if(! empty($reservaConfirmada['hora_atencion']))
                            · {{ $reservaConfirmada['hora_atencion'] }}
                        @endif
                    </strong>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs text-slate-600">
                    Código verificación: <strong class="font-mono text-slate-900">{{ $reservaConfirmada['verify_code'] }}</strong>
                </span>
                <div class="flex flex-wrap items-center gap-2.5">
                    @if(! empty($reservaConfirmada['pdf_url']))
                        <a
                            href="{{ $reservaConfirmada['pdf_url'] }}"
                            class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
                        >
                            Descargar Comprobante PDF
                        </a>
                    @endif
                    <a
                        href="{{ route('admin.fichas.index') }}"
                        class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition"
                    >
                        Ir al Listado de Fichas
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- Formulario de emisión interna --}}
    <form
        id="form-admin-reserva"
        method="POST"
        action="{{ route('admin.reserva.store') }}"
        data-api-fechas="{{ url('/api/estado-fechas') }}"
        data-api-requisitos="{{ url('/api/servicios') }}"
        class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden"
    >
        @csrf

        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Registro Asistido por Administración</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Emitir Ficha Interna</h2>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <div class="p-6 space-y-6">
            {{-- 1. Sucursal, Servicio y Categoría --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="adm_sucursal_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Sucursal / Distrito <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="adm_sucursal_id"
                        name="sucursal_id"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                        @foreach($sucursales as $suc)
                            <option
                                value="{{ $suc->id }}"
                                data-departamento="{{ $suc->departamento }}"
                                {{ (int) old('sucursal_id', $sucursal->id) === (int) $suc->id ? 'selected' : '' }}
                            >
                                {{ $suc->departamento }} — {{ $suc->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="adm_servicio_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Servicio / Procedimiento <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="adm_servicio_id"
                        name="servicio_id"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                        <option value="">Seleccione un trámite...</option>
                        @foreach($servicios as $srv)
                            <option
                                value="{{ $srv->id }}"
                                data-requiere-codigo="{{ $srv->requiere_codigo_externo ? '1' : '0' }}"
                                data-vigencia-horas="{{ $srv->vigencia_codigo_horas ?? '' }}"
                                data-codigo-min="{{ $srv->codigo_min_len ?? 4 }}"
                                data-codigo-max="{{ $srv->codigo_max_len ?? 30 }}"
                                {{ (int) old('servicio_id') === (int) $srv->id ? 'selected' : '' }}
                            >
                                {{ $srv->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="adm_tipo_persona_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Prioridad de Atención <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="adm_tipo_persona_id"
                        name="tipo_persona_id"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                        @foreach($tiposPersonas as $tp)
                            <option
                                value="{{ $tp->id }}"
                                {{ (int) old('tipo_persona_id', optional($tiposPersonas->firstWhere('sigla', 'G'))->id) === (int) $tp->id ? 'selected' : '' }}
                            >
                                {{ $tp->nombre }} ({{ $tp->sigla }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- 2. Fecha, cupos reales y requisitos dinámicos --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2 border-t border-slate-100">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label for="adm_fecha" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Fecha de Atención <span class="text-red-600">*</span>
                        </label>
                        <span id="adm-cupos-badge" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">
                            Seleccione un servicio
                        </span>
                    </div>

                    <input
                        id="adm_fecha"
                        name="fecha"
                        type="date"
                        value="{{ old('fecha', now()->toDateString()) }}"
                        min="{{ now()->toDateString() }}"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                    <p id="adm-fecha-ayuda" class="text-xs text-slate-500">
                        El sistema valida cupos disponibles, feriados y bloqueos vigentes de la sucursal seleccionada.
                    </p>

                    {{-- Bloque condicional para trámites que requieren código externo (ej. Apostilla) --}}
                    <div id="adm-bloque-codigo-externo" class="hidden rounded-xl bg-arena-50 border border-arena-200 p-4 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wide text-arena-700">
                            Datos de Código Externo Requerido
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="adm_codigo_apostilla" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Código de Verificación <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="adm_codigo_apostilla"
                                    name="codigo_apostilla"
                                    type="text"
                                    value="{{ old('codigo_apostilla') }}"
                                    placeholder="Ej: AP-123456"
                                    maxlength="50"
                                    class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </div>
                            <div>
                                <label for="adm_fecha_emision_apostilla" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Fecha de Emisión <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="adm_fecha_emision_apostilla"
                                    name="fecha_emision_apostilla"
                                    type="date"
                                    value="{{ old('fecha_emision_apostilla') }}"
                                    max="{{ now()->toDateString() }}"
                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </div>
                        </div>
                        <p id="adm-vigencia-nota" class="text-xs text-arena-700"></p>
                    </div>
                </div>

                {{-- Lista informativa de requisitos del trámite --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700 mb-2">
                        Requisitos del Procedimiento
                    </h3>
                    <ul id="adm-requisitos-lista" class="space-y-1.5 text-xs text-slate-600 list-disc pl-4">
                        <li>Seleccione un servicio para consultar sus requisitos.</li>
                    </ul>
                </div>
            </div>

            {{-- 3. Datos de Identidad del Ciudadano (con Complemento exclusivo para CI) --}}
            <div class="pt-4 border-t border-slate-100 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-salvia-800">
                    Datos del Ciudadano
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="adm_tipo_documento_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Tipo Documento <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="adm_tipo_documento_id"
                            name="tipo_documento_id"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                            @foreach($tiposDocumentos as $td)
                                <option
                                    value="{{ $td->id }}"
                                    data-sigla="{{ strtoupper($td->sigla) }}"
                                    {{ (int) old('tipo_documento_id', $tiposDocumentos->first()?->id) === (int) $td->id ? 'selected' : '' }}
                                >
                                    {{ $td->sigla }} — {{ $td->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="adm_ci" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Nº de Documento <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="adm_ci"
                            name="ci"
                            type="text"
                            value="{{ old('ci') }}"
                            placeholder="Ej: 8383001"
                            maxlength="20"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div id="adm-ci-ext-wrapper">
                        <label for="adm_ci_ext" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Complemento (Opcional)
                        </label>
                        <input
                            id="adm_ci_ext"
                            name="ci_ext"
                            type="text"
                            value="{{ old('ci_ext') }}"
                            placeholder="Ej: 1B"
                            maxlength="10"
                            class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="adm_nombre" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Nombres <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="adm_nombre"
                            name="nombre"
                            type="text"
                            value="{{ old('nombre') }}"
                            maxlength="100"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="adm_apellido_paterno" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Apellido Paterno <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="adm_apellido_paterno"
                            name="apellido_paterno"
                            type="text"
                            value="{{ old('apellido_paterno') }}"
                            maxlength="100"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="adm_apellido_materno" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Apellido Materno
                        </label>
                        <input
                            id="adm_apellido_materno"
                            name="apellido_materno"
                            type="text"
                            value="{{ old('apellido_materno') }}"
                            maxlength="100"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>

                    <div>
                        <label for="adm_email" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                            Correo Electrónico (Opcional)
                        </label>
                        <input
                            id="adm_email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            maxlength="150"
                            placeholder="ciudadano@correo.com"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                        >
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
            <a
                href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-sm font-semibold transition"
            >
                Cancelar
            </a>
            <button
                type="submit"
                class="inline-flex items-center justify-center px-6 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-bold shadow-sm transition"
            >
                Registrar y Emitir Ficha
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/adminReserva.js'])
@endpush
