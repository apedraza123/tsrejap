// resources/js/adminCalendario.js
// Gestión interactiva FullCalendar de Bloqueos, Feriados y Habilitaciones (sin JS inline)

document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("admin-calendario-root");
    const calendarEl = document.getElementById("calendar");
    if (!root || !calendarEl || !window.FullCalendar) return;

    const RUTA_OVERRIDE = root.dataset.urlOverride || "";
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    let fechasBloqueadas = {};
    let fechasDesbloqueadas = [];
    let feriados = [];
    let diasBloqueadosSemana = [0, 6];

    try {
        fechasBloqueadas = JSON.parse(root.dataset.fechasBloqueadas || "{}") || {};
    } catch {
        fechasBloqueadas = {};
    }

    try {
        fechasDesbloqueadas = JSON.parse(root.dataset.fechasDesbloqueadas || "[]") || [];
    } catch {
        fechasDesbloqueadas = [];
    }

    try {
        feriados = JSON.parse(root.dataset.feriados || "[]") || [];
    } catch {
        feriados = [];
    }

    try {
        diasBloqueadosSemana = JSON.parse(root.dataset.diasBloqueadosSemana || "[0,6]") || [0, 6];
    } catch {
        diasBloqueadosSemana = [0, 6];
    }

    function esFeriado(fechaISO) {
        const md = fechaISO.slice(5);
        return feriados.includes(md) || feriados.includes(fechaISO);
    }

    async function overrideFecha(fecha, accion, set = false, motivo = null) {
        const res = await fetch(RUTA_OVERRIDE, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": CSRF,
            },
            body: JSON.stringify({ fecha, accion, set, motivo }),
        });
        return res.json();
    }

    function getCalendarEvents(start, end) {
        const events = [];
        const curr = new Date(start);

        while (curr <= end) {
            const iso = curr.toISOString().slice(0, 10);
            const day = curr.getDay();

            if (Object.prototype.hasOwnProperty.call(fechasBloqueadas, iso)) {
                events.push({
                    title: fechasBloqueadas[iso] || "Bloqueado",
                    start: iso,
                    display: "background",
                    color: "#FCA5A5",
                });
            } else if (fechasDesbloqueadas.includes(iso)) {
                events.push({
                    title: "Habilitado",
                    start: iso,
                    display: "background",
                    color: "#9BC8A5",
                });
            } else if (esFeriado(iso)) {
                events.push({
                    title: "Feriado",
                    start: iso,
                    display: "background",
                    color: "#FCD34D",
                });
            } else if (diasBloqueadosSemana.includes(day)) {
                events.push({
                    title: "Cerrado semanal",
                    start: iso,
                    display: "background",
                    color: "#E2E8F0",
                });
            }

            curr.setDate(curr.getDate() + 1);
        }

        return events;
    }

    const calendar = new window.FullCalendar.Calendar(calendarEl, {
        initialView: "dayGridMonth",
        locale: "es",
        selectable: true,
        height: "auto",
        events: (info, successCallback) => {
            successCallback(getCalendarEvents(info.start, info.end));
        },
        dateClick: async (info) => {
            if (!window.Swal) return;
            const fecha = info.dateStr;
            const day = info.date.getDay();

            // 1. Feriado
            if (esFeriado(fecha)) {
                const desbloqueado = fechasDesbloqueadas.includes(fecha);
                if (desbloqueado) {
                    const r = await window.Swal.fire({
                        titleText: `Fecha ${fecha} (Feriado)`,
                        text: "Este feriado se encuentra habilitado por excepción. ¿Desea volver a bloquearlo?",
                        input: "text",
                        inputPlaceholder: "Motivo del bloqueo",
                        showCancelButton: true,
                        confirmButtonText: "Bloquear",
                        cancelButtonText: "Cancelar",
                        confirmButtonColor: "#458353",
                    });
                    if (!r.isConfirmed) return;
                    const motivo = r.value || "Feriado";
                    const data = await overrideFecha(fecha, "bloqueo", false, motivo);
                    if (data.status === "ok" || data.status === "no_change") {
                        fechasDesbloqueadas = fechasDesbloqueadas.filter((d) => d !== fecha);
                        fechasBloqueadas[fecha] = motivo;
                        calendar.refetchEvents();
                    }
                } else {
                    const r = await window.Swal.fire({
                        titleText: `Fecha ${fecha} (Feriado)`,
                        text: "¿Desea habilitar este feriado por excepción?",
                        showCancelButton: true,
                        confirmButtonText: "Habilitar",
                        cancelButtonText: "Cancelar",
                        confirmButtonColor: "#458353",
                    });
                    if (!r.isConfirmed) return;
                    const data = await overrideFecha(fecha, "desbloqueo");
                    if (data.status === "ok" || data.status === "no_change") {
                        if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);
                        delete fechasBloqueadas[fecha];
                        calendar.refetchEvents();
                    }
                }
                return;
            }

            // 2. Bloqueado manual -> Habilitar
            if (Object.prototype.hasOwnProperty.call(fechasBloqueadas, fecha)) {
                const r = await window.Swal.fire({
                    titleText: `Fecha ${fecha}`,
                    text: `Bloqueado (${fechasBloqueadas[fecha]}). ¿Desea habilitar la atención en esta fecha?`,
                    showCancelButton: true,
                    confirmButtonText: "Habilitar",
                    cancelButtonText: "Cancelar",
                    confirmButtonColor: "#458353",
                });
                if (!r.isConfirmed) return;
                const data = await overrideFecha(fecha, "desbloqueo");
                if (data.status === "ok" || data.status === "no_change") {
                    delete fechasBloqueadas[fecha];
                    if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);
                    calendar.refetchEvents();
                }
                return;
            }

            // 3. Habilitado manual -> Volver a bloquear
            if (fechasDesbloqueadas.includes(fecha)) {
                const r = await window.Swal.fire({
                    titleText: `Fecha ${fecha}`,
                    text: "Esta fecha está habilitada por excepción. ¿Desea bloquearla?",
                    input: "text",
                    inputPlaceholder: "Motivo del bloqueo",
                    showCancelButton: true,
                    confirmButtonText: "Bloquear",
                    cancelButtonText: "Cancelar",
                    confirmButtonColor: "#458353",
                });
                if (!r.isConfirmed) return;
                const motivo = r.value || "Día deshabilitado por administración";
                const data = await overrideFecha(fecha, "bloqueo", false, motivo);
                if (data.status === "ok" || data.status === "no_change") {
                    fechasDesbloqueadas = fechasDesbloqueadas.filter((d) => d !== fecha);
                    fechasBloqueadas[fecha] = motivo;
                    calendar.refetchEvents();
                }
                return;
            }

            // 4. Cerrado semanal (sábado/domingo) -> Habilitar por excepción
            if (diasBloqueadosSemana.includes(day)) {
                const r = await window.Swal.fire({
                    titleText: `Fecha ${fecha}`,
                    text: "Día no hábil según capacidad semanal. ¿Desea habilitarlo por excepción?",
                    showCancelButton: true,
                    confirmButtonText: "Habilitar",
                    cancelButtonText: "Cancelar",
                    confirmButtonColor: "#458353",
                });
                if (!r.isConfirmed) return;
                const data = await overrideFecha(fecha, "desbloqueo");
                if (data.status === "ok" || data.status === "no_change") {
                    if (!fechasDesbloqueadas.includes(fecha)) fechasDesbloqueadas.push(fecha);
                    calendar.refetchEvents();
                }
                return;
            }

            // 5. Día hábil abierto -> Bloquear
            const r = await window.Swal.fire({
                titleText: `Bloquear fecha ${fecha}`,
                text: "Ingrese el motivo del cierre administrativo:",
                input: "text",
                inputPlaceholder: "Ej: Mantenimiento / Asueto institucional",
                showCancelButton: true,
                confirmButtonText: "Bloquear",
                cancelButtonText: "Cancelar",
                confirmButtonColor: "#458353",
            });
            if (!r.isConfirmed) return;
            const motivo = r.value || "Día deshabilitado por administración";
            const data = await overrideFecha(fecha, "bloqueo", false, motivo);
            if (data.status === "ok" || data.status === "no_change") {
                fechasBloqueadas[fecha] = motivo;
                calendar.refetchEvents();
            }
        },
    });

    calendar.render();
});
