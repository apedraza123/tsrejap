<!DOCTYPE html>
<html lang="es">
    <head>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title') - Consejo de la Magistratura</title>

        <!-- Flatpickr CSS -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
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
        <a href="{{ route('admin.reserva.index') }}"
           class="{{ Route::is('admin.reserva.*') ? 'active' : '' }}">
          RESERVA
        </a>

        <a href="{{ route('admin.consulta.index') }}"
           class="{{ Route::is('admin.consulta.*') ? 'active' : '' }}">
          CONSULTA
        </a>

        <a href="{{ route('admin.fichas.reportes') }}"
           class="{{ Route::is('admin.fichas.reportes') ? 'active' : '' }}">
          REPORTE
        </a>

        <a href="{{ route('admin.configuracion.index') }}"
           class="{{ Route::is('admin.configuracion.*') ? 'active' : '' }}"
           title="Configuración General del Sistema">
          CONFIGURACIÓN
        </a>

        <!-- === NUEVO ENLACE: CONFIGURACIÓN SMTP === -->
        <a href="{{ route('admin.mail.index') }}"
           class="{{ Route::is('admin.mail.*') ? 'active' : '' }}"
           title="Configuración de Servidor de Correo SMTP">
          SMTP
        </a>
      </div>

     <div class="menu-right">
        @auth
          @php
              $user = Auth::user();
              $rolRaw = method_exists($user, 'getRoleNames') ? ($user->getRoleNames()->first() ?? '') : '';
              if (!$rolRaw && isset($user->role)) { $rolRaw = $user->role; }
              $rolMap = ['admin'=>'Administrador','administrator'=>'Administrador','administrador'=>'Administrador','operador'=>'Operador','operator'=>'Operador'];
              $rolBonito = $rolMap[strtolower($rolRaw)] ?? ($rolRaw ?: 'Usuario');
          @endphp
          <span class="user-text"><strong>{{ $user->name }}</strong> ({{ $rolBonito }})</span>
        @endauth

        <div class="menu-logout">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Cerrar sesión</button>
            </form>
        </div>
      </div>
    </nav>
    
    <main>
        <div class="admin-toolbar">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Volver al dashboard</a>
        </div>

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

    <!-- Flatpickr JS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    @yield('scripts') 
    @stack('scripts')
    </body>
</html>