@extends(auth()->check() && auth()->user()->hasRole('Operador') ? 'layouts.operador' : 'layouts.admin')

@section('title', 'Editar Estado de Ficha')

@section('content')
<div class="max-w-lg mx-auto bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">
    <div class="border-b border-slate-100 pb-3">
        <span class="text-xs font-bold uppercase tracking-wider text-salvia-700">Actualización Manual</span>
        <h2 class="text-lg font-bold text-slate-900 mt-0.5">
            Ficha {{ $ficha->codigo_completo ?? ('#' . $ficha->numero_ficha) }}
        </h2>
    </div>

    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm bg-slate-50 border border-slate-200 rounded-lg p-4">
        <div>
            <dt class="text-xs uppercase font-semibold text-slate-500">Ciudadano</dt>
            <dd class="font-semibold text-slate-900 mt-0.5">
                {{ trim(($ficha->persona->nombre ?? '') . ' ' . ($ficha->persona->apellido_paterno ?? '') . ' ' . ($ficha->persona->apellido_materno ?? '')) }}
            </dd>
        </div>
        <div>
            <dt class="text-xs uppercase font-semibold text-slate-500">Fecha de Reserva</dt>
            <dd class="font-semibold text-slate-900 mt-0.5">
                {{ \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y') }}
            </dd>
        </div>
    </dl>

    <form action="{{ route('fichas.update', $ficha->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="estado_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">
                Nuevo Estado
            </label>
            <select
                name="estado_id"
                id="estado_id"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600"
            >
                @foreach($estados as $estado)
                    <option value="{{ $estado->id }}" {{ (int) $ficha->estado_id === (int) $estado->id ? 'selected' : '' }}>
                        {{ $estado->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2">
            <a
                href="{{ auth()->user()->hasRole('Operador') ? route('dashboard.operador') : route('admin.fichas.index') }}"
                class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
            >
                Volver
            </a>
            <button
                type="submit"
                class="px-4 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
            >
                Guardar Cambios
            </button>
        </div>
    </form>
</div>
@endsection
