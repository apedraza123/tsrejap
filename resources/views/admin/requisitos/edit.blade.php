@extends('layouts.admin')

@section('title', 'Editar Requisito')

@section('content')
@php
    $idsActuales = $requisito->servicios->pluck('id')->all();
    if (empty($idsActuales) && $requisito->servicio_id) {
        $idsActuales = [(int) $requisito->servicio_id];
    }
    $seleccionados = old('servicios', $idsActuales);
@endphp

<div class="max-w-xl mx-auto space-y-5">
    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.requisitos.update', $requisito) }}" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        @csrf
        @method('PUT')

        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Catálogo Documental</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Editar Requisito</h2>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <div class="p-6 space-y-4">
            <div>
                <label for="nombre" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                    Nombre / Descripción del Requisito <span class="text-red-600">*</span>
                </label>
                <input
                    id="nombre"
                    type="text"
                    name="nombre"
                    value="{{ old('nombre', $requisito->nombre) }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                >
            </div>

            <div>
                <span class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-2">
                    Servicios Asociados
                </span>
                <div class="space-y-2 max-h-56 overflow-y-auto p-3 rounded-xl bg-slate-50 border border-slate-200">
                    @foreach($servicios as $servicio)
                        <label class="flex items-start gap-2.5 p-2 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-salvia-400">
                            <input
                                type="checkbox"
                                name="servicios[]"
                                value="{{ $servicio->id }}"
                                {{ in_array($servicio->id, $seleccionados) ? 'checked' : '' }}
                                class="mt-0.5 rounded border-slate-300 text-salvia-600 focus:ring-salvia-500"
                            >
                            <span class="text-xs font-medium text-slate-700">{{ $servicio->nombre }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.requisitos.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                Cancelar
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Actualizar Requisito
            </button>
        </div>
    </form>
</div>
@endsection
