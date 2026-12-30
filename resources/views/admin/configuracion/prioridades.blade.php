@extends('layouts.admin')

@section('title', 'Prioridades de Atención')

@section('content')
<div class="space-y-5">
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

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Categorías y Prioridades de Atención</h2>
            <p class="text-xs text-slate-500">Orden de llamado en ventanilla (menor valor numérico = mayor prioridad).</p>
        </div>

        <button
            type="button"
            data-modal-open="modalCrearPrioridad"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
        >
            + Nueva Categoría
        </button>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Nivel</th>
                        <th>Nombre de Categoría</th>
                        <th>Sigla</th>
                        <th>Color Referencial</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tipos as $t)
                        @php $formId = 'form-prio-' . $t->id; @endphp
                        <tr>
                            <td>
                                <form id="{{ $formId }}" action="{{ route('admin.prioridades.update', $t->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                </form>
                                <input
                                    form="{{ $formId }}"
                                    type="number"
                                    name="prioridad"
                                    value="{{ $t->prioridad }}"
                                    class="w-20 rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </td>
                            <td>
                                <input
                                    form="{{ $formId }}"
                                    type="text"
                                    name="nombre"
                                    value="{{ $t->nombre }}"
                                    class="w-full min-w-[180px] rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
                                >
                            </td>
                            <td>
                                <span class="ficha-chip {{ ($t->prioridad ?? 10) < 5 ? 'ficha-chip-preferencial' : 'ficha-chip-general' }}">
                                    {{ $t->sigla }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <input
                                        form="{{ $formId }}"
                                        type="color"
                                        name="color_badge"
                                        value="{{ $t->color_badge }}"
                                        class="h-8 w-10 rounded border border-slate-300 cursor-pointer p-0.5 bg-white"
                                    >
                                    <span class="font-mono text-xs text-slate-600">{{ $t->color_badge }}</span>
                                </div>
                            </td>
                            <td>
                                <select form="{{ $formId }}" name="activo" class="rounded-lg border-slate-300 text-xs py-1.5 focus:border-salvia-600 focus:ring-salvia-600">
                                    <option value="1" {{ $t->activo ? 'selected' : '' }}>Activo</option>
                                    <option value="0" {{ ! $t->activo ? 'selected' : '' }}>Inactivo</option>
                                </select>
                            </td>
                            <td>
                                <button
                                    form="{{ $formId }}"
                                    type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold transition"
                                >
                                    Guardar
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Crear Categoría --}}
<div id="modalCrearPrioridad" class="adm-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="titulo-modal-prioridad">
    <div class="adm-modal-box max-w-md">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
            <h3 id="titulo-modal-prioridad" class="text-base font-bold text-slate-900">Nueva Categoría de Atención</h3>
            <button type="button" data-modal-close="modalCrearPrioridad" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none" aria-label="Cerrar">&times;</button>
        </div>

        <form action="{{ route('admin.prioridades.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="p_nombre" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Nombre</label>
                <input id="p_nombre" type="text" name="nombre" placeholder="Ej: Adulto Mayor" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="p_sigla" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Sigla (1-2 letras)</label>
                    <input id="p_sigla" type="text" name="sigla" maxlength="2" placeholder="Ej: M" required class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-salvia-600 focus:ring-salvia-600">
                </div>
                <div>
                    <label for="p_prioridad" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Nivel (&lt;10 Pref.)</label>
                    <input id="p_prioridad" type="number" name="prioridad" value="5" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                </div>
            </div>

            <div>
                <label for="p_color_badge" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Color Identificador</label>
                <input id="p_color_badge" type="color" name="color_badge" value="#589E67" class="w-full h-10 rounded-lg border border-slate-300 p-1 bg-white cursor-pointer">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button" data-modal-close="modalCrearPrioridad" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                    Crear Categoría
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
