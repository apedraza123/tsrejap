@extends('layouts.app')

@section('title', 'Verificación de Código OTP')

@section('content')
<div
    id="otp-root"
    class="max-w-lg mx-auto"
    data-otp-remaining="{{ $otpRemainingSeconds }}"
    data-prereserva-remaining="{{ $preReservaRemainingSeconds }}"
    data-ttl-minutes="{{ $ttlMinutes }}"
    data-resend-remaining="{{ $resendRemainingSeconds }}"
    data-resend-cooldown="{{ $resendCooldown }}"
>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        {{-- Cabecera de la tarjeta --}}
        <div class="bg-arena-50/70 border-b border-slate-200 px-5 sm:px-7 py-5 text-center">
            <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-salvia-100 text-salvia-700 font-bold text-lg">
                ✓
            </div>
            <h1 class="text-xl font-bold text-slate-900">Verificación de Seguridad (OTP)</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-600">
                Ingrese el código de <strong>6 dígitos</strong> enviado a su correo electrónico para confirmar su ficha.
            </p>
        </div>

        <div class="p-5 sm:p-7 space-y-5">
            {{-- Resumen breve de la pre-reserva --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs sm:text-sm grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <span class="text-slate-500 block text-xs">Trámite</span>
                    <strong class="text-slate-900">{{ $preReserva->servicio->nombre ?? 'Servicio' }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs">Fecha de Reserva</span>
                    <strong class="text-slate-900">{{ optional($preReserva->fecha)->format('d/m/Y') }}</strong>
                </div>
            </div>

            {{-- Temporizador real de expiración OTP --}}
            <div id="otp-timer-box" class="rounded-xl border border-salvia-200 bg-salvia-50/70 px-4 py-3 flex items-center justify-between gap-3">
                <div class="text-xs text-salvia-900">
                    <span class="font-semibold block">Vigencia del código OTP ({{ $ttlMinutes }} min)</span>
                    <span id="otp-timer-status" class="text-slate-600">Tiempo restante para confirmar</span>
                </div>
                <span
                    id="otp-countdown"
                    aria-live="polite"
                    class="font-mono text-lg font-bold text-salvia-800 bg-white px-3 py-1 rounded-lg border border-salvia-200"
                >
                    --:--
                </span>
            </div>

            {{-- Alertas de sesión --}}
            @if(session('error'))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs sm:text-sm text-red-800 font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div role="status" class="rounded-xl border border-salvia-300 bg-salvia-50 p-3.5 text-xs sm:text-sm text-salvia-900 font-medium">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Formulario principal de confirmación OTP --}}
            <form id="form-verificar-otp" action="{{ route('otp.verificar', $preReserva->uuid) }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="codigo" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 text-center mb-2">
                        Código de 6 dígitos
                    </label>
                    <input
                        id="codigo"
                        type="text"
                        name="codigo"
                        value="{{ old('codigo', '') }}"
                        placeholder="000000"
                        maxlength="6"
                        minlength="6"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        autocomplete="one-time-code"
                        required
                        autofocus
                        class="w-full rounded-xl border-slate-300 py-3.5 text-center font-mono text-2xl sm:text-3xl font-bold tracking-[0.4em] text-slate-900 focus:border-salvia-600 focus:ring-salvia-600"
                    >

                    @if($errors->has('codigo') || $errors->has('otp'))
                        <p role="alert" class="mt-2 text-center text-xs sm:text-sm font-semibold text-red-600">
                            {{ $errors->first('codigo') ?: $errors->first('otp') }}
                        </p>
                    @endif
                </div>

                <button
                    type="submit"
                    id="btn-confirmar-otp"
                    class="w-full min-h-[48px] inline-flex items-center justify-center rounded-xl bg-salvia-600 px-6 py-3 text-sm sm:text-base font-bold text-white shadow-sm hover:bg-salvia-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                >
                    Confirmar Reserva
                </button>
            </form>

            {{-- Reenvío de OTP con cooldown real --}}
            <div class="pt-4 border-t border-slate-200 space-y-3">
                <form id="form-reenviar-otp" action="{{ route('otp.reenviar', $preReserva->uuid) }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        id="btn-reenviar-otp"
                        class="w-full min-h-[44px] inline-flex items-center justify-center rounded-xl border border-arena-300 bg-arena-50 px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 hover:bg-arena-100 disabled:opacity-55 disabled:cursor-not-allowed transition"
                    >
                        Reenviar código de verificación
                    </button>
                </form>

                <a
                    href="{{ route('reserva.index') }}"
                    class="w-full min-h-[42px] inline-flex items-center justify-center rounded-xl text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition"
                >
                    Cancelar y volver al inicio
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    @vite('resources/js/otp.js')
@endsection
