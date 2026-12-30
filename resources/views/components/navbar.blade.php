<nav class="main-menu">
    <div class="menu-links">
        <a href="{{ route('reserva.index') }}" class="{{ request()->routeIs('reserva.*') ? 'active' : '' }}">RESERVA</a>
        <a href="{{ route('consulta.index') }}" class="{{ request()->routeIs('consulta.*') ? 'active' : '' }}">CONSULTA</a>
    </div>

    @auth
        <div class="menu-logout">
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="btn-logout">Cerrar sesión</button>
            </form>
        </div>
    @endauth
</nav>
