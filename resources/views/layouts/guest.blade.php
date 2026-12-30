<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Acceso Institucional — Consejo de la Magistratura</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="bg-institucional-surface text-slate-800 min-h-screen flex flex-col font-sans antialiased">
@php
    $distritoNombre = $sucursalActual->departamento ?? 'Cochabamba';
@endphp

    <header class="bg-institucional-dark text-white shadow-md">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row items-center justify-between gap-3">
            <a href="{{ route('reserva.index') }}" class="inline-flex items-center gap-3">
                <img
                    src="{{ asset('images/logo-consejo-magistratura.jpg') }}"
                    alt="Consejo de la Magistratura"
                    class="h-12 sm:h-14 w-auto object-contain"
                >
            </a>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-institucional-header border border-arena-400/30 px-3 py-1 text-xs font-medium text-arena-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-salvia-400" aria-hidden="true"></span>
                    <span>Distrito: <strong class="text-white">{{ $distritoNombre }}</strong></span>
                </span>
                <a
                    href="{{ route('reserva.index') }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-white/10 text-slate-200 hover:bg-white/15 hover:text-white transition"
                >
                    Portal Público
                </a>
            </div>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>
    </header>

    <main class="flex-1 flex flex-col justify-center items-center px-4 py-10">
        <div class="w-full sm:max-w-md bg-white border border-slate-200/90 shadow-lg rounded-2xl overflow-hidden">
            <div class="bg-institucional-header px-6 py-4 text-white">
                <span class="text-[11px] uppercase tracking-wider text-arena-300 font-semibold">
                    Sistema de Gestión de Fichas
                </span>
                <h1 class="text-lg font-bold text-white mt-0.5">
                    Acceso de Funcionarios
                </h1>
            </div>
            <div class="tricolor-bar" aria-hidden="true"></div>

            <div class="px-6 py-6">
                {{ $slot }}
            </div>
        </div>
    </main>

    <footer class="bg-institucional-header text-slate-400 mt-auto">
        <div class="tricolor-bar" aria-hidden="true"></div>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 text-center text-xs">
            <strong class="text-slate-200">Consejo de la Magistratura</strong> · Distrito {{ $distritoNombre }}
        </div>
    </footer>
</body>
</html>
