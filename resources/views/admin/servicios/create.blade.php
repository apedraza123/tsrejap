@extends('layouts.admin')

@section('title', 'Crear Servicio')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <p class="font-bold mb-1">Por favor corrija los siguientes errores:</p>
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.servicios.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        @csrf

        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Nuevo Procedimiento</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Registrar Servicio o Trámite</h2>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <div class="p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="nombre" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Nombre del Servicio <span class="text-red-600">*</span>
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
                    <label for="codigo" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Código Único
                    </label>
                    <input
                        id="codigo"
                        type="text"
                        name="codigo"
                        value="{{ old('codigo') }}"
                        placeholder="Auto si vacío"
                        maxlength="40"
                        class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-salvia-600 focus:ring-salvia-600"
                    >
                </div>
            </div>

            <div>
                <label for="descripcion" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                    Descripción <span class="text-red-600">*</span>
                </label>
                <textarea
                    id="descripcion"
                    name="descripcion"
                    rows="3"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                >{{ old('descripcion') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="minutos_por_ficha" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Minutos por Ficha <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="minutos_por_ficha"
                        type="number"
                        name="minutos_por_ficha"
                        min="1"
                        max="120"
                        value="{{ old('minutos_por_ficha', 2) }}"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                </div>

                <div>
                    <label for="dias_entrega" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                        Días de Entrega <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="dias_entrega"
                        type="number"
                        name="dias_entrega"
                        min="0"
                        max="90"
                        value="{{ old('dias_entrega', 3) }}"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                    >
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="activo" value="0">
                        <input
                            type="checkbox"
                            name="activo"
                            value="1"
                            {{ old('activo', '1') ? 'checked' : '' }}
                            class="rounded border-slate-300 text-salvia-600 focus:ring-salvia-500"
                        >
                        <span class="text-sm font-semibold text-slate-700">Servicio Activo</span>
                    </label>
                </div>
            </div>

            {{-- Parametrización de código externo --}}
            <div class="rounded-xl bg-arena-50 border border-arena-200 p-4 space-y-4">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="requiere_codigo_externo" value="0">
                    <input
                        type="checkbox"
                        id="chk_requiere_codigo"
                        name="requiere_codigo_externo"
                        value="1"
                        data-toggle-section="#bloque-codigo-externo-srv"
                        {{ old('requiere_codigo_externo') ? 'checked' : '' }}
                        class="rounded border-slate-300 text-salvia-600 focus:ring-salvia-500"
                    >
                    <span class="text-sm font-bold text-slate-800">Exigir código de verificación externo (ej. Apostilla)</span>
                </label>

                <div id="bloque-codigo-externo-srv" class="{{ old('requiere_codigo_externo') ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-arena-200">
                    <div>
                        <label for="vigencia_codigo_horas" class="block text-xs font-semibold text-slate-700 mb-1">Vigencia (horas)</label>
                        <input id="vigencia_codigo_horas" type="number" name="vigencia_codigo_horas" min="1" max="720" value="{{ old('vigencia_codigo_horas', 120) }}" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="hora_limite_codigo" class="block text-xs font-semibold text-slate-700 mb-1">Hora límite cita</label>
                        <input id="hora_limite_codigo" type="time" name="hora_limite_codigo" value="{{ old('hora_limite_codigo', '12:00') }}" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="codigo_min_len" class="block text-xs font-semibold text-slate-700 mb-1">Long. mínima</label>
                        <input id="codigo_min_len" type="number" name="codigo_min_len" min="1" max="50" value="{{ old('codigo_min_len', 4) }}" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="codigo_max_len" class="block text-xs font-semibold text-slate-700 mb-1">Long. máxima</label>
                        <input id="codigo_max_len" type="number" name="codigo_max_len" min="1" max="50" value="{{ old('codigo_max_len', 25) }}" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            {{-- Selección de requisitos --}}
            <div>
                <span class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-2">
                    Requisitos Asociados
                </span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-56 overflow-y-auto p-3 rounded-xl bg-slate-50 border border-slate-200">
                    @forelse($requisitos as $req)
                        <label class="flex items-start gap-2.5 p-2 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-salvia-400">
                            <input
                                type="checkbox"
                                name="requisitos[]"
                                value="{{ $req->id }}"
                                {{ in_array($req->id, old('requisitos', [])) ? 'checked' : '' }}
                                class="mt-0.5 rounded border-slate-300 text-salvia-600 focus:ring-salvia-500"
                            >
                            <span class="text-xs font-medium text-slate-700">{{ $req->nombre }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-500">No hay requisitos registrados todavía.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.servicios.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                Cancelar
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Guardar Servicio
            </button>
        </div>
    </form>
</div>
@endsection
