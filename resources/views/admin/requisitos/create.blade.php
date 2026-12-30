@extends('layouts.admin')

@section('title', 'Crear Requisito')

@section('content')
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

    <form method="POST" action="{{ route('admin.requisitos.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        @csrf

        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Catálogo Documental</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Crear Nuevo Requisito</h2>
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
                    value="{{ old('nombre') }}"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                >
            </div>

            <div>
                <label for="servicio_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                    Servicio Referencial (Opcional)
                </label>
                <select id="servicio_id" name="servicio_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    <option value="">Uso general / varios trámites</option>
                    @foreach($servicios as $servicio)
                        <option value="{{ $servicio->id }}" {{ (string) old('servicio_id') === (string) $servicio->id ? 'selected' : '' }}>
                            {{ $servicio->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.requisitos.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                Cancelar
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Guardar Requisito
            </button>
        </div>
    </form>
</div>
@endsection
