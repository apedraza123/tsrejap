@extends('layouts.admin')

@section('content')
  <h2 class="text-lg font-bold mt-10">Calendario de días bloqueados</h2>
  <div id="admin-calendar-container" class="mt-4">
    <div id="calendar"></div>
  </div>
@endsection

@section('scripts')
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    const RUTA_OVERRIDE = "{{ route('admin.calendario.override') }}";
    const CSRF = "{{ csrf_token() }}";

    let fechasBloqueadas     = @json($fechasBloqueadas);
    let fechasDesbloqueadas  = @json($fechasDesbloqueadas);
    let feriados             = @json($feriados);
    const diasBloqueadosSemana = @json($diasBloqueadosSemana);

    function esFeriado(fechaISO) {
      const md = fechaISO.slice(5);
      return feriados.includes(md) || feriados.includes(fechaISO);
    }

    // AÑADIDO: Ahora recibe el parámetro "motivo"
    async function overrideFecha(fecha, accion, set = false, motivo = null) {
      const res = await fetch(RUTA_OVERRIDE, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF
        },
        body: JSON.stringify({ fecha, accion, set, motivo }) 
      });
      return res.json();
    }

 function getCalendarEvents(start, end) {
  let events = [];

  let curr = new Date(start);
  while (curr <= end) {
    const iso = curr.toISOString().slice(0,10);
    const day = curr.getDay();

    if (fechasBloqueadas.hasOwnProperty(iso)) {
      // ¡CAMBIO AQUÍ! Mostramos el motivo en lugar de un texto genérico
      events.push({ 
          title: fechasBloqueadas[iso] || 'Bloqueado', 
          start: iso, 
          display: 'background', 
          color: '#f87171' 
      });
    }
    else if (fechasDesbloqueadas.includes(iso)) {
      events.push({ title: 'Desbloqueado', start: iso, display: 'background', color: '#2563eb' });
    }
    else if (esFeriado(iso)) {
      events.push({ title: 'Feriado', start: iso, display: 'background', color: '#f59e42' });
    }
    else if (diasBloqueadosSemana.includes(day)) {
      events.push({ title: 'Bloqueado por horario', start: iso, display: 'background', color: '#d1d5db' });
    }

    curr.setDate(curr.getDate() + 1);
  }

  return events;
}

    document.addEventListener('DOMContentLoaded', function() {
      const calendarEl = document.getElementById('calendar');
      const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'es',
        selectable: true,
        events: function(info, successCallback, failureCallback) {
          successCallback(getCalendarEvents(info.start, info.end));
        },
        dateClick: function(info) {
          const fecha = info.dateStr;
          const day   = info.date.getDay();

          // Feriado (naranja)
          if (esFeriado(fecha)) {
  const desbloqueado = fechasDesbloqueadas.includes(fecha);

  if (desbloqueado) {
    Swal.fire({
      title: `Día ${fecha} (feriado)`,
      text: "Este feriado está desbloqueado. ¿Bloquearlo de nuevo?",
      input: 'text',
      inputPlaceholder: 'Motivo (Ej: Mantenimiento)',
      showCancelButton: true,
      confirmButtonText: 'Bloquear',
      cancelButtonText: 'Cancelar',
      icon: 'question'
    }).then(async (r) => {
      if (!r.isConfirmed) return;

      const motivo = r.value || 'Feriado';
      const data = await overrideFecha(fecha, 'bloqueo', false, motivo);

      if (data.status === 'ok' || data.status === 'no_change') {
        const i = fechasDesbloqueadas.indexOf(fecha);
        if (i > -1) fechasDesbloqueadas.splice(i,1);

        // LÍNEA QUE TE FALTABA
        fechasBloqueadas[fecha] = motivo;

        Swal.fire({ icon: 'success', title: 'Listo', timer: 900, showConfirmButton: false });
        calendar.refetchEvents();
      }
    });

  } else {
    Swal.fire({
      title: `Día ${fecha} (feriado)`,
      text: "Este día es feriado. ¿Desbloquear por excepción?",
      showCancelButton: true,
      confirmButtonText: 'Desbloquear',
      cancelButtonText: 'Cancelar',
      icon: 'question'
    }).then(async (r) => {
      if (!r.isConfirmed) return;

      const data = await overrideFecha(fecha, 'desbloqueo');

      if (data.status === 'ok' || data.status === 'no_change') {
        if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);

        //
        delete fechasBloqueadas[fecha];

        Swal.fire({ icon: 'success', title: 'Listo', timer: 900, showConfirmButton: false });
        calendar.refetchEvents();
      }
    });
  }

  return;
}

          // Día bloqueado manual (rojo) -> Desbloquear
          if (fechasBloqueadas.hasOwnProperty(fecha)) {
            Swal.fire({
              title: `Día ${fecha}`,
              text: "Está bloqueado por excepción. ¿Desbloquear?",
              showCancelButton: true,
              confirmButtonText: 'Desbloquear',
              cancelButtonText: 'Cancelar',
              icon: 'question'
            }).then(async (r) => {
              if (!r.isConfirmed) return;
              const data = await overrideFecha(fecha, 'desbloqueo');
              if (data.status === 'ok' || data.status === 'no_change') {
                delete fechasBloqueadas[fecha];
                if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);
                Swal.fire({ icon: 'success', title: 'Desbloqueado', timer: 900, showConfirmButton: false });
                calendar.refetchEvents();
              }
            });
            return;
          }

          // Día desbloqueado manual (azul) -> Volver a Bloquear
          if (fechasDesbloqueadas.includes(fecha)) {
            Swal.fire({
              title: `Día ${fecha}`,
              text: "Está desbloqueado por excepción. ¿Bloquearlo de nuevo?",
              input: 'text',
              inputPlaceholder: 'Motivo del bloqueo (opcional)',
              showCancelButton: true,
              confirmButtonText: 'Bloquear',
              cancelButtonText: 'Cancelar',
              icon: 'question'
            }).then(async (r) => {
              if (!r.isConfirmed) return;
              const motivo = r.value || 'Día bloqueado';
              const data = await overrideFecha(fecha, 'bloqueo', false, motivo);
              if (data.status === 'ok' || data.status === 'no_change') {
                const i = fechasDesbloqueadas.indexOf(fecha);
                if (i > -1) fechasDesbloqueadas.splice(i,1);
                fechasBloqueadas[fecha] = motivo || 'Bloqueado';
                Swal.fire({ icon: 'success', title: 'Bloqueado', timer: 900, showConfirmButton: false });
                calendar.refetchEvents();
              }
            });
            return;
          }

          // Sábado/Domingo (bloqueados por defecto) -> Desbloquear
          if (diasBloqueadosSemana.includes(day)) {
            Swal.fire({
              title: `Día ${fecha}`,
              text: "Bloqueado por horario. ¿Desbloquear por excepción?",
              showCancelButton: true,
              confirmButtonText: 'Desbloquear',
              cancelButtonText: 'Cancelar',
              icon: 'question'
            }).then(async (r) => {
              if (!r.isConfirmed) return;
              const data = await overrideFecha(fecha, 'desbloqueo');
              if (data.status === 'ok' || data.status === 'no_change') {
                if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);
                Swal.fire({ icon: 'success', title: 'Desbloqueado por excepción', timer: 900, showConfirmButton: false });
                calendar.refetchEvents();
              }
            });
            return;
          }

          // Día libre normal -> CAJA DE TEXTO PARA EL MOTIVO
          Swal.fire({
            title: `Día ${fecha}`,
            text: "¿Bloquear este día?",
            input: 'text',
            inputPlaceholder: 'Motivo (Ej: Mantenimiento de computadoras)',
            showCancelButton: true,
            confirmButtonText: 'Bloquear',
            cancelButtonText: 'Cancelar',
            icon: 'question'
          }).then(async (r) => {
            if (!r.isConfirmed) return;
            const motivo = r.value || 'Día deshabilitado por administración'; // Si no escribe nada, guarda esto
            const data = await overrideFecha(fecha, 'bloqueo', false, motivo);
            if (data.status === 'ok' || data.status === 'no_change') {
              fechasBloqueadas[fecha] = motivo || 'Bloqueado';
              Swal.fire({ icon: 'success', title: 'Bloqueado', timer: 900, showConfirmButton: false });
              calendar.refetchEvents();
            }
          });
        }
      });

      calendar.render();
    });
  </script>
@endsection