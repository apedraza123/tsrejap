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
    <body>
    @include('components.navbar')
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
    
    <!--control del calendario-->
    
    

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div id="admin-calendar-container">
        <h2 class="text-lg font-bold mt-10">Calendario de días bloqueados</h2>
        
        <div id="calendar">

<script>
    // Días bloqueados por excepción (rojo)
    let fechasBloqueadas = @json($diasBloqueados->pluck('fecha'));
    // Días desbloqueados por excepción (azul fuerte)
    let fechasDesbloqueadas = @json($diasDesbloqueados->pluck('fecha'));
    // Días de semana bloqueados por horario (0=domingo, 6=sábado)
    const diasBloqueadosSemana = @json($diasBloqueadosSemana);

    // Para mostrar los eventos de colores en el calendario
    function getCalendarEvents(start, end) {
        let events = [];
        // Bloqueados por excepción
        fechasBloqueadas.forEach(f => {
            events.push({ title: 'Bloqueado', start: f, display: 'background', color: '#f87171' });
        });
        // Desbloqueados por excepción
        fechasDesbloqueadas.forEach(f => {
            events.push({ title: 'Desbloqueado', start: f, display: 'background', color: '#2563eb' });
        });
        // Bloqueados por horario (gris)
        let curr = new Date(start);
        while (curr <= end) {
            let day = curr.getDay();
            let fechaISO = curr.toISOString().slice(0,10);
            if (diasBloqueadosSemana.includes(day) && !fechasDesbloqueadas.includes(fechaISO)) {
                events.push({ title: 'Bloqueado por horario', start: fechaISO, display: 'background', color: '#d1d5db' });
            }
            curr.setDate(curr.getDate() + 1);
        }
        return events;
    }

    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'es',
            selectable: true,
            selectMirror: true,
            events: function(info, successCallback, failureCallback) {
                let events = getCalendarEvents(info.start, info.end);
                successCallback(events);
            },
            dateClick: function(info) {
                let fecha = info.dateStr;
                let day = info.date.getDay();

                // 1. Día bloqueado por excepción (rojo)
                if (fechasBloqueadas.includes(fecha)) {
                    Swal.fire({
                        title: `Día ${fecha}`,
                        text: "Este día está bloqueado por excepción. ¿Quieres desbloquearlo?",
                        showCancelButton: true,
                        confirmButtonText: 'Desbloquear',
                        cancelButtonText: 'Cancelar',
                        icon: 'question'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            axios.post('/admin/dias-bloqueados/desbloquear', { fecha: fecha })
                                .then(() => {
                                    // Quitar la fecha del array (sin reload)
                                    const idx = fechasBloqueadas.indexOf(fecha);
                                    if (idx > -1) fechasBloqueadas.splice(idx, 1);
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Éxito',
                                        text: 'Día desbloqueado',
                                        timer: 1000,
                                        showConfirmButton: false,
                                    });
                                    calendar.refetchEvents();
                                });
                        }
                    });
                    return;
                }

                // 2. Día bloqueado por horario (sábado/domingo) pero NO está desbloqueado por excepción
                if (diasBloqueadosSemana.includes(day) && !fechasDesbloqueadas.includes(fecha)) {
                    Swal.fire({
                        title: `Día ${fecha}`,
                        text: "Este día está bloqueado por horario. ¿Quieres desbloquearlo por excepción?",
                        showCancelButton: true,
                        confirmButtonText: 'Desbloquear',
                        cancelButtonText: 'Cancelar',
                        icon: 'question'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            axios.post('/admin/dias-desbloqueados', { fecha: fecha })
                                .then(() => {
                                    // Agregar al array de desbloqueados
                                    if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Éxito',
                                        text: 'Día desbloqueado por excepción',
                                        timer: 1000,
                                        showConfirmButton: false,
                                    });
                                    calendar.refetchEvents();
                                });
                        }
                    });
                    return;
                }

                // 3. Día desbloqueado por excepción (azul fuerte)
                if (fechasDesbloqueadas.includes(fecha)) {
                    Swal.fire({
                        title: `Día ${fecha}`,
                        text: "Este día está desbloqueado por excepción. ¿Quieres volver a bloquearlo por horario?",
                        showCancelButton: true,
                        confirmButtonText: 'Bloquear',
                        cancelButtonText: 'Cancelar',
                        icon: 'question'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            axios.post('/admin/dias-desbloqueados/desbloquear', { fecha: fecha })
                                .then(() => {
                                    // Quitar del array de desbloqueados
                                    const idx = fechasDesbloqueadas.indexOf(fecha);
                                    if (idx > -1) fechasDesbloqueadas.splice(idx, 1);
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Éxito',
                                        text: 'Día bloqueado nuevamente por horario',
                                        timer: 1000,
                                        showConfirmButton: false,
                                    });
                                    calendar.refetchEvents();
                                });
                        }
                    });
                    return;
                }

                // 4. Día libre (no bloqueado ni por excepción ni por horario)
                Swal.fire({
                    title: `Día ${fecha}`,
                    text: "¿Quieres bloquear este día?",
                    showCancelButton: true,
                    confirmButtonText: 'Bloquear',
                    cancelButtonText: 'Cancelar',
                    icon: 'question'
                }).then((result) => {
                    if (result.isConfirmed) {
                        axios.post('/admin/dias-bloqueados', { fecha: fecha })
                            .then(() => {
                                // Agregar al array de bloqueados
                                if (!fechasBloqueadas.includes(fecha)) fechasBloqueadas.push(fecha);
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Éxito',
                                    text: 'Día bloqueado',
                                    timer: 1000,
                                    showConfirmButton: false,
                                });
                                calendar.refetchEvents();
                            });
                    }
                });
            }
        });

        calendar.render();
    });
</script>
        </div>
    </div>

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