// resources/js/operadorPanel.js
// Panel en tiempo real y polling local de operadores (sin innerHTML ni estilos inline)

document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("operador-panel-config");
    if (!root) return;

    let ESTADOS = {};
    try {
        ESTADOS = JSON.parse(root.dataset.estados || "{}");
    } catch {
        ESTADOS = {};
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
    const MI_ID = String(root.dataset.miId || "");
    const ES_ADMIN = root.dataset.esAdmin === "1";
    const URL_SIGUIENTE = root.dataset.urlSiguiente || "";
    const URL_POLLING = root.dataset.urlPolling || "";
    const URL_FICHAS_BASE = (root.dataset.urlFichasBase || "/fichas").replace(/\/+$/, "");
    const URL_VERIFICAR_BASE = (root.dataset.urlVerificarBase || "/verificar").replace(/\/+$/, "");
    let ultimaConsulta = root.dataset.ultimaConsulta || "";

    const kpiEspera = document.getElementById("kpi-espera-total");
    const kpiPrioritarios = document.getElementById("kpi-prioritarios-hoy");
    const kpiAtendidos = document.getElementById("kpi-atendidos-hoy");

    function norm(s) {
        return (s || "").toString().trim().toLowerCase();
    }

    function idByName(name) {
        const target = norm(name);
        for (const [id, nombre] of Object.entries(ESTADOS)) {
            if (norm(nombre) === target) return String(id);
        }
        return null;
    }

    const ID_PENDIENTE = idByName("Pendiente");
    const ID_REVISION = idByName("Revisión") || idByName("Revision");
    const ID_ATENDIDO = idByName("Atendido");
    const ID_CANCELADO = idByName("Cancelado");

    function allowedTransitions(fromId) {
        const f = String(fromId);
        if (f === String(ID_ATENDIDO) || f === String(ID_CANCELADO)) return [];
        if (f === String(ID_PENDIENTE) || f === String(ID_REVISION)) {
            return [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
        }
        return [];
    }

    function badgeClassFrom(nombre) {
        const n = norm(nombre);
        if (n === "atendido") return "atendido";
        if (n === "pendiente") return "pendiente";
        if (n === "revision" || n === "revisión") return "revision";
        if (n === "cancelado") return "cancelado";
        return "pendiente";
    }

    function updateCounter(el, delta) {
        if (!el) return;
        const curr = parseInt(el.textContent || "0", 10) || 0;
        el.textContent = String(Math.max(0, curr + delta));
    }

    function buildModalContent(datos) {
        const wrapper = document.createElement("div");

        const card = document.createElement("div");
        card.className = "sw-card";

        const header = document.createElement("div");
        header.className = "sw-header";

        const fichaWrap = document.createElement("span");
        const fichaLbl = document.createElement("strong");
        fichaLbl.textContent = "FICHA: ";
        const fichaVal = document.createElement("span");
        fichaVal.className = "sw-num";
        fichaVal.textContent = datos.numFicha || "S/N";
        fichaWrap.appendChild(fichaLbl);
        fichaWrap.appendChild(fichaVal);

        const fechaWrap = document.createElement("span");
        const fechaLbl = document.createElement("strong");
        fechaLbl.textContent = "FECHA: ";
        const fechaVal = document.createElement("span");
        fechaVal.textContent = datos.fecha || "—";
        fechaWrap.appendChild(fechaLbl);
        fechaWrap.appendChild(fechaVal);

        header.appendChild(fichaWrap);
        header.appendChild(fechaWrap);
        card.appendChild(header);

        const pNombre = document.createElement("p");
        pNombre.className = "sw-row";
        const bNom = document.createElement("strong");
        bNom.textContent = "Ciudadano: ";
        const sNom = document.createElement("span");
        sNom.textContent = datos.persona || "—";
        pNombre.appendChild(bNom);
        pNombre.appendChild(sNom);
        card.appendChild(pNombre);

        const pDoc = document.createElement("p");
        pDoc.className = "sw-row";
        const bDoc = document.createElement("strong");
        bDoc.textContent = "Documento: ";
        const badgeDoc = document.createElement("span");
        badgeDoc.className = "sw-doc-badge";
        badgeDoc.textContent = datos.tipo_documento || "CI";
        const valDoc = document.createElement("strong");
        valDoc.textContent = datos.ci || "—";
        pDoc.appendChild(bDoc);
        pDoc.appendChild(badgeDoc);
        pDoc.appendChild(valDoc);
        card.appendChild(pDoc);

        const boxApostilla = document.createElement("div");
        boxApostilla.className = "sw-apostilla-box";
        const lblApo = document.createElement("strong");
        lblApo.textContent = "Código Externo / Apostilla";
        boxApostilla.appendChild(lblApo);

        if (datos.apostilla) {
            const codeApo = document.createElement("span");
            codeApo.className = "sw-apostilla-code";
            codeApo.textContent = datos.apostilla;
            boxApostilla.appendChild(codeApo);
        } else {
            const emptyApo = document.createElement("span");
            emptyApo.className = "sw-apostilla-empty";
            emptyApo.textContent = "No requiere";
            boxApostilla.appendChild(emptyApo);
        }
        card.appendChild(boxApostilla);

        const pVerif = document.createElement("p");
        pVerif.className = "sw-row";
        const bVerif = document.createElement("strong");
        bVerif.textContent = "Código Verificación Ficha: ";
        const sVerif = document.createElement("span");
        sVerif.textContent = datos.codigoVer || "—";
        pVerif.appendChild(bVerif);
        pVerif.appendChild(sVerif);
        card.appendChild(pVerif);

        wrapper.appendChild(card);

        const allowed = allowedTransitions(datos.estadoId);
        let selectEl = null;

        if (!allowed.length) {
            const msg = document.createElement("div");
            msg.className = "sw-finalizada-msg";
            msg.textContent = "Ficha finalizada. No se permite modificar el estado.";
            wrapper.appendChild(msg);
        } else {
            const fieldWrap = document.createElement("div");
            fieldWrap.className = "sw-field-wrap";

            const lbl = document.createElement("label");
            lbl.className = "sw-field-label";
            lbl.setAttribute("for", "swEstado");
            lbl.textContent = "Seleccionar resultado de atención:";

            selectEl = document.createElement("select");
            selectEl.id = "swEstado";
            selectEl.className = "sw-select";

            const ordered = [ID_ATENDIDO, ID_CANCELADO, ID_REVISION].filter(Boolean);
            ordered.forEach((id) => {
                if (allowed.includes(String(id)) && String(id) !== String(datos.estadoId)) {
                    const opt = document.createElement("option");
                    opt.value = String(id);
                    opt.textContent = ESTADOS[id] || String(id);
                    selectEl.appendChild(opt);
                }
            });

            fieldWrap.appendChild(lbl);
            fieldWrap.appendChild(selectEl);
            wrapper.appendChild(fieldWrap);
        }

        return { node: wrapper, selectEl };
    }

    async function ejecutarCorroboracion(datos) {
        if (!window.Swal) return;

        const { node, selectEl } = buildModalContent(datos);

        const result = await window.Swal.fire({
            titleText: "Verificación de Atención",
            html: node,
            showCancelButton: true,
            showConfirmButton: Boolean(selectEl),
            confirmButtonText: "Guardar Estado",
            cancelButtonText: "Cerrar",
            confirmButtonColor: "#458353",
            preConfirm: () => (selectEl ? selectEl.value : null),
        });

        const nuevoEstado = result.value;
        if (!result.isConfirmed || !nuevoEstado) return;

        try {
            const res = await fetch(datos.url, {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ estado_id: nuevoEstado }),
            });

            const data = await res.json();
            if (res.ok && data.ok) {
                window.Swal.fire({
                    icon: "success",
                    titleText: "Estado actualizado",
                    timer: 1100,
                    showConfirmButton: false,
                }).then(() => window.location.reload());
            } else {
                window.Swal.fire("Aviso", data.message || "No fue posible actualizar la ficha.", "error");
            }
        } catch {
            window.Swal.fire("Error", "No se pudo conectar con el servidor.", "error");
        }
    }

    // Llamar siguiente ficha según prioridad
    const btnSiguiente = document.getElementById("btnAtenderSiguiente");
    if (btnSiguiente && URL_SIGUIENTE) {
        const defaultLabel = btnSiguiente.textContent.trim();

        btnSiguiente.addEventListener("click", async () => {
            btnSiguiente.disabled = true;
            btnSiguiente.textContent = "Buscando siguiente ficha...";

            try {
                const res = await fetch(URL_SIGUIENTE, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": token,
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                });

                const data = await res.json().catch(() => null);
                if (!res.ok) {
                    throw new Error(data?.message || "Error al solicitar la siguiente ficha.");
                }

                if (data?.ok) {
                    ejecutarCorroboracion({
                        url: `${URL_FICHAS_BASE}/${data.ficha_id}`,
                        tipo_documento: data.tipo_documento,
                        persona: data.persona_nombre,
                        ci: data.persona_ci,
                        codigoVer: data.verify_code,
                        estadoId: data.estado_id,
                        numFicha: data.num_ficha_display,
                        fecha: data.fecha_reserva,
                        apostilla: data.codigo_apostilla,
                    });
                } else if (window.Swal) {
                    window.Swal.fire({
                        icon: "info",
                        titleText: "Sin fichas en espera",
                        text: data?.message || "No hay fichas pendientes por atender.",
                        confirmButtonColor: "#458353",
                    });
                }
            } catch (err) {
                if (window.Swal) {
                    window.Swal.fire("Error", err?.message || "Problema de conexión.", "error");
                }
            } finally {
                btnSiguiente.disabled = false;
                btnSiguiente.textContent = defaultLabel;
            }
        });
    }

    // Construcción segura de nueva fila sin innerHTML
    function renderRow(e) {
        const tbody = document.querySelector(".tabla-fichas tbody");
        if (!tbody || document.querySelector(`tr[data-row-id="${CSS.escape(String(e.id))}"]`)) {
            return false;
        }

        const prioridad = parseInt(e.prioridad, 10) || 5;
        const esPreferencial = prioridad < 5;
        const codigoCompleto =
            e.codigo_completo || (e.tipo_persona ? `${e.tipo_persona}-${e.numero_ficha}` : String(e.numero_ficha || ""));
        const ciTexto = `${e.ci || ""}${e.ci_ext ? " - " + e.ci_ext : ""}`;

        const tr = document.createElement("tr");
        tr.dataset.rowId = String(e.id);
        tr.dataset.prioridad = String(prioridad);
        tr.classList.add("row-flash-new");

        // 1. Chip # Ficha
        const tdNum = document.createElement("td");
        const chip = document.createElement("span");
        chip.className = `ficha-chip ${esPreferencial ? "ficha-chip-preferencial" : "ficha-chip-general"}`;
        chip.textContent = codigoCompleto;
        tdNum.appendChild(chip);

        // 2. Ciudadano
        const tdNombre = document.createElement("td");
        tdNombre.className = "font-medium text-slate-900";
        tdNombre.textContent = e.nombre || "";

        // 3. Documento
        const tdCi = document.createElement("td");
        tdCi.className = "whitespace-nowrap font-mono text-xs text-slate-700";
        tdCi.textContent = ciTexto;

        // 4. Fecha
        const tdFecha = document.createElement("td");
        tdFecha.className = "whitespace-nowrap text-slate-600";
        tdFecha.textContent = e.fecha || "";

        // 5. Estado
        const tdEstado = document.createElement("td");
        const badge = document.createElement("span");
        badge.className = "badge-estado pendiente";
        badge.textContent = "Pendiente";
        const opInfo = document.createElement("div");
        opInfo.className = "operador-info text-[11px] font-semibold text-arena-700 mt-1";
        tdEstado.appendChild(badge);
        tdEstado.appendChild(opInfo);

        // 6. Apostilla / Código externo
        const tdApo = document.createElement("td");
        tdApo.className = "whitespace-nowrap";
        const spanApo = document.createElement("span");
        if (e.codigo_apostilla) {
            spanApo.className = "font-mono font-bold text-salvia-800";
            spanApo.textContent = e.codigo_apostilla;
        } else {
            spanApo.className = "text-xs text-slate-400";
            spanApo.textContent = "No requiere";
        }
        tdApo.appendChild(spanApo);

        // 7. Código verificación
        const tdVer = document.createElement("td");
        tdVer.className = "whitespace-nowrap";
        if (e.verify_code) {
            const aVer = document.createElement("a");
            aVer.href = `${URL_VERIFICAR_BASE}/${encodeURIComponent(e.verify_code)}`;
            aVer.target = "_blank";
            aVer.rel = "noopener";
            aVer.className = "font-mono text-xs font-semibold text-salvia-700 hover:underline";
            aVer.textContent = e.verify_code;
            tdVer.appendChild(aVer);
        } else {
            const sDash = document.createElement("span");
            sDash.className = "text-slate-400";
            sDash.textContent = "—";
            tdVer.appendChild(sDash);
        }

        // 8. Botón Acción
        const tdAcc = document.createElement("td");
        tdAcc.className = "whitespace-nowrap";
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className =
            "btn-ver inline-flex items-center px-3 py-1.5 rounded-lg bg-salvia-50 hover:bg-salvia-600 text-salvia-800 hover:text-white border border-salvia-200 text-xs font-bold transition";
        btn.dataset.url = `${URL_FICHAS_BASE}/${e.id}`;
        btn.dataset.estadoId = String(ID_PENDIENTE || e.estado_id || "");
        btn.dataset.tipoDoc = e.tipo_documento || "CI";
        btn.dataset.persona = e.nombre || "";
        btn.dataset.fecha = e.fecha || "";
        btn.dataset.ci = ciTexto;
        btn.dataset.codigoVer = e.verify_code || "";
        btn.dataset.numFicha = codigoCompleto;
        btn.dataset.apostilla = e.codigo_apostilla || "";
        btn.textContent = "Atender / Ver";
        tdAcc.appendChild(btn);

        [tdNum, tdNombre, tdCi, tdFecha, tdEstado, tdApo, tdVer, tdAcc].forEach((td) => tr.appendChild(td));

        // Insertar respetando prioridad entre pendientes
        const filas = Array.from(tbody.querySelectorAll("tr"));
        let insertada = false;

        for (const fila of filas) {
            const b = fila.querySelector(".btn-ver");
            if (b && String(b.dataset.estadoId) === String(ID_PENDIENTE)) {
                const pesoFila = parseInt(fila.dataset.prioridad || "5", 10) || 5;
                if (prioridad < pesoFila) {
                    tbody.insertBefore(tr, fila);
                    insertada = true;
                    break;
                }
            }
        }

        if (!insertada) {
            const ultimaPendiente = [...filas].reverse().find((r) => {
                const b = r.querySelector(".btn-ver");
                return b && String(b.dataset.estadoId) === String(ID_PENDIENTE);
            });

            if (ultimaPendiente) ultimaPendiente.after(tr);
            else tbody.prepend(tr);
        }

        setTimeout(() => tr.classList.remove("row-flash-new"), 2500);
        return true;
    }

    function applyRowUpdate(e) {
        const row = document.querySelector(`tr[data-row-id="${CSS.escape(String(e.id))}"]`);
        if (!row) return;

        const badge = row.querySelector(".badge-estado");
        if (badge) {
            badge.textContent = e.estado || "";
            badge.className = `badge-estado ${e.badge_class || badgeClassFrom(e.estado)}`;
        }

        const infoOperador = row.querySelector(".operador-info");
        if (infoOperador) {
            infoOperador.textContent =
                String(e.operador_asignado_id || "") !== MI_ID ? e.asignado_a || "" : "";
        }

        const btn = row.querySelector(".btn-ver");
        if (btn) {
            btn.dataset.estadoId = String(e.estado_id || "");
            btn.dataset.asignadoId = String(e.operador_asignado_id || "");
        }

        if (String(e.estado_id) !== String(ID_PENDIENTE)) {
            const tbody = document.querySelector(".tabla-fichas tbody");
            if (tbody) {
                const pendientes = Array.from(tbody.querySelectorAll("tr")).filter((f) => {
                    const b = f.querySelector(".btn-ver");
                    return b && String(b.dataset.estadoId) === String(ID_PENDIENTE) && f !== row;
                });
                if (pendientes.length > 0) {
                    pendientes[pendientes.length - 1].after(row);
                } else {
                    tbody.prepend(row);
                }
            }
            row.classList.add("row-flash-updated");
            setTimeout(() => row.classList.remove("row-flash-updated"), 2000);
        }

        if (String(e.estado_id) === String(ID_ATENDIDO) || String(e.estado_id) === String(ID_CANCELADO)) {
            updateCounter(kpiEspera, -1);
            if (String(e.operador_asignado_id) === MI_ID) {
                updateCounter(kpiAtendidos, 1);
                if (e.es_preferencial) {
                    updateCounter(kpiPrioritarios, 1);
                }
            }
        }
    }

    // Tiempo real (Echo opcional)
    if (window.Echo) {
        window.Echo.channel("fichas")
            .listen(".ficha.creada", (e) => {
                if (renderRow(e)) updateCounter(kpiEspera, 1);
            })
            .listen(".ficha.estado.cambiado", applyRowUpdate);
    }

    // Polling local cada 30s
    if (URL_POLLING) {
        setInterval(async () => {
            if (window.Swal?.isVisible()) return;

            try {
                const url = `${URL_POLLING}?desde=${encodeURIComponent(ultimaConsulta)}`;
                const res = await fetch(url, {
                    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
                });
                if (!res.ok) return;

                const data = await res.json();
                if (data.timestamp_actual) {
                    ultimaConsulta = data.timestamp_actual;
                }

                if (Array.isArray(data.nuevas)) {
                    data.nuevas.forEach((item) => {
                        if (renderRow(item)) updateCounter(kpiEspera, 1);
                    });
                }

                if (Array.isArray(data.actualizadas)) {
                    data.actualizadas.forEach(applyRowUpdate);
                }
            } catch {
                // Reintento silencioso en el próximo ciclo
            }
        }, 30000);
    }

    // Clic en botón Atender / Ver de la tabla
    document.addEventListener("click", (ev) => {
        const btn = ev.target.closest(".btn-ver");
        if (!btn) return;
        ev.preventDefault();

        const asignadoId = btn.dataset.asignadoId || "";
        if (!ES_ADMIN && asignadoId !== "" && String(asignadoId) !== MI_ID) {
            window.Swal?.fire({
                icon: "error",
                titleText: "Ficha en atención",
                text: "Esta ficha ya está asignada a otro operador.",
                confirmButtonColor: "#458353",
            });
            return;
        }

        ejecutarCorroboracion({
            url: btn.dataset.url,
            tipo_documento: btn.dataset.tipoDoc,
            persona: btn.dataset.persona,
            ci: btn.dataset.ci,
            codigoVer: btn.dataset.codigoVer,
            estadoId: btn.dataset.estadoId,
            numFicha: btn.dataset.numFicha,
            fecha: btn.dataset.fecha,
            apostilla: btn.dataset.apostilla,
        });
    });
});
