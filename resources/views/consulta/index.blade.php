@extends('layouts.app')

@section('title', 'Consultar Ficha')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    @if(session('error'))
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Tarjeta de Búsqueda --}}
    <div id="form-section" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="bg-arena-50/70 border-b border-slate-200 px-5 sm:px-7 py-5">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Consulta de Ficha de Atención</h1>
            <p class="mt-0.5 text-xs sm:text-sm text-slate-600">
                Verifique el estado de su reserva y descargue su comprobante PDF ingresando su documento de identidad.
            </p>
        </div>

        <form id="consultaForm" method="POST" action="{{ route('consulta.buscar.json') }}" novalidate class="p-5 sm:p-7 space-y-5">
            @csrf

            <div class="space-y-1.5">
                <span class="block text-sm font-semibold text-slate-800">
                    Documento de Identidad <span class="text-red-600">*</span>
                </span>

                {{-- Apilado en móvil y en fila (Tipo | Número | Complemento) en escritorio --}}
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                    <div class="sm:col-span-4">
                        <label for="tipo_documento_selector" class="block text-xs font-medium text-slate-600 mb-1">Tipo</label>
                        <select
                            id="tipo_documento_selector"
                            name="tipo_documento"
                            class="w-full rounded-xl border-slate-300 text-sm font-semibold focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                            <option value="CI">CI — Cédula de Identidad</option>
                            <option value="PASAPORTE">PASAPORTE</option>
                            <option value="CE">C. EXT. — Extranjería</option>
                        </select>
                    </div>

                    <div id="consulta-numero-col" class="sm:col-span-5">
                        <label for="ci" class="block text-xs font-medium text-slate-600 mb-1">Número de documento</label>
                        <input
                            type="text"
                            id="ci"
                            name="ci"
                            placeholder="Ej. 12345678"
                            value="{{ old('ci', '') }}"
                            required
                            autocomplete="off"
                            class="w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                    </div>

                    <div id="consulta-complemento-col" class="sm:col-span-3">
                        <label for="ci_ext" class="block text-xs font-medium text-slate-600 mb-1">Complemento (Opc.)</label>
                        <input
                            type="text"
                            id="ci_ext"
                            name="ci_ext"
                            placeholder="Ej. 1B"
                            maxlength="5"
                            autocomplete="off"
                            class="w-full rounded-xl border-slate-300 text-sm uppercase focus:border-salvia-600 focus:ring-salvia-600 min-h-[44px]"
                        >
                    </div>
                </div>

                <p id="ayuda-ext" class="text-xs text-slate-500">
                    El complemento es opcional y solo aplica para Cédula de Identidad (Ej: 1B, 2A).
                </p>
                <p id="ci-error" role="alert" class="hidden text-xs font-semibold text-red-600"></p>
            </div>

            <button
                type="submit"
                id="btn-buscar-consulta"
                class="w-full min-h-[48px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-6 py-3 text-sm sm:text-base font-bold text-white shadow-sm hover:bg-salvia-700 disabled:opacity-50 transition"
            >
                Consultar Reserva
            </button>
        </form>
    </div>

    {{-- Tarjeta de Resultado --}}
    <div id="result-section" class="hidden bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="bg-arena-50/70 border-b border-slate-200 px-5 sm:px-7 py-4 flex items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-slate-900">Detalle de su Reserva</h2>
            <span id="res-estado" class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold uppercase"></span>
        </div>

        <div class="p-5 sm:p-7 space-y-5">
            <div class="rounded-xl border border-salvia-200 bg-salvia-50/70 p-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-salvia-800 block">Número de Ficha</span>
                    <span id="res-ficha" class="text-3xl font-extrabold text-salvia-900"></span>
                </div>
                <div class="sm:text-right">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Fecha y Hora Estimada</span>
                    <span id="res-fecha" class="text-sm font-bold text-slate-900 block"></span>
                    <span id="res-hora" class="text-xs font-medium text-salvia-800 block"></span>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Nombre Completo</dt>
                    <dd id="res-nombre" class="font-semibold text-slate-900"></dd>
                </div>
                <div>
                    <dt id="res-label-doc" class="text-xs font-medium text-slate-500">Documento</dt>
                    <dd id="res-ci" class="font-semibold text-slate-900"></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Servicio</dt>
                    <dd id="res-servicio" class="font-semibold text-salvia-800"></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Sucursal / Distrito</dt>
                    <dd id="res-sucursal" class="font-semibold text-slate-900"></dd>
                </div>
            </dl>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <a
                    id="btnDescargarPdf"
                    href="#"
                    target="_blank"
                    rel="noopener"
                    class="hidden w-full sm:flex-1 min-h-[46px] items-center justify-center rounded-xl bg-salvia-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-salvia-700 transition text-center"
                >
                    Descargar Comprobante PDF
                </a>

                <button
                    id="nuevaBusquedaBtn"
                    type="button"
                    class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Nueva Consulta
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    @vite('resources/js/consulta.js')
@endsection
