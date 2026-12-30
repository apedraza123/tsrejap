@extends('layouts.admin')

@section('title', 'Auditoría de Códigos OTP')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Registro Histórico de Validaciones OTP</h2>
            <p class="text-xs text-slate-500">Inspección de seguridad de pre-reservas, intentos y origen de red (solo lectura).</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.otp_auditoria.index') }}" class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4">
        <div>
            <label for="fecha" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Fecha</label>
            <input type="date" name="fecha" id="fecha" value="{{ request('fecha') }}" class="rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
        </div>

        <div>
            <label for="resultado" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1">Resultado</label>
            <select name="resultado" id="resultado" class="rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                <option value="">Todos los eventos</option>
                <option value="VALIDO" {{ request('resultado') === 'VALIDO' ? 'selected' : '' }}>VÁLIDO</option>
                <option value="INVALIDO" {{ request('resultado') === 'INVALIDO' ? 'selected' : '' }}>INVÁLIDO</option>
                <option value="EXPIRADO" {{ request('resultado') === 'EXPIRADO' ? 'selected' : '' }}>EXPIRADO</option>
                <option value="BLOQUEADO" {{ request('resultado') === 'BLOQUEADO' ? 'selected' : '' }}>BLOQUEADO</option>
                <option value="REENVIADO" {{ request('resultado') === 'REENVIADO' ? 'selected' : '' }}>REENVIADO</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Filtrar
            </button>
            @if(request()->anyFilled(['fecha', 'resultado']))
                <a href="{{ route('admin.otp_auditoria.index') }}" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    Limpiar
                </a>
            @endif
        </div>
    </form>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Documento / Correo</th>
                        <th>Resultado</th>
                        <th>Intento</th>
                        <th>Motivo</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditorias as $audit)
                        @php
                            $badgeOtp = match ($audit->resultado) {
                                'VALIDO'    => 'badge-otp-valido',
                                'INVALIDO'  => 'badge-otp-invalido',
                                'BLOQUEADO' => 'badge-otp-bloqueado',
                                'REENVIADO' => 'badge-otp-reenviado',
                                default     => 'badge-otp-expirado',
                            };
                            $modalId = 'modal-otp-' . $audit->id;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-600">
                                {{ $audit->created_at?->format('d/m/Y H:i:s') ?? 'N/D' }}
                            </td>
                            <td>
                                @if($audit->preReserva)
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $audit->preReserva->ci ?? 'N/D' }}</div>
                                    <div class="text-xs text-slate-500">{{ $audit->preReserva->email ?? 'N/D' }}</div>
                                @else
                                    <span class="text-xs text-slate-400">Pre-reserva depurada</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-estado {{ $badgeOtp }}">{{ $audit->resultado }}</span>
                            </td>
                            <td class="font-mono text-xs font-semibold text-slate-700">
                                #{{ $audit->numero_intento }}
                            </td>
                            <td class="text-xs text-slate-600 max-w-xs truncate" title="{{ $audit->motivo }}">
                                {{ $audit->motivo }}
                            </td>
                            <td class="whitespace-nowrap">
                                <button
                                    type="button"
                                    data-modal-open="{{ $modalId }}"
                                    class="px-3 py-1.5 rounded-lg bg-salvia-50 hover:bg-salvia-600 text-salvia-800 hover:text-white border border-salvia-200 text-xs font-bold transition"
                                >
                                    Inspeccionar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-sm text-slate-500">
                                No se encontraron registros de auditoría para los filtros indicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $auditorias->links() }}
        </div>
    </div>
</div>

{{-- Modales de inspección técnica fuera de la tabla para HTML5 válido --}}
@foreach($auditorias as $audit)
    @php $modalId = 'modal-otp-' . $audit->id; @endphp
    <div id="{{ $modalId }}" class="adm-modal-overlay" role="dialog" aria-modal="true">
        <div class="adm-modal-box">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Detalle de Evento OTP #{{ $audit->id }}</h3>
                    <p class="text-xs text-slate-500">Inspección técnica de solo lectura</p>
                </div>
                <button type="button" data-modal-close="{{ $modalId }}" class="text-slate-400 hover:text-slate-700 text-2xl font-bold leading-none" aria-label="Cerrar">&times;</button>
            </div>

            <div class="space-y-4 text-sm">
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-salvia-700 border-b border-salvia-100 pb-1 mb-2">
                        Datos de Pre-reserva
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div><span class="text-slate-500 block">Documento:</span> <strong class="font-mono text-slate-900">{{ $audit->preReserva?->ci ?? 'N/D' }}</strong></div>
                        <div><span class="text-slate-500 block">Ciudadano:</span> <strong class="text-slate-900">{{ trim(($audit->preReserva?->nombre ?? $audit->preReserva?->nombres ?? 'N/D') . ' ' . ($audit->preReserva?->apellido_paterno ?? '')) }}</strong></div>
                        <div><span class="text-slate-500 block">Correo:</span> <strong class="text-slate-900">{{ $audit->preReserva?->email ?? 'N/D' }}</strong></div>
                        <div><span class="text-slate-500 block">Trámite:</span> <strong class="text-slate-900">{{ $audit->preReserva?->servicio?->nombre ?? 'N/D' }}</strong></div>
                        <div><span class="text-slate-500 block">Fecha Solicitada:</span> <strong class="text-slate-900">{{ $audit->preReserva?->fecha ? \Carbon\Carbon::parse($audit->preReserva->fecha)->format('d/m/Y') : 'N/D' }}</strong></div>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-arena-700 border-b border-arena-200 pb-1 mb-2">
                        Resultado y Red
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div><span class="text-slate-500 block">Resultado:</span> <strong class="text-slate-900">{{ $audit->resultado }}</strong></div>
                        <div><span class="text-slate-500 block">Intento Nº:</span> <strong class="text-slate-900">{{ $audit->numero_intento }}</strong></div>
                        <div><span class="text-slate-500 block">Dirección IP:</span> <strong class="font-mono text-slate-900">{{ $audit->ip_address ?? 'Desconocida' }}</strong></div>
                        <div class="sm:col-span-3"><span class="text-slate-500 block">Motivo:</span> <strong class="text-slate-900">{{ $audit->motivo }}</strong></div>
                        <div class="sm:col-span-3"><span class="text-slate-500 block">Huella de Dispositivo:</span> <strong class="font-mono text-slate-700 break-all">{{ $audit->device_fingerprint ?? 'N/D' }}</strong></div>
                        <div class="sm:col-span-3"><span class="text-slate-500 block">User-Agent:</span> <strong class="font-mono text-slate-700 break-all">{{ $audit->user_agent ?? 'N/D' }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" data-modal-close="{{ $modalId }}" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
@endforeach
@endsection
