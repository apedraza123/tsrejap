@extends('layouts.app')

@section('title', 'Verificación de Comprobante')

@section('content')
<div class="max-w-lg mx-auto bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="bg-institucional-header px-6 py-4 text-white">
        <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Validación Oficial</span>
        <h1 class="text-lg font-bold text-white mt-0.5">Verificar Autenticidad de Ficha</h1>
    </div>
    <div class="tricolor-bar" aria-hidden="true"></div>

    <form
        id="form-verificar-codigo"
        data-base-url="{{ url('/verificar') }}"
        action="{{ url('/verificar') }}"
        method="GET"
        class="p-6 space-y-4"
    >
        <div>
            <label for="code" class="block text-xs font-semibold uppercase tracking-wide text-slate-700 mb-1">
                Código alfanumérico de verificación
            </label>
            <input
                id="code"
                name="code"
                type="text"
                value="{{ $code ?? '' }}"
                placeholder="Ej: A1B2C3D4E5"
                maxlength="20"
                required
                autocomplete="off"
                class="w-full rounded-lg border-slate-300 uppercase font-mono text-sm focus:border-salvia-600 focus:ring-salvia-600"
            >
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-semibold shadow-sm transition"
        >
            Verificar Comprobante
        </button>
    </form>
</div>
@endsection

@section('scripts')
    @vite(['resources/js/admin.js'])
@endsection
