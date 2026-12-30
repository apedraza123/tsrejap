// resources/js/adminReserva.js
// Formulario de reserva interna asistida por Administración (sin innerHTML ni reglas hardcoded)

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("form-admin-reserva");
    if (!form) return;

    const apiFechasBase = (form.dataset.apiFechas || "/api/estado-fechas").replace(/\/+$/, "");
    const apiRequisitosBase = (form.dataset.apiRequisitos || "/api/servicios").replace(/\/+$/, "");

    const sucursalSelect = document.getElementById("adm_sucursal_id");
    const servicioSelect = document.getElementById("adm_servicio_id");
    const fechaInput = document.getElementById("adm_fecha");
    const cuposBadge = document.getElementById("adm-cupos-badge");
    const bloqueCodigo = document.getElementById("adm-bloque-codigo-externo");
    const codigoInput = document.getElementById("adm_codigo_apostilla");
    const fechaEmisionInput = document.getElementById("adm_fecha_emision_apostilla");
    const vigenciaNota = document.getElementById("adm-vigencia-nota");
    const reqLista = document.getElementById("adm-requisitos-lista");

    const tipoDocSelect = document.getElementById("adm_tipo_documento_id");
    const ciInput = document.getElementById("adm_ci");
    const ciExtWrapper = document.getElementById("adm-ci-ext-wrapper");
    const ciExtInput = document.getElementById("adm_ci_ext");

    let cuposPorFecha = {};

    function clearNode(node) {
        while (node && node.firstChild) {
            node.removeChild(node.firstChild);
        }
    }

    // 1. Complemento visible únicamente para CI
    function syncTipoDocumento() {
        if (!tipoDocSelect) return;
        const selected = tipoDocSelect.options[tipoDocSelect.selectedIndex];
        const sigla = (selected?.dataset.sigla || "CI").toUpperCase();
        const esCI = sigla === "CI";

        if (esCI) {
            ciExtWrapper?.classList.remove("hidden");
            if (ciInput) ciInput.placeholder = "Ej: 8383001";
        } else {
            ciExtWrapper?.classList.add("hidden");
            if (ciExtInput) ciExtInput.value = "";
            if (ciInput) ciInput.placeholder = "Nº Pasaporte / C. EXT.";
        }
    }

    tipoDocSelect?.addEventListener("change", syncTipoDocumento);
    syncTipoDocumento();

    ciInput?.addEventListener("input", () => {
        const selected = tipoDocSelect?.options[tipoDocSelect.selectedIndex];
        const esCI = (selected?.dataset.sigla || "CI").toUpperCase() === "CI";
        if (esCI) {
            ciInput.value = ciInput.value.replace(/\D/g, "").slice(0, 12);
        } else {
            ciInput.value = ciInput.value.replace(/[^A-Za-z0-9\-]/g, "").toUpperCase().slice(0, 20);
            if (ciExtInput) ciExtInput.value = "";
        }
    });

    ciExtInput?.addEventListener("input", () => {
        ciExtInput.value = ciExtInput.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase().slice(0, 10);
    });

    codigoInput?.addEventListener("input", () => {
        codigoInput.value = codigoInput.value.replace(/[^A-Za-z0-9\-]/g, "").toUpperCase();
    });

    // 2. Actualizar etiqueta de cupos disponibles para la fecha elegida
    function pintarCupoFecha() {
        if (!cuposBadge || !fechaInput) return;
        const f = fechaInput.value;
        if (!servicioSelect?.value) {
            cuposBadge.textContent = "Seleccione un servicio";
            cuposBadge.className = "px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold";
            return;
        }

        const info = cuposPorFecha[f];
        if (!info) {
            cuposBadge.textContent = "Verificando disponibilidad...";
            cuposBadge.className = "px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold";
            return;
        }

        if (info.abierto && info.cupos_disponibles > 0) {
            cuposBadge.textContent = `${info.cupos_disponibles} de ${info.cupo_maximo} cupos disponibles`;
            cuposBadge.className = "px-2.5 py-0.5 rounded-full bg-salvia-100 text-salvia-800 text-xs font-bold";
        } else {
            cuposBadge.textContent = "Fecha cerrada o sin cupos";
            cuposBadge.className = "px-2.5 py-0.5 rounded-full bg-red-100 text-red-800 text-xs font-bold";
        }
    }

    fechaInput?.addEventListener("change", pintarCupoFecha);

    // 3. Cargar estado de fechas y requisitos del servicio desde backend
    async function onServicioOrSucursalChange() {
        const srvId = servicioSelect?.value || "";
        const sucId = sucursalSelect?.value || "";
        const opt = servicioSelect?.options[servicioSelect.selectedIndex];

        const requiereCodigo = opt?.dataset.requiereCodigo === "1";
        const vigenciaHoras = opt?.dataset.vigenciaHoras || "";

        if (requiereCodigo) {
            bloqueCodigo?.classList.remove("hidden");
            if (codigoInput) codigoInput.required = true;
            if (fechaEmisionInput) fechaEmisionInput.required = true;
            if (vigenciaNota) {
                vigenciaNota.textContent = vigenciaHoras
                    ? `Vigencia máxima parametrizada para este trámite: ${vigenciaHoras} horas.`
                    : "";
            }
        } else {
            bloqueCodigo?.classList.add("hidden");
            if (codigoInput) {
                codigoInput.required = false;
                codigoInput.value = "";
            }
            if (fechaEmisionInput) {
                fechaEmisionInput.required = false;
                fechaEmisionInput.value = "";
            }
            if (vigenciaNota) vigenciaNota.textContent = "";
        }

        if (!srvId) {
            cuposPorFecha = {};
            pintarCupoFecha();
            if (reqLista) {
                clearNode(reqLista);
                const li = document.createElement("li");
                li.textContent = "Seleccione un servicio para consultar sus requisitos.";
                reqLista.appendChild(li);
            }
            return;
        }

        // Consultar cupos dinámicos
        try {
            const urlFechas = new URL(`${apiFechasBase}/${encodeURIComponent(srvId)}`, window.location.origin);
            if (sucId) urlFechas.searchParams.set("sucursal_id", sucId);
            const resF = await fetch(urlFechas.toString(), { headers: { Accept: "application/json" } });
            if (resF.ok) {
                const dataF = await resF.json();
                cuposPorFecha = dataF.cuposPorFecha || {};
                pintarCupoFecha();
            }
        } catch {
            cuposPorFecha = {};
        }

        // Consultar requisitos del servicio
        if (reqLista) {
            clearNode(reqLista);
            try {
                const resR = await fetch(
                    `${apiRequisitosBase}/${encodeURIComponent(srvId)}/requisitos`,
                    { headers: { Accept: "application/json" } }
                );
                const dataR = resR.ok ? await resR.json() : [];
                const items = Array.isArray(dataR) ? dataR : [];

                if (items.length === 0) {
                    const li = document.createElement("li");
                    li.textContent = "Este trámite no registra requisitos documentales específicos.";
                    reqLista.appendChild(li);
                } else {
                    items.forEach((r) => {
                        const li = document.createElement("li");
                        li.textContent = r.nombre || "";
                        reqLista.appendChild(li);
                    });
                }
            } catch {
                const li = document.createElement("li");
                li.textContent = "No fue posible cargar la lista de requisitos.";
                reqLista.appendChild(li);
            }
        }
    }

    servicioSelect?.addEventListener("change", onServicioOrSucursalChange);
    sucursalSelect?.addEventListener("change", onServicioOrSucursalChange);

    if (servicioSelect?.value) {
        onServicioOrSucursalChange();
    }
});
