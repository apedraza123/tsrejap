<!DOCTYPE html>
<html lang="es">
<head>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title') - Consejo de la Magistratura</title>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/css/estilos.css', 'resources/js/app.js'])
</head>
<body>
  <div class="top-banner">
    <img src="{{ asset('img/menu123.png') }}" alt="Consejo de la Magistratura">
  </div>

  <nav class="main-menu op-nav">
  <div class="menu-links">
    <a href="{{ route('reserva.index') }}"
       class="{{ request()->routeIs('reserva.*') ? 'active' : '' }}">RESERVA</a>

    <a href="{{ route('consulta.index') }}"
       class="{{ request()->routeIs('consulta.*') ? 'active' : '' }}">CONSULTA</a>

    <a href="{{ route('operador.fichas.reportes') }}"
       class="{{ request()->routeIs('operador.fichas.reportes') ? 'active' : '' }}">REPORTE</a>

    <a href="{{ route('operador.fichas.index') }}"
       class="{{ request()->routeIs('operador.fichas.index') ? 'active' : '' }}">FILTROS</a>
  </div>

    <div class="menu-right">
      @auth
        @php
          $user = Auth::user();

          $rolRaw = method_exists($user, 'getRoleNames')
            ? ($user->getRoleNames()->first() ?? '')
            : '';

          if (!$rolRaw && isset($user->role)) { $rolRaw = $user->role; }

          $rolMap = [
            'admin' => 'Administrador',
            'administrator' => 'Administrador',
            'administrador' => 'Administrador',
            'operador' => 'Operador',
            'operator' => 'Operador'
          ];

          $rolBonito = $rolMap[strtolower($rolRaw)] ?? ($rolRaw ?: 'Usuario');

          // ✅ Detecta operador de forma robusta
          $isOperador = strtolower($rolRaw) === 'operador'
            || strtolower($rolRaw) === 'operator'
            || $rolBonito === 'Operador';

          // ✅ Ruta/URL del panel del operador (si usas otra, cámbiala aquí)
          $panelUrl = url('/dashboard/operador');
        @endphp

        <span class="user-text">
          <strong>{{ $user->name }}</strong> ({{ $rolBonito }})
        </span>

        {{-- ✅ Ir al panel: visible en RESERVA/CONSULTA/REPORTE/FILTROS cuando sea Operador --}}
        @if($isOperador && request()->path() !== 'dashboard/operador')
          <a href="{{ $panelUrl }}" class="btn-ir-panel">Ir al panel</a>
        @endif
      @endauth

      <div class="menu-logout">
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="btn-logout">Cerrar sesión</button>
        </form>
      </div>
    </div> {{-- <-- cierre de menu-right --}}
  </nav>

  <main>
    @yield('content')
  </main>

  <footer>
    <div class="footer-content">
      <strong>Información</strong>
      <a href="#">Contacto</a>
      <a href="#">Acerca de</a>
    </div>
  </footer>

  @include('sweetalert::alert')

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

  {{-- AQUI el cambio clave --}}
  @stack('scripts')
</body>
</html>
