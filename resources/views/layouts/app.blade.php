<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Reserva de Fichas') — Consejo de la Magistratura</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/css/publico.css', 'resources/js/app.js'])
</head>
<body class="bg-institucional-surface text-slate-800 min-h-screen flex flex-col font-sans antialiased overflow-x-hidden">

    <header class="bg-institucional-dark text-white shadow-md">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col xs:flex-row items-center sm:items-center gap-3 text-center sm:text-left">
                <a href="{{ route('reserva.index') }}" class="inline-flex items-center focus:outline-none focus:ring-2 focus:ring-salvia-400 rounded-md">
                    <img
                        src="{{ asset('images/logo-consejo-magistratura.jpg') }}"
                        alt="Consejo de la Magistratura"
                        class="h-12 sm:h-14 w-auto object-contain"
                    >
                </a>

                <div class="sm:border-l sm:border-white/15 sm:pl-3.5 flex flex-col items-center sm:items-start">
                    <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">
                        Sistema de Reserva de Fichas
                    </span>
                    <span class="mt-0.5 inline-flex items-center gap-1.5 rounded-full bg-institucional-header border border-arena-400/30 px-2.5 py-0.5 text-xs font-medium text-arena-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-salvia-400" aria-hidden="true"></span>
                        <span>Distrito: <strong id="header-distrito-nombre" class="text-white font-semibold">{{ $sucursal->departamento ?? 'Cochabamba' }}</strong></span>
                    </span>
                </div>
            </div>

            <nav aria-label="Navegación pública" class="flex flex-wrap items-center justify-center sm:justify-end gap-2 w-full sm:w-auto">
                <a
                    href="{{ route('reserva.index') }}"
                    class="flex-1 sm:flex-initial text-center min-h-[42px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('reserva.*', 'otp.*') ? 'bg-salvia-600 text-white shadow-sm' : 'bg-white/5 text-slate-200 hover:bg-white/10 hover:text-white' }}"
                >
                    Reservar Ficha
                </a>

                <a
                    href="{{ route('consulta.index') }}"
                    class="flex-1 sm:flex-initial text-center min-h-[42px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('consulta.*') ? 'bg-salvia-600 text-white shadow-sm' : 'bg-white/5 text-slate-200 hover:bg-white/10 hover:text-white' }}"
                >
                    Consultar Ficha
                </a>

                @auth
                    @php
                        $authUser   = Auth::user();
                        $rolRaw     = method_exists($authUser, 'getRoleNames') ? ($authUser->getRoleNames()->first() ?? '') : ($authUser->role ?? '');
                        $esAdmin    = in_array(strtolower((string) $rolRaw), ['admin', 'administrator', 'administrador'], true);
                        $esOperador = in_array(strtolower((string) $rolRaw), ['operador', 'operator'], true);
                    @endphp

                    @if($esAdmin)
                        <a href="{{ route('admin.dashboard') }}" class="min-h-[42px] inline-flex items-center justify-center px-3 py-2 rounded-lg text-xs font-semibold bg-arena-500/20 text-arena-200 border border-arena-400/40 hover:bg-arena-500/30 transition">
                            Panel Admin
                        </a>
                    @elseif($esOperador)
                        <a href="{{ route('dashboard.operador') }}" class="min-h-[42px] inline-flex items-center justify-center px-3 py-2 rounded-lg text-xs font-semibold bg-arena-500/20 text-arena-200 border border-arena-400/40 hover:bg-arena-500/30 transition">
                            Panel Operador
                        </a>
                    @endif
                @endauth
            </nav>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>
    </header>

    <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-9">
        @isset($slot)
            {{ $slot }}
        @else
            @yield('content')
        @endisset
    </main>

    <footer class="bg-institucional-header text-slate-300 mt-auto">
        <div class="tricolor-bar" aria-hidden="true"></div>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400 text-center sm:text-left">
            <div>
                <strong class="text-slate-200">Consejo de la Magistratura</strong> · Estado Plurinacional de Bolivia
            </div>
            <div>
                Distrito {{ $sucursal->departamento ?? 'Cochabamba' }} · Atención moderna, eficiente y confiable
            </div>
        </div>
    </footer>

    @include('sweetalert::alert')
    @yield('scripts')
</body>
</html>
