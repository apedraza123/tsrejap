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
  <!-- Banner -->
  <div class="top-banner">
    <img src="{{ asset('img/menu123.png') }}" alt="Consejo de la Magistratura">
  </div>

  <!-- Menú -->
  <nav class="main-menu">
    <div class="menu-links">
      {{-- Corrige el "active": la ruta es /reserva, no "/" --}}
      <a href="{{ route('reserva.index') }}" class="{{ request()->routeIs('reserva.index') ? 'active' : '' }}">
        RESERVA
      </a>
      <a href="{{ route('consulta.index') }}" class="{{ request()->routeIs('consulta.index') ? 'active' : '' }}">
        CONSULTA
      </a>
      <a href="#acerca">ACERCA DE</a>
    </div>

    {{-- 🔽 Bloque nuevo: si está autenticado, muestra nombre/rol, botón "Panel" y "Cerrar sesión" --}}
    <div class="menu-right">
      @auth
        @php
          $user = Auth::user();
          // Si usas Spatie:
          $rolRaw = method_exists($user, 'getRoleNames') ? ($user->getRoleNames()->first() ?? '') : '';
          if (!$rolRaw && isset($user->role)) { $rolRaw = $user->role; } // fallback si guardas role manual
          $rolMap = [
            'admin' => 'Administrador', 'administrator' => 'Administrador', 'administrador' => 'Administrador',
            'operador' => 'Operador', 'operator' => 'Operador'
          ];
          $rolBonito = $rolMap[strtolower($rolRaw)] ?? ($rolRaw ?: 'Usuario');

          $isAdmin    = strcasecmp($rolBonito, 'Administrador') === 0;
          $isOperador = strcasecmp($rolBonito, 'Operador') === 0;
        @endphp

        <span class="user-text"><strong>{{ $user->name }}</strong> ({{ $rolBonito }})</span>

        {{-- Enlace rápido a su panel según rol --}}
        @if($isAdmin)
          <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary" style="margin-left:10px;">Ir al panel</a>
        @elseif($isOperador)
          <a href="{{ route('dashboard.operador') }}" class="btn btn-secondary" style="margin-left:10px;">Ir al panel</a>
        @endif

        {{-- Cerrar sesión --}}
        <div class="menu-logout" style="margin-left:10px;">
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">Cerrar sesión</button>
          </form>
        </div>
      @endauth

      @guest
      <!--  <a href="{{ route('login') }}" class="btn btn-secondary">Iniciar sesión</a>-->
      @endguest
    </div>
  </nav>

  <main>
    @yield('content')
  </main>

  <!-- Footer -->
  <footer>
    <div class="footer-content">
      <strong>Información</strong>
      <a href="#">Contacto</a>
      <a href="#">Acerca de</a>
    </div>
  </footer>

  @include('sweetalert::alert')

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  @yield('scripts')
</body>
</html>
