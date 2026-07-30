<nav>
    <a href="{{ route('reserva.index') }}">RESERVA</a>
    <a href="{{ route('consulta.index') }}">CONSULTA</a>
    <a href="#acerca">ACERCA DE</a>

    @auth
        @role('Administrador')
            <a href="{{ route('dashboard.admin') }}">Panel Administrador</a>
            <a href="{{ route('dashboard.admin.registros') }}">Registros del Día</a>
        @else
            <a href="{{ route('dashboard.operador') }}">Panel Operador</a>
        @endrole

        <form method="POST" action="{{ route('logout') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn-logout">Cerrar sesión</button>
        </form>
    @endauth
</nav>
