<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Panel de Operador') — Consejo de la Magistratura</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js', 'resources/js/admin.js'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-institucional-surface text-slate-800 min-h-screen flex flex-col font-sans antialiased overflow-x-hidden">
@php
    $authUser = Auth::user();
    $rolRaw = $authUser && method_exists($authUser, 'getRoleNames')
        ? ($authUser->getRoleNames()->first() ?? '')
        : ($authUser->role ?? '');
    $rolMap = [
        'admin'         => 'Administrador',
        'administrator' => 'Administrador',
        'administrador' => 'Administrador',
        'operador'      => 'Operador',
        'operator'      => 'Operador',
    ];
    $rolNombre = $rolMap[strtolower((string) $rolRaw)] ?? ($rolRaw ?: 'Operador');
    $distritoNombre = $sucursalActual->departamento ?? 'Cochabamba';
    $sucursalNombre = $sucursalActual->nombre ?? 'Oficina Central';
@endphp

    <header class="bg-institucional-dark text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('dashboard.operador') }}" class="shrink-0 focus:outline-none">
                        <img
                            src="{{ asset('images/logo-consejo-magistratura.jpg') }}"
                            alt="Consejo de la Magistratura"
                            class="h-11 sm:h-12 w-auto object-contain"
                        >
                    </a>
                    <div class="hidden sm:flex flex-col border-l border-white/15 pl-3 min-w-0">
                        <span class="text-[11px] uppercase tracking-wider text-arena-300 font-semibold">
                            Ventanilla de Atención
                        </span>
                        <span class="text-xs text-slate-200 truncate">
                            Distrito: <strong class="text-white">{{ $distritoNombre }}</strong> · {{ $sucursalNombre }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    @auth
                        <a
                            href="{{ route('profile.edit') }}"
                            class="hidden md:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-institucional-header border border-white/10 text-xs text-slate-200 hover:bg-white/10 transition"
                        >
                            <span class="font-semibold text-white">{{ $authUser->name }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-salvia-600 text-white text-[10px] font-bold uppercase">{{ $rolNombre }}</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                            @csrf
                            <button
                                type="submit"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600/90 text-white hover:bg-red-600 transition"
                            >
                                Cerrar sesión
                            </button>
                        </form>
                    @endauth

                    <button
                        type="button"
                        data-mobile-nav-toggle
                        aria-expanded="false"
                        aria-label="Abrir navegación"
                        class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg bg-white/10 text-white hover:bg-white/15 focus:outline-none"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Navegación principal (visible en escritorio, colapsable en móvil) --}}
            <nav
                id="operador-mobile-nav"
                aria-label="Navegación de operador"
                class="hidden lg:flex flex-col lg:flex-row lg:items-center gap-1.5 pt-3 mt-3 border-t border-white/10"
            >
                <a
                    href="{{ route('dashboard.operador') }}"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('dashboard.operador') ? 'bg-salvia-600 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}"
                >
                    Atención de Hoy
                </a>

                <a
                    href="{{ route('operador.fichas.index') }}"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('operador.fichas.index') ? 'bg-salvia-600 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}"
                >
                    Listado y Filtros
                </a>

                <a
                    href="{{ route('operador.fichas.reportes') }}"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('operador.fichas.reportes') ? 'bg-salvia-600 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}"
                >
                    Mis Reportes
                </a>

                <a
                    href="{{ route('reserva.index') }}"
                    class="px-3.5 py-2 rounded-lg text-sm font-medium text-arena-200 hover:bg-white/10 transition lg:ml-auto"
                >
                    Portal Reserva
                </a>

                <a
                    href="{{ route('consulta.index') }}"
                    class="px-3.5 py-2 rounded-lg text-sm font-medium text-arena-200 hover:bg-white/10 transition"
                >
                    Portal Consulta
                </a>

                @auth
                    <div class="sm:hidden pt-2 mt-1 border-t border-white/10 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-300 truncate">{{ $authUser->name }} ({{ $rolNombre }})</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600 text-white">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                @endauth
            </nav>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>
    </header>

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <footer class="bg-institucional-header text-slate-400 mt-auto">
        <div class="tricolor-bar" aria-hidden="true"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
            <span><strong class="text-slate-200">Consejo de la Magistratura</strong> · Ventanilla de Operadores</span>
            <span>Distrito {{ $distritoNombre }} · {{ $sucursalNombre }}</span>
        </div>
    </footer>

    @include('sweetalert::alert')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
