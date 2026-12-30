@extends('layouts.admin')

@section('title', 'Consulta Interna de Ficha')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    {{-- Sección de búsqueda (IDs sincronizados con resources/js/consulta.js) --}}
    <section id="form-section" class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Búsqueda por Documento</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Consultar Ficha y Descargar Comprobante Firmado</h2>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <form
            id="consultaForm"
            method="POST"
            action="{{ route('admin.consulta.buscar.json') }}"
            class="p-6 space-y-5"
            novalidate
        >
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-4">
                    <label for="tipo_documento_selector" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Tipo de Documento
                    </label>
                    <select
                        id="tipo_documento_selector"
                        name="tipo_documento"
                        class="w-full min-h-[44px] rounded-xl border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                        @foreach($tiposDocumentos as $td)
                            <option value="{{ strtoupper($td->sigla) }}">
                                {{ $td->sigla }} — {{ $td->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="consulta-numero-col" class="sm:col-span-5">
                    <label for="ci" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Número de Documento <span class="text-red-600">*</span>
                    </label>
                    <input
                        type="text"
                        id="ci"
                        name="ci"
                        maxlength="20"
                        required
                        placeholder="Ej. 12345678"
                        autocomplete="off"
                        class="w-full min-h-[44px] rounded-xl border-slate-300 uppercase font-mono text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                </div>

                <div id="consulta-complemento-col" class="sm:col-span-3">
                    <label for="ci_ext" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Complemento
                    </label>
                    <input
                        type="text"
                        id="ci_ext"
                        name="ci_ext"
                        maxlength="5"
                        placeholder="Ej. 1B"
                        autocomplete="off"
                        class="w-full min-h-[44px] rounded-xl border-slate-300 uppercase font-mono text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                </div>
            </div>

            <p id="ayuda-ext" class="text-xs text-slate-500">
                Complete el campo Complemento únicamente si la Cédula de Identidad incluye código alfanumérico (ej. 1B, 2A).
            </p>

            <p id="ci-error" role="alert" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"></p>

            <div class="flex justify-end">
                <button
                    type="submit"
                    id="btn-buscar-consulta"
                    class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-6 py-2.5 rounded-xl bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-bold shadow-sm transition"
                >
                    Consultar Reserva
                </button>
            </div>
        </form>
    </section>

    {{-- Sección de resultados --}}
    <section
        id="result-section"
        class="hidden bg-white rounded-2xl shadow-sm border border-salvia-200 overflow-hidden"
        aria-live="polite"
    >
        <div class="px-6 py-4 bg-salvia-50 border-b border-salvia-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-xs uppercase tracking-wider font-semibold text-salvia-700">Ficha Registrada</span>
                <h3 id="res-ficha" class="text-2xl font-extrabold text-salvia-900"></h3>
            </div>
            <span id="res-estado" class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide"></span>
        </div>

        <div class="p-6 space-y-5">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Ciudadano</dt>
                    <dd id="res-nombre" class="mt-1 font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5">
                    <dt id="res-label-doc" class="text-xs uppercase font-semibold text-slate-500">Documento</dt>
                    <dd id="res-ci" class="mt-1 font-semibold text-slate-900 font-mono"></dd>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Trámite / Servicio</dt>
                    <dd id="res-servicio" class="mt-1 font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Sucursal / Distrito</dt>
                    <dd id="res-sucursal" class="mt-1 font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 sm:col-span-2">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Fecha Programada</dt>
                    <dd id="res-fecha" class="mt-1 font-semibold text-slate-900 capitalize"></dd>
                    <p id="res-hora" class="mt-0.5 text-xs font-medium text-salvia-700"></p>
                </div>
            </dl>

            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <button
                    type="button"
                    id="nuevaBusquedaBtn"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition"
                >
                    &larr; Nueva Consulta
                </button>

                <a
                    id="btnDescargarPdf"
                    href="#"
                    class="hidden min-h-[44px] items-center justify-center px-6 py-2.5 rounded-xl bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-bold shadow-sm transition"
                >
                    Descargar Comprobante PDF Firmado
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/consulta.js'])
@endpush
