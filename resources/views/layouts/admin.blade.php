<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Administración') — Consejo de la Magistratura</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js', 'resources/js/admin.js'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-institucional-surface text-slate-800 min-h-screen font-sans antialiased overflow-x-hidden">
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
    $rolNombre = $rolMap[strtolower((string) $rolRaw)] ?? ($rolRaw ?: 'Administrador');
    $distritoNombre = $sucursalActual->departamento ?? 'Cochabamba';
    $sucursalNombre = $sucursalActual->nombre ?? 'Oficina Central';
@endphp

    {{-- Fondo oscuro móvil para cerrar el menú lateral --}}
    <div
        id="admin-sidebar-backdrop"
        data-sidebar-backdrop
        class="admin-backdrop fixed inset-0 bg-black/60 z-40 lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Barra lateral institucional fija en escritorio y colapsable en móvil --}}
    <aside
        id="admin-sidebar"
        aria-label="Menú administrativo"
        class="admin-sidebar fixed inset-y-0 left-0 z-50 w-64 bg-institucional-dark text-slate-200 flex flex-col shadow-xl border-r border-white/10"
    >
        <div class="px-4 py-3.5 bg-institucional-header flex items-center justify-between gap-2">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 focus:outline-none">
                <img
                    src="{{ asset('images/logo-consejo-magistratura.jpg') }}"
                    alt="Consejo de la Magistratura"
                    class="h-11 w-auto object-contain"
                >
            </a>
            <button
                type="button"
                data-sidebar-close
                class="lg:hidden p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 focus:outline-none"
                aria-label="Cerrar menú"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        {{-- Distrito / Sucursal activa --}}
        <div class="px-4 py-3 border-b border-white/10 bg-white/[0.02]">
            <div class="text-[11px] uppercase tracking-wider text-arena-300 font-semibold">
                Distrito: <span class="text-white">{{ $distritoNombre }}</span>
            </div>
            <div class="text-xs text-slate-400 truncate mt-0.5" title="{{ $sucursalNombre }}">
                {{ $sucursalNombre }}
            </div>
        </div>

        {{-- Enlaces organizados por dominio --}}
        <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-5">
            <div>
                <p class="px-2.5 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-arena-400">
                    Operación y Fichas
                </p>
                <div class="space-y-1">
                    <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                        <span>Panel Principal</span>
                    </a>
                    <a href="{{ route('admin.fichas.index') }}" class="admin-nav-link {{ request()->routeIs('admin.fichas.index') ? 'is-active' : '' }}">
                        <span>Gestión de Fichas</span>
                    </a>
                    <a href="{{ route('admin.reserva.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reserva.*') ? 'is-active' : '' }}">
                        <span>Reserva Interna</span>
                    </a>
                    <a href="{{ route('admin.consulta.index') }}" class="admin-nav-link {{ request()->routeIs('admin.consulta.*') ? 'is-active' : '' }}">
                        <span>Consulta de Ficha</span>
                    </a>
                    <a href="{{ route('admin.fichas.reportes') }}" class="admin-nav-link {{ request()->routeIs('admin.fichas.reportes') ? 'is-active' : '' }}">
                        <span>Reportes y Métricas</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-2.5 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-arena-400">
                    Parametrización
                </p>
                <div class="space-y-1">
                    <a href="{{ route('admin.servicios.index') }}" class="admin-nav-link {{ request()->routeIs('admin.servicios.*') ? 'is-active' : '' }}">
                        <span>Servicios y Trámites</span>
                    </a>
                    <a href="{{ route('admin.requisitos.index') }}" class="admin-nav-link {{ request()->routeIs('admin.requisitos.*') ? 'is-active' : '' }}">
                        <span>Requisitos</span>
                    </a>
                    <a href="{{ route('admin.workday_rules.index') }}" class="admin-nav-link {{ request()->routeIs('admin.workday_rules.*') ? 'is-active' : '' }}">
                        <span>Capacidades y Horarios</span>
                    </a>
                    <a href="{{ route('admin.calendario.view') }}" class="admin-nav-link {{ request()->routeIs('admin.calendario.*') ? 'is-active' : '' }}">
                        <span>Calendario y Bloqueos</span>
                    </a>
                    <a href="{{ route('admin.prioridades.index') }}" class="admin-nav-link {{ request()->routeIs('admin.prioridades.*') ? 'is-active' : '' }}">
                        <span>Prioridades de Atención</span>
                    </a>
                    <a href="{{ route('admin.configuracion.index') }}" class="admin-nav-link {{ request()->routeIs('admin.configuracion.*') ? 'is-active' : '' }}">
                        <span>Sucursal y Config. Global</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-2.5 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-arena-400">
                    Seguridad y Control
                </p>
                <div class="space-y-1">
                    <a href="{{ route('admin.usuarios.index') }}" class="admin-nav-link {{ request()->routeIs('admin.usuarios.*') ? 'is-active' : '' }}">
                        <span>Usuarios y Roles</span>
                    </a>
                    <a href="{{ route('admin.otp_auditoria.index') }}" class="admin-nav-link {{ request()->routeIs('admin.otp_auditoria.*') ? 'is-active' : '' }}">
                        <span>Auditoría OTP</span>
                    </a>
                </div>
            </div>
        </nav>

        {{-- Pie de barra lateral con acceso al portal público --}}
        <div class="p-3 border-t border-white/10 bg-institucional-header space-y-2">
            <a
                href="{{ route('reserva.index') }}"
                class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-white/5 text-arena-200 hover:bg-white/10 border border-arena-400/30 transition"
            >
                Ver Portal Ciudadano
            </a>
        </div>
    </aside>

    {{-- Contenedor principal a la derecha de la barra lateral --}}
    <div class="lg:pl-64 min-h-screen flex flex-col">
        {{-- Barra superior responsiva --}}
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-sm">
            <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        data-sidebar-toggle
                        class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg text-slate-700 hover:bg-slate-100 border border-slate-200 focus:outline-none focus:ring-2 focus:ring-salvia-500"
                        aria-label="Abrir menú"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">
                            @yield('title', 'Panel de Administración')
                        </h1>
                        <p class="hidden sm:block text-xs text-slate-500 truncate">
                            Consejo de la Magistratura · Distrito {{ $distritoNombre }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    @auth
                        <a
                            href="{{ route('profile.edit') }}"
                            class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-salvia-50 border border-salvia-200 text-xs text-slate-700 hover:bg-salvia-100 transition"
                            title="Editar perfil"
                        >
                            <span class="font-semibold text-slate-900">{{ $authUser->name }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-salvia-600 text-white text-[10px] font-bold uppercase">{{ $rolNombre }}</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center px-3 py-2 rounded-lg text-xs font-semibold bg-red-50 text-red-700 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 transition"
                            >
                                Cerrar sesión
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </header>

        {{-- Área de trabajo clara para máxima legibilidad --}}
        <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @yield('content')
        </main>

        <footer class="bg-white border-t border-slate-200 mt-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                <span><strong class="text-slate-700">Consejo de la Magistratura</strong> · Panel Administrativo</span>
                <span>Distrito {{ $distritoNombre }} · {{ $sucursalNombre }}</span>
            </div>
        </footer>
    </div>

    @include('sweetalert::alert')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
