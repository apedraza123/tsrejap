@extends('layouts.app')

@section('title', 'Resultado de Verificación')

@section('content')
<div class="max-w-2xl mx-auto bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="bg-institucional-header px-6 py-4 text-white flex items-center justify-between gap-3">
        <div>
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Validación Oficial</span>
            <h1 class="text-lg font-bold text-white mt-0.5">Resultado de Verificación</h1>
        </div>
        <code class="px-3 py-1 rounded-lg bg-white/10 text-arena-200 text-xs font-mono font-bold">{{ $code }}</code>
    </div>
    <div class="tricolor-bar" aria-hidden="true"></div>

    <div class="p-6 space-y-5">
        @if(! $ok)
            <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 font-medium">
                No se encontró ninguna reserva registrada con el código proporcionado.
            </div>
        @else
            <div class="flex items-center justify-between rounded-xl bg-salvia-50 border border-salvia-200 px-4 py-3">
                <span class="text-sm font-bold text-salvia-900">Comprobante Auténtico Registrado</span>
                <span class="px-2.5 py-0.5 rounded-full bg-salvia-600 text-white text-xs font-bold uppercase">Válido</span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Nº de Ficha</dt>
                    <dd class="mt-1 text-lg font-extrabold text-salvia-800">{{ $ficha->codigo_completo ?? $ficha->numero_ficha }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Estado Actual</dt>
                    <dd class="mt-1 font-bold text-slate-900">{{ $ficha->estado->nombre ?? 'Pendiente' }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Fecha de Reserva</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ optional($ficha->fecha_reserva)->format('d/m/Y') }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Trámite / Servicio</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $ficha->servicio->nombre ?? '—' }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Documento</dt>
                    <dd class="mt-1 font-semibold text-slate-800">
                        {{ $ficha->persona->ci ?? '' }}@if($ficha->persona?->ci_ext) - {{ $ficha->persona->ci_ext }}@endif
                    </dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Ciudadano</dt>
                    <dd class="mt-1 font-semibold text-slate-800">
                        {{ trim(($ficha->persona->nombre ?? '') . ' ' . ($ficha->persona->apellido_paterno ?? '') . ' ' . ($ficha->persona->apellido_materno ?? '')) }}
                    </dd>
                </div>
            </dl>
        @endif

        <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('verificar.form') }}" class="text-sm font-semibold text-salvia-700 hover:underline">
                &larr; Verificar otro código
            </a>
            <a href="{{ route('consulta.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                Ir a Consulta Pública
            </a>
        </div>
    </div>
</div>
@endsection
