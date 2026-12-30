// resources/js/adminFichas.js
// Edición de estado y exportación CSV/PDF en listado de fichas (sin innerHTML inseguro)

document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("admin-fichas-config");
    if (!root) return;

    let ESTADOS_ALL = {};
    try {
        ESTADOS_ALL = JSON.parse(root.dataset.estados || "{}");
    } catch {
        ESTADOS_ALL = {};
    }

    const OPERADOR_MODE = root.dataset.operadorMode === "1";
    const URL_CSV = root.dataset.urlCsv || "";
    const URL_PDF = root.dataset.urlPdf || "";
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    function norm(s) {
        return (s || "").toString().trim().toLowerCase();
    }

    function idByName(name) {
        const target = norm(name);
        for (const [id, nombre] of Object.entries(ESTADOS_ALL)) {
            if (norm(nombre) === target) return String(id);
        }
        return null;
    }

    const ID_PENDIENTE = idByName("Pendiente");
    const ID_REVISION = idByName("Revisión") || idByName("Revision");
    const ID_ATENDIDO = idByName("Atendido");
    const ID_CANCELADO = idByName("Cancelado");

    function badgeClassFrom(nombre) {
        const n = norm(nombre);
        if (n === "atendido") return "atendido";
        if (n === "pendiente") return "pendiente";
        if (n === "revision" || n === "revisión") return "revision";
        if (n === "observado") return "observado";
        if (n === "cancelado") return "cancelado";
        return "pendiente";
    }

    function allowedTransitions(fromId) {
        const f = String(fromId);
        if (f === String(ID_ATENDIDO) || f === String(ID_CANCELADO)) return [];
        if (f === String(ID_PENDIENTE) || f === String(ID_REVISION)) {
            return [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
        }
        return [];
    }

    function buildEditStateModal(datos) {
        const wrapper = document.createElement("div");

        const card = document.createElement("div");
        card.className = "sw-card";

        const rows = [
            ["Ficha:", datos.numFicha || "—"],
            ["Ciudadano:", datos.persona || "—"],
            ["Documento:", datos.ci || "—"],
            ["Fecha:", datos.fecha || "—"],
        ];

        rows.forEach(([label, val]) => {
            const p = document.createElement("p");
            p.className = "sw-row";
            const b = document.createElement("strong");
            b.textContent = `${label} `;
            const s = document.createElement("span");
            s.textContent = val;
            p.appendChild(b);
            p.appendChild(s);
            card.appendChild(p);
        });

        wrapper.appendChild(card);

        let selectEl = null;

        if (!OPERADOR_MODE) {
            const fieldWrap = document.createElement("div");
            fieldWrap.className = "sw-field-wrap";
            const lbl = document.createElement("label");
            lbl.className = "sw-field-label";
            lbl.setAttribute("for", "swEstado");
            lbl.textContent = "Seleccionar nuevo estado:";

            selectEl = document.createElement("select");
            selectEl.id = "swEstado";
            selectEl.className = "sw-select";

            for (const [id, nombre] of Object.entries(ESTADOS_ALL)) {
                const opt = document.createElement("option");
                opt.value = String(id);
                opt.textContent = String(nombre);
                if (String(id) === String(datos.estadoId)) {
                    opt.selected = true;
                }
                selectEl.appendChild(opt);
            }

            fieldWrap.appendChild(lbl);
            fieldWrap.appendChild(selectEl);
            wrapper.appendChild(fieldWrap);
        } else {
            const allowed = allowedTransitions(datos.estadoId);
            if (!allowed.length) {
                const msg = document.createElement("div");
                msg.className = "sw-finalizada-msg";
                msg.textContent = "Ficha finalizada. No se permite cambiar el estado.";
                wrapper.appendChild(msg);
            } else {
                const fieldWrap = document.createElement("div");
                fieldWrap.className = "sw-field-wrap";
                const lbl = document.createElement("label");
                lbl.className = "sw-field-label";
                lbl.setAttribute("for", "swEstado");
                lbl.textContent = "Seleccionar resultado:";

                selectEl = document.createElement("select");
                selectEl.id = "swEstado";
                selectEl.className = "sw-select";

                const ordered = [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
                ordered.forEach((id) => {
                    if (allowed.includes(String(id)) && String(id) !== String(datos.estadoId)) {
                        const opt = document.createElement("option");
                        opt.value = String(id);
                        opt.textContent = ESTADOS_ALL[id] || String(id);
                        selectEl.appendChild(opt);
                    }
                });

                fieldWrap.appendChild(lbl);
                fieldWrap.appendChild(selectEl);
                wrapper.appendChild(fieldWrap);
            }
        }

        return { node: wrapper, selectEl };
    }

    document.addEventListener("click", async (ev) => {
        const btn = ev.target.closest(".btn-ver");
        if (!btn || !window.Swal) return;
        ev.preventDefault();

        const datos = {
            url: btn.dataset.url || "",
            numFicha: btn.dataset.numFicha || "",
            persona: btn.dataset.persona || "",
            fecha: btn.dataset.fecha || "",
            ci: btn.dataset.ci || "",
            estadoId: btn.dataset.estadoId || "",
        };

        const { node, selectEl } = buildEditStateModal(datos);

        const result = await window.Swal.fire({
            titleText: "Actualizar Estado de Ficha",
            html: node,
            focusConfirm: false,
            showCancelButton: true,
            showConfirmButton: Boolean(selectEl),
            confirmButtonText: "Guardar",
            cancelButtonText: "Cancelar",
            confirmButtonColor: "#458353",
            preConfirm: () => (selectEl ? selectEl.value : null),
        });

        const nuevoEstado = result.value;
        if (!result.isConfirmed || !nuevoEstado) return;

        try {
            const res = await fetch(datos.url, {
                method: "PUT",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ estado_id: nuevoEstado }),
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || "No se pudo actualizar el estado.");
            }

            const row = btn.closest("tr");
            const badge = row?.querySelector(".badge-estado");
            const cellAtendidoPor = row?.querySelector(".cell-atendido-por");

            if (badge) {
                badge.textContent = data.estado || "";
                badge.className = `badge-estado ${data.badge_class || badgeClassFrom(data.estado)}`;
            }

            btn.dataset.estadoId = String(data.estado_id || nuevoEstado);

            if (cellAtendidoPor) {
                cellAtendidoPor.textContent = data.atendido_por || "—";
            }

            window.Swal.fire({
                icon: "success",
                titleText: "Estado actualizado",
                timer: 1100,
                showConfirmButton: false,
            });
        } catch (err) {
            window.Swal.fire({
                icon: "error",
                titleText: "Error",
                text: err?.message || "Ocurrió un inconveniente al guardar.",
                confirmButtonColor: "#458353",
            });
        }
    });

    // Exportaciones CSV / PDF respetando filtros activos
    function ejecutarExportacion(tipo) {
        const params = new URLSearchParams({
            fecha_desde: document.querySelector('input[name="fecha_desde"]')?.value || "",
            fecha_hasta: document.querySelector('input[name="fecha_hasta"]')?.value || "",
            estado_id: document.querySelector('select[name="estado_id"]')?.value || "",
            servicio_id: document.querySelector('select[name="servicio_id"]')?.value || "",
            tipo_persona: document.querySelector('select[name="tipo_persona"]')?.value || "",
            ci: document.querySelector('input[name="ci"]')?.value || "",
            verify_code: document.querySelector('input[name="verify_code"]')?.value || "",
            atendido_por: document.querySelector('select[name="atendido_por"]')?.value || "",
        });

        const baseUrl = tipo === "csv" ? URL_CSV : URL_PDF;
        if (!baseUrl) return;

        window.location.href = `${baseUrl}?${params.toString()}`;
    }

    document.getElementById("btnExportarCsv")?.addEventListener("click", (e) => {
        e.preventDefault();
        ejecutarExportacion("csv");
    });

    document.getElementById("btnExportarPdf")?.addEventListener("click", (e) => {
        e.preventDefault();
        ejecutarExportacion("pdf");
    });
});
