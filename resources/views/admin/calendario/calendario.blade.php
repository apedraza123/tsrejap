@extends('layouts.admin')

@section('title', 'Calendario de Feriados y Bloqueos')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Calendario interactivo (2 columnas en pantallas grandes) --}}
        <section
            id="admin-calendario-root"
            class="xl:col-span-2 bg-white border border-slate-200 rounded-xl shadow-sm p-5 space-y-4"
            data-url-override="{{ route('admin.calendario.override') }}"
            data-fechas-bloqueadas='@json($fechasBloqueadas)'
            data-fechas-desbloqueadas='@json($fechasDesbloqueadas)'
            data-feriados='@json($feriados)'
            data-dias-bloqueados-semana='@json($diasBloqueadosSemana)'
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Agenda de Distrito {{ $sucursal->departamento ?? 'Cochabamba' }}
                    </h2>
                    <p class="text-xs text-slate-500">Haga clic sobre cualquier día para bloquearlo o habilitarlo por excepción.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-50 text-red-800 border border-red-200 font-medium">
                        <span class="w-2 h-2 rounded-full bg-red-500"></span> Bloqueado
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-medium">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span> Feriado
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-salvia-50 text-salvia-800 border border-salvia-200 font-medium">
                        <span class="w-2 h-2 rounded-full bg-salvia-600"></span> Habilitado
                    </span>
                </div>
            </div>

            <div id="calendar"></div>
        </section>

        {{-- Formulario estructurado para Feriados / Bloqueos / Habilitaciones --}}
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden self-start">
            <div class="bg-institucional-header px-5 py-3.5 text-white">
                <span class="text-[11px] uppercase tracking-wider text-arena-300 font-semibold">Tabla Parametrizada</span>
                <h3 class="text-base font-bold text-white mt-0.5">Registrar Bloqueo o Feriado</h3>
            </div>
            <div class="tricolor-bar" aria-hidden="true"></div>

            <form method="POST" action="{{ route('admin.calendario.bloqueos.store') }}" class="p-5 space-y-4">
                @csrf

                <div>
                    <label for="b_tipo" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Tipo de Regla</label>
                    <select id="b_tipo" name="tipo" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                        <option value="BLOQUEO">BLOQUEO (Cierre administrativo)</option>
                        <option value="FERIADO">FERIADO (Nacional o departamental)</option>
                        <option value="HABILITACION">HABILITACIÓN (Apertura excepcional)</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="b_fecha_inicio" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Fecha Inicio</label>
                        <input id="b_fecha_inicio" type="date" name="fecha_inicio" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    </div>
                    <div>
                        <label for="b_fecha_fin" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Fecha Fin</label>
                        <input id="b_fecha_fin" type="date" name="fecha_fin" value="{{ now()->toDateString() }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                    </div>
                </div>

                <div>
                    <label for="b_procedimiento_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Servicio Afectado</label>
                    <select id="b_procedimiento_id" name="procedimiento_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                        <option value="">Todos los servicios de la sucursal</option>
                        @foreach($servicios as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="b_motivo" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Motivo / Descripción</label>
                    <input id="b_motivo" type="text" name="motivo" required maxlength="255" placeholder="Ej: Feriado departamental / Mantenimiento" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                </div>

                <div class="space-y-2 pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="recurrente_anual" value="1" class="rounded border-slate-300 text-salvia-600 focus:ring-salvia-500">
                        <span class="text-xs font-semibold text-slate-700">Repetir cada año (feriado fijo anual)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="alcance_nacional" value="1" class="rounded border-slate-300 text-salvia-600 focus:ring-salvia-500">
                        <span class="text-xs font-semibold text-slate-700">Aplicar a nivel nacional (todas las sucursales)</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                    Guardar en Calendario
                </button>
            </form>
        </section>
    </div>

    {{-- Listado de bloqueos y feriados activos --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-800">
                Feriados, Bloqueos y Habilitaciones Registrados
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Alcance</th>
                        <th>Servicio</th>
                        <th>Vigencia</th>
                        <th>Motivo</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($listaBloqueos as $b)
                        <tr>
                            <td>
                                @if($b->tipo === 'FERIADO')
                                    <span class="badge-estado pendiente">FERIADO</span>
                                @elseif($b->tipo === 'HABILITACION')
                                    <span class="badge-estado atendido">HABILITACIÓN</span>
                                @else
                                    <span class="badge-estado cancelado">BLOQUEO</span>
                                @endif
                            </td>
                            <td class="text-xs text-slate-700">
                                {{ $b->sucursal ? ($b->sucursal->departamento . ' (' . $b->sucursal->nombre . ')') : 'Nacional' }}
                            </td>
                            <td class="text-xs text-slate-600">
                                {{ $b->procedimiento?->nombre ?? 'Todos' }}
                            </td>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-700">
                                @if($b->recurrente_anual)
                                    Anual ({{ $b->dia_mes }})
                                @else
                                    {{ optional($b->fecha_inicio)->format('d/m/Y') }}
                                    @if($b->fecha_fin && $b->fecha_fin->ne($b->fecha_inicio))
                                        &rarr; {{ $b->fecha_fin->format('d/m/Y') }}
                                    @endif
                                @endif
                            </td>
                            <td class="text-xs text-slate-800 font-medium">{{ $b->motivo ?: '—' }}</td>
                            <td class="whitespace-nowrap">
                                <form
                                    method="POST"
                                    action="{{ route('admin.calendario.bloqueos.destroy', $b) }}"
                                    data-confirm="¿Eliminar este registro del calendario?"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-xs font-semibold transition">
                                        Quitar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-sm text-slate-500">
                                No hay bloqueos o feriados registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $listaBloqueos->links() }}
        </div>
    </section>
</div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    @vite(['resources/js/adminCalendario.js'])
@endsection
