<!--<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit">Cerrar sesión</button>
    </form>
<h1>hola como estas</h1>-->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Consejo de la Magistratura</title>

    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Custom CSS and JS via Vite -->
    @vite(['resources/css/estilos.css', 'resources/js/app.js'])

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Banner -->
    <header>
        <div class="top-banner">
            <img src="{{ asset('img/menu123.jpg') }}" alt="Consejo de la Magistratura" />
        </div>
    </header>

    <!-- Menú de navegación -->
    <nav class="main-menu">
        <div class="menu-links">
            <a href="{{ route('reserva.index') }}" class="{{ request()->routeIs('reserva.index') ? 'active' : '' }}">RESERVA</a>
            <a href="{{ route('consulta.index') }}" class="{{ request()->routeIs('consulta.index') ? 'active' : '' }}">CONSULTA</a>
            <a href="#acerca">ACERCA DE</a>
        </div>
        @auth
        <div class="menu-logout">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Cerrar sesión</button>
            </form>
        </div>
        @endauth
    </nav>

    <!-- Contenido principal -->
   <main class="contenedor-principal">
        {{-- Título --}}
        <h2 class="titulo-seccion-tabla">Fechas registradas hoy</h2>

        {{-- Tabla de fichas --}}
        @if($fichas->isEmpty())
            <p class="mensaje-vacio">No hay fichas registradas hoy.</p>
        @else
            <div class="contenedor-tabla">
                <table class="tabla-fichas">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nombre Completo</th>
                            <th>CI</th>
                            <th>Fecha de reserva</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fichas as $ficha)
                        <tr>
                            <td>{{ $ficha->numero_ficha }}</td>
                            <td>
                                {{ $ficha->persona->nombre ?? '' }}
                                {{ $ficha->persona->apellido_paterno ?? '' }}
                                {{ $ficha->persona->apellido_materno ?? '' }}
                            </td>
                            <td>{{ $ficha->persona->ci ?? '' }}</td>
                            <td>{{ \Carbon\Carbon::parse($ficha->fecha_reserva)->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge-estado {{ $ficha->estado->nombre == 'Atendido' ? 'atendido' : 'pendiente' }}">
                                    {{ $ficha->estado->nombre ?? 'Sin datos' }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('fichas.edit', $ficha->id) }}" class="enlace-ver">Ver</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </main>

    <h2 class="text-lg font-bold mt-10">Calendario de días bloqueados</h2>

    <div id="calendar"></div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'es',
            selectable: true,
            dateClick: function(info) {
                let fecha = info.dateStr;

                axios.get(`/admin/dias-bloqueados/${fecha}/estado`)
                    .then(response => {
                        let bloqueado = response.data.bloqueado;

                        Swal.fire({
                            title: `Día ${fecha}`,
                            text: bloqueado ? "Este día está bloqueado" : "¿Quieres bloquearlo?",
                            showCancelButton: true,
                            confirmButtonText: bloqueado ? 'Desbloquear' : 'Bloquear',
                            cancelButtonText: 'Cancelar',
                            icon: 'question'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                let url = bloqueado ? '/admin/dias-bloqueados/desbloquear' : '/admin/dias-bloqueados';
                                axios.post(url, { fecha: fecha })
                                    .then(() => {
                                        Swal.fire('Éxito', bloqueado ? 'Día desbloqueado' : 'Día bloqueado', 'success');
                                        calendar.refetchEvents();
                                    });
                            }
                        });
                    });
            },
            events: '/admin/dias-bloqueados/listar',
            eventColor: 'red'
        });

        calendar.render();
    });
    </script>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <strong>Información</strong>
            <a href="#">Contacto</a>
            <a href="#">Acerca de</a>
        </div>
    </footer>

    @include('sweetalert::alert')

    <!-- Flatpickr JS y scripts adicionales -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    @yield('scripts')
</body>
</html>