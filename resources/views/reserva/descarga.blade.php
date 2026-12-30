@extends('layouts.app')

@section('title', 'Ficha Confirmada')

@section('content')
@php
    $persona       = $ficha->persona;
    $siglaCat      = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';
    $nombreCat     = $ficha->tipoPersona->nombre ?? 'General';
    $siglaDoc      = $persona?->tipoDocumento?->sigla ?? 'CI';
    $docFormateado = ($persona?->ci ?? '') . (!empty($persona?->ci_ext) ? ' - ' . $persona->ci_ext : '');
    $nombreCiudadano = trim(($persona->nombre ?? '') . ' ' . ($persona->apellido_paterno ?? '') . ' ' . ($persona->apellido_materno ?? ''));
    $fechaCita     = optional($ficha->fecha_reserva)->locale('es');
    $fechaHumana   = $fechaCita ? ucfirst($fechaCita->isoFormat('dddd, DD [de] MMMM [de] YYYY')) : '—';
    $horaEstimada  = $ficha->hora_atencion ? substr((string) $ficha->hora_atencion, 0, 5) : 'Horario de oficina';
@endphp

<div
    id="descarga-ficha-root"
    class="max-w-2xl mx-auto space-y-5"
    data-pdf-url="{{ $pdfUrl }}"
    data-auto-download="{{ session('auto_download_pdf') ? '1' : '0' }}"
>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        {{-- Cabecera de confirmación --}}
        <div class="bg-salvia-700 text-white px-5 sm:px-8 py-6 text-center">
            <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide uppercase">
                Reserva Confirmada
            </span>
            <h1 class="mt-2 text-xl sm:text-2xl font-bold">Comprobante de Ficha de Atención</h1>
            <p class="mt-1 text-xs sm:text-sm text-salvia-100">
                Guarde o imprima su comprobante PDF y preséntese en ventanilla en la fecha programada.
            </p>
        </div>

        <div class="p-5 sm:p-8 space-y-6">
            {{-- Número de Ficha destacado --}}
            <div class="rounded-2xl border-2 border-salvia-200 bg-salvia-50/70 p-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-salvia-800 block">Número de Ficha Asignado</span>
                    <span class="text-3xl sm:text-4xl font-extrabold text-salvia-900 tracking-tight">{{ $ficha->codigo_completo }}</span>
                    <span class="mt-1 block text-xs font-medium text-slate-600">Categoría: {{ $nombreCat }}</span>
                </div>
                <div class="sm:text-right border-t sm:border-t-0 pt-3 sm:pt-0 border-salvia-200 w-full sm:w-auto">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Hora Estimada</span>
                    <span class="text-2xl font-bold text-slate-900">{{ $horaEstimada }}</span>
                    <span class="block text-xs text-slate-600">{{ $fechaHumana }}</span>
                </div>
            </div>

            {{-- Detalle completo de la ficha --}}
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Sucursal / Distrito</dt>
                    <dd class="font-semibold text-slate-900">{{ $sucursal->nombre }} ({{ $sucursal->departamento }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Servicio / Trámite</dt>
                    <dd class="font-semibold text-salvia-800">{{ $ficha->servicio->nombre ?? 'Trámite' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Ciudadano</dt>
                    <dd class="font-semibold text-slate-900">{{ $nombreCiudadano }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Documento ({{ $siglaDoc }})</dt>
                    <dd class="font-semibold text-slate-900">{{ $docFormateado }}</dd>
                </div>
                @if(!empty($ficha->codigo_apostilla))
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Código del Trámite</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ $ficha->codigo_apostilla }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-medium text-slate-500">Código de Verificación</dt>
                    <dd class="font-mono font-bold text-slate-900">{{ $ficha->verify_code }}</dd>
                </div>
            </dl>

            {{-- Advertencia si es categoría preferencial --}}
            @if($siglaCat !== 'G')
                <div role="note" class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs sm:text-sm text-amber-900">
                    <p class="font-bold">Recordatorio Obligatorio — Categoría Preferencial ({{ $siglaCat }})</p>
                    <p class="mt-1">Al momento de su atención en ventanilla es indispensable presentar el documento original que acredite su condición preferencial; en caso contrario, la ficha será anulada.</p>
                </div>
            @endif

            {{-- Estado de descarga automática --}}
            <p id="estado-descarga-msg" class="hidden text-center text-xs font-medium text-salvia-700"></p>

            {{-- Acciones principales --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <a
                    id="btn-descargar-comprobante"
                    href="{{ $pdfUrl }}"
                    class="w-full sm:flex-1 min-h-[48px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-6 py-3 text-sm sm:text-base font-bold text-white shadow-sm hover:bg-salvia-700 transition text-center"
                >
                    Descargar Comprobante PDF
                </a>

                <a
                    href="{{ route('reserva.index') }}"
                    class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition text-center"
                >
                    Nueva Reserva
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    @vite('resources/js/pdfDescarga.js')
@endsection
