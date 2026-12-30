@extends('layouts.admin')

@section('title', 'Panel de Administración')

@section('content')
<div class="space-y-6">
    {{-- Encabezado contextual de sucursal --}}
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-salvia-700">
                Resumen Operativo del Día · {{ \Carbon\Carbon::parse($hoy)->format('d/m/Y') }}
            </span>
            <h2 class="text-xl font-bold text-slate-900 mt-0.5">
                {{ $sucursal->nombre ?? 'Oficina Central' }} — Distrito {{ $sucursal->departamento ?? 'Cochabamba' }}
            </h2>
            <p class="text-sm text-slate-500 mt-0.5">
                Ventana de reserva: {{ substr((string) ($sucursal->hora_apertura_reserva ?? '07:00'), 0, 5) }} a {{ substr((string) ($sucursal->hora_cierre_reserva ?? '18:30'), 0, 5) }}
                · Atención: {{ substr((string) ($policyHoy['hora_inicio'] ?? '08:00'), 0, 5) }} a {{ substr((string) ($policyHoy['corte_hora'] ?? '15:30'), 0, 5) }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('admin.reserva.index') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-semibold shadow-sm transition"
            >
                + Nueva Reserva Interna
            </a>
            <a
                href="{{ route('admin.fichas.index') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold transition"
            >
                Ver Fichas
            </a>
        </div>
    </div>

    {{-- Indicadores clave (KPIs) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 border-t-4 border-t-salvia-600 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Fichas Activas Hoy</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900">{{ $fichasHoy ?? 0 }}</span>
                <span class="text-xs font-medium text-slate-500">de {{ $policyHoy['capacidad'] ?? 0 }} cupos</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 border-t-4 border-t-arena-500 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-slate-500">En Espera / Revisión</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-arena-700">{{ $pendientesHoy ?? 0 }}</span>
                <span class="text-xs font-medium text-slate-500">{{ $enRevisionHoy ?? 0 }} en ventanilla</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 border-t-4 border-t-salvia-500 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Atendidas Hoy</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-salvia-700">{{ $atendidasHoy ?? 0 }}</span>
                <span class="text-xs font-medium text-salvia-700">Finalizadas</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 border-t-4 border-t-slate-800 rounded-xl p-4 shadow-sm">
            <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Cupos Disponibles Hoy</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900">{{ $policyHoy['cupos_disponibles'] ?? 0 }}</span>
                <span class="text-xs font-semibold {{ ($policyHoy['abierto'] ?? false) ? 'text-salvia-700' : 'text-amber-700' }}">
                    {{ ($policyHoy['abierto'] ?? false) ? 'Agenda abierta' : 'Agenda cerrada' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Módulos de Gestión --}}
    <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">
            Módulos del Sistema
        </h3>

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="{{ route('admin.fichas.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Gestión de Fichas</h4>
                    <span class="px-2 py-0.5 rounded-full bg-salvia-50 text-salvia-700 text-xs font-semibold">Operación</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Búsqueda avanzada, edición de estados, reimpresión firmada y exportación CSV/PDF.</p>
            </a>

            <a href="{{ route('admin.reserva.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Reserva Interna</h4>
                    <span class="px-2 py-0.5 rounded-full bg-salvia-50 text-salvia-700 text-xs font-semibold">Ventanilla</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Emisión directa de ficha asistida con comprobante PDF firmado al instante.</p>
            </a>

            <a href="{{ route('admin.fichas.reportes') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Reportes y Estadísticas</h4>
                    <span class="px-2 py-0.5 rounded-full bg-arena-100 text-arena-700 text-xs font-semibold">Gerencial</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Resumen diario, mensual y anual, distribución por prioridad y productividad.</p>
            </a>

            <a href="{{ route('admin.servicios.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Servicios y Trámites</h4>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $serviciosActivos ?? 0 }} activos</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Procedimientos, tiempos por ficha, vigencia de código externo y requisitos.</p>
            </a>

            <a href="{{ route('admin.workday_rules.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Capacidades y Horarios</h4>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">Cupos</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Capacidad semanal por día de la sucursal y reglas específicas por fecha.</p>
            </a>

            <a href="{{ route('admin.calendario.view') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Calendario y Bloqueos</h4>
                    <span class="px-2 py-0.5 rounded-full bg-arena-100 text-arena-700 text-xs font-semibold">{{ $bloqueosActivos ?? 0 }} reglas</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Feriados nacionales/departamentales, bloqueos administrativos y habilitaciones.</p>
            </a>

            <a href="{{ route('admin.requisitos.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Requisitos</h4>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">Catálogo</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Administración y activación de requisitos documentales exigidos al ciudadano.</p>
            </a>

            <a href="{{ route('admin.prioridades.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Prioridades de Atención</h4>
                    <span class="px-2 py-0.5 rounded-full bg-arena-100 text-arena-700 text-xs font-semibold">Ratio {{ $sucursal->ratio_preferencial ?? 2 }}:1</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Configuración de categorías preferenciales, siglas y orden de llamado.</p>
            </a>

            <a href="{{ route('admin.configuracion.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Sucursal y Config. Global</h4>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $sucursal->codigo ?? 'CBBA' }}</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Parámetros del distrito, ventana de reservas, horizonte hábil y pre-reservas.</p>
            </a>

            <a href="{{ route('admin.usuarios.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Usuarios y Roles</h4>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $usuariosActivos ?? 0 }} activos</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Cuentas de administradores y operadores asignados por sucursal.</p>
            </a>

            <a href="{{ route('admin.otp_auditoria.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Auditoría OTP</h4>
                    <span class="px-2 py-0.5 rounded-full bg-arena-100 text-arena-700 text-xs font-semibold">Seguridad</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Trazabilidad de validaciones, reenvíos, intentos fallidos y direcciones IP.</p>
            </a>

            <a href="{{ route('admin.consulta.index') }}" class="group bg-white border border-slate-200 hover:border-salvia-500 rounded-xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <h4 class="text-base font-bold text-slate-900 group-hover:text-salvia-700">Consulta de Ficha</h4>
                    <span class="px-2 py-0.5 rounded-full bg-salvia-50 text-salvia-700 text-xs font-semibold">Búsqueda</span>
                </div>
                <p class="mt-1.5 text-sm text-slate-500">Verificación rápida por documento y descarga firmada del comprobante.</p>
            </a>
        </section>
    </div>
</div>
@endsection
