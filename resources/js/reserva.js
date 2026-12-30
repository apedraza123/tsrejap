import flatpickr from "flatpickr";
import "flatpickr/dist/themes/light.css";
import { Spanish } from "flatpickr/dist/l10n/es.js";
import Swal from "sweetalert2";

flatpickr.localize(Spanish);

const SOLO_LETRAS_REGEX = /^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]+$/;

function toIsoDate(date) {
    const offset = date.getTimezoneOffset() * 60000;
    return new Date(date.getTime() - offset).toISOString().slice(0, 10);
}

function esFeriado(feriados, iso) {
    if (!Array.isArray(feriados)) return false;
    const md = iso.slice(5);
    return feriados.includes(iso) || feriados.includes(md);
}

function formatearFechaHumana(iso) {
    if (!iso) return "—";
    const d = new Date(`${iso}T12:00:00`);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleDateString("es-BO", {
        weekday: "long",
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
}

// Puente global seguro para callbacks de Cloudflare Turnstile (compatible con bundling ESM de Vite)
const turnstileBridge = {
    onSuccess: null,
    onInvalidated: null,
};

window.onReservaTurnstileSuccess = function (token) {
    if (typeof turnstileBridge.onSuccess === "function") {
        turnstileBridge.onSuccess(token);
    }
};

window.onReservaTurnstileExpired = function () {
    if (typeof turnstileBridge.onInvalidated === "function") {
        turnstileBridge.onInvalidated("El desafío de seguridad expiró. Por favor, vuelva a verificar.");
    }
};

window.onReservaTurnstileError = function () {
    if (typeof turnstileBridge.onInvalidated === "function") {
        turnstileBridge.onInvalidated("No fue posible validar el desafío de seguridad. Intente nuevamente.");
    }
};

document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("reserva-wizard-root");
    const form = document.getElementById("form-pre-reserva");
    if (!root || !form) return;

    // Estado reactivo del Wizard (sin reglas hardcoded: se alimenta del backend)
    const state = {
        step: 1,
        servicio: null,
        estadoFechas: null,
        requisitosCargadosPara: null,
        tieneRequisitos: false,
        turnstileWidgetId: null,
        turnstileToken: "",
        turnstileDomSynced: false,
        enviando: false,
        calendario: null,
    };

    // Referencias DOM
    const panels = Array.from(document.querySelectorAll("[data-step-panel]"));
    const stepIndicators = Array.from(document.querySelectorAll("[data-step-indicator]"));

    const sucursalInput = document.getElementById("sucursal_id");
    const headerDistrito = document.getElementById("header-distrito-nombre");
    const horarioVentanaBadge = document.getElementById("horario-ventana-badge");

    const servicioHidden = document.getElementById("servicio_id");
    const buscadorServicios = document.getElementById("buscador-servicios");
    const contadorServicios = document.getElementById("contador-servicios");
    const sinResultadosServicios = document.getElementById("sin-resultados-servicios");
    const tarjetasServicios = Array.from(document.querySelectorAll("[data-servicio-card]"));

    const seccionCodigoExterno = document.getElementById("seccion-codigo-externo");
    const ayudaVigenciaCodigo = document.getElementById("ayuda-vigencia-codigo");
    const codApostillaInput = document.getElementById("codigo_apostilla");
    const fecApostillaInput = document.getElementById("fecha_emision_apostilla");

    const fechaInput = document.getElementById("fecha");
    const calendarioAnchor = document.getElementById("calendario-inline-anchor");
    const step2ServicioNombre = document.getElementById("step2-servicio-nombre");
    const step2Cargando = document.getElementById("step2-cargando");
    const cupoFechaTitulo = document.getElementById("cupo-fecha-titulo");
    const cupoFechaDetalle = document.getElementById("cupo-fecha-detalle");

    const requisitosContainer = document.getElementById("requisitos-container");
    const listaRequisitos = document.getElementById("lista-requisitos");
    const tipoPersonaSelect = document.getElementById("tipo_persona_id");
    const alertaPreferencial = document.getElementById("alerta-preferencial");

    const tipoDocSelect = document.getElementById("tipo_documento");
    const ciInput = document.getElementById("ci");
    const ciExtInput = document.getElementById("ci_ext");
    const contenedorNumeroDoc = document.getElementById("contenedor-numero-doc");
    const contenedorComplemento = document.getElementById("contenedor-complemento");
    const ciHelp = document.getElementById("ci-help");
    const ciError = document.getElementById("ci-error");

    const nombreInput = document.getElementById("nombre");
    const apPaternoInput = document.getElementById("apellido_paterno");
    const apMaternoInput = document.getElementById("apellido_materno");
    const emailInput = document.getElementById("email");

    const btnStep1Next = document.getElementById("btn-step1-next");
    const btnStep2Next = document.getElementById("btn-step2-next");
    const btnStep3Next = document.getElementById("btn-step3-next");
    const btnRegistrar = document.getElementById("btn-registrar");

    const stepErrors = {
        1: document.getElementById("step1-error"),
        2: document.getElementById("step2-error"),
        3: document.getElementById("step3-error"),
        4: document.getElementById("step4-error"),
    };

    function setStepError(step, message = "") {
        const el = stepErrors[step];
        if (!el) return;
        if (message) {
            el.textContent = message;
            el.classList.remove("hidden");
        } else {
            el.textContent = "";
            el.classList.add("hidden");
        }
    }

    function obtenerSucursalSeleccionada() {
        if (!sucursalInput) return { id: "", nombre: "", departamento: "Cochabamba" };
        if (sucursalInput.tagName === "SELECT") {
            const opt = sucursalInput.options[sucursalInput.selectedIndex];
            return {
                id: sucursalInput.value,
                nombre: opt?.dataset?.nombre || opt?.textContent?.trim() || "",
                departamento: opt?.dataset?.departamento || "Cochabamba",
                apertura: opt?.dataset?.apertura || "",
                cierre: opt?.dataset?.cierre || "",
            };
        }
        return {
            id: sucursalInput.value,
            nombre: sucursalInput.dataset.nombre || "",
            departamento: sucursalInput.dataset.departamento || "Cochabamba",
            apertura: "",
            cierre: "",
        };
    }

    function sincronizarEncabezadoSucursal() {
        const suc = obtenerSucursalSeleccionada();
        if (headerDistrito && suc.departamento) {
            headerDistrito.textContent = suc.departamento;
        }
        if (horarioVentanaBadge && suc.apertura && suc.cierre) {
            horarioVentanaBadge.textContent = `Reservas: ${suc.apertura} a ${suc.cierre}`;
        }
    }

    // =========================================================================
    // NAVEGACIÓN DEL WIZARD (4 PASOS)
    // =========================================================================
    function irAPaso(destino) {
        state.step = destino;
        panels.forEach((panel) => {
            const num = Number(panel.dataset.stepPanel);
            panel.classList.toggle("hidden", num !== destino);
        });

        stepIndicators.forEach((ind) => {
            const num = Number(ind.dataset.stepIndicator);
            ind.classList.toggle("is-active", num === destino);
            ind.classList.toggle("is-completed", num < destino);
        });

        if (destino === 4) {
            poblarResumenConfirmacion();
            asegurarTurnstileRenderizado();
            actualizarBotonFinal();
        }

        window.scrollTo({ top: 0, behavior: "smooth" });
    }

    // =========================================================================
    // PASO 1: BUSCADOR Y SELECCIÓN DE SERVICIO + CÓDIGO EXTERNO PARAMETRIZADO
    // =========================================================================
    function leerMetadataTarjeta(card) {
        return {
            id: card.dataset.id || "",
            nombre: card.dataset.nombre || "",
            codigo: card.dataset.codigo || "",
            requiereCodigo: card.dataset.requiereCodigo === "1",
            vigenciaHoras: card.dataset.vigenciaHoras ? Number(card.dataset.vigenciaHoras) : null,
            horaLimite: card.dataset.horaLimite || null,
            codigoMin: card.dataset.codigoMin ? Number(card.dataset.codigoMin) : 5,
            codigoMax: card.dataset.codigoMax ? Number(card.dataset.codigoMax) : 50,
        };
    }

    function seleccionarServicioCard(card, preservarFecha = false) {
        if (!card) return;
        const meta = leerMetadataTarjeta(card);
        const cambioServicio = !state.servicio || state.servicio.id !== meta.id;

        state.servicio = meta;
        servicioHidden.value = meta.id;

        tarjetasServicios.forEach((c) => {
            const activo = c === card;
            c.classList.toggle("is-selected", activo);
            c.setAttribute("aria-checked", activo ? "true" : "false");
        });

        if (step2ServicioNombre) {
            step2ServicioNombre.textContent = `${meta.nombre} (${meta.codigo})`;
        }

        if (meta.requiereCodigo) {
            seccionCodigoExterno?.classList.remove("hidden");
            if (codApostillaInput) {
                codApostillaInput.required = true;
                codApostillaInput.maxLength = meta.codigoMax;
            }
            if (fecApostillaInput) {
                fecApostillaInput.required = true;
            }
            if (ayudaVigenciaCodigo) {
                if (meta.vigenciaHoras) {
                    const corteTxt = meta.horaLimite ? ` (corte de atención ${meta.horaLimite.slice(0, 5)})` : "";
                    ayudaVigenciaCodigo.textContent = `Vigencia máxima parametrizada para este trámite: ${meta.vigenciaHoras} horas desde su emisión${corteTxt}.`;
                } else {
                    ayudaVigenciaCodigo.textContent = "Ingrese el código de verificación y su fecha de emisión.";
                }
            }
        } else {
            seccionCodigoExterno?.classList.add("hidden");
            if (codApostillaInput) {
                codApostillaInput.required = false;
                codApostillaInput.value = "";
            }
            if (fecApostillaInput) {
                fecApostillaInput.required = false;
                fecApostillaInput.value = "";
            }
        }

        if (cambioServicio && !preservarFecha && fechaInput) {
            fechaInput.value = "";
            actualizarPanelCupoFecha("");
        }

        setStepError(1, "");
    }

    function filtrarServiciosEnTiempoReal() {
        const termino = (buscadorServicios?.value || "").trim().toLowerCase();
        let visibles = 0;

        tarjetasServicios.forEach((card) => {
            const texto = card.dataset.search || "";
            const coincide = termino === "" || texto.includes(termino);
            card.classList.toggle("hidden", !coincide);
            if (coincide) visibles += 1;
        });

        if (contadorServicios) {
            contadorServicios.textContent = visibles === 1
                ? "1 servicio encontrado"
                : `${visibles} servicios encontrados`;
        }

        sinResultadosServicios?.classList.toggle("hidden", visibles > 0);
    }

    function validarPaso1() {
        if (!state.servicio || !servicioHidden.value) {
            setStepError(1, "Seleccione un trámite o servicio para continuar.");
            return false;
        }

        if (state.servicio.requiereCodigo) {
            const cod = (codApostillaInput?.value || "").trim();
            const fec = (fecApostillaInput?.value || "").trim();

            if (cod.length < state.servicio.codigoMin || cod.length > state.servicio.codigoMax) {
                setStepError(
                    1,
                    `El código de verificación debe tener entre ${state.servicio.codigoMin} y ${state.servicio.codigoMax} caracteres alfanuméricos.`
                );
                codApostillaInput?.focus();
                return false;
            }

            if (!fec) {
                setStepError(1, "Ingrese la fecha de emisión del código de verificación.");
                fecApostillaInput?.focus();
                return false;
            }

            const maxHoy = fecApostillaInput?.getAttribute("max");
            if (maxHoy && fec > maxHoy) {
                setStepError(1, "La fecha de emisión del código no puede ser futura.");
                fecApostillaInput?.focus();
                return false;
            }
        }

        setStepError(1, "");
        return true;
    }

    // =========================================================================
    // PASO 2: CALENDARIO DINÁMICO Y CUPOS REALES DESDE BACKEND
    // =========================================================================
    function calcularLimitesCalendario(apiData) {
        const hoyServidor = apiData?.hoy || toIsoDate(new Date());
        let minIso = hoyServidor;
        let maxDateObj = null;

        const proc = apiData?.procedimiento;
        const requiereCodigo = proc ? Boolean(proc.requiere_codigo_externo) : Boolean(state.servicio?.requiereCodigo);
        const vigenciaHoras = proc?.vigencia_codigo_horas ?? state.servicio?.vigenciaHoras ?? null;
        const horaLimiteStr = proc?.hora_limite_codigo || state.servicio?.horaLimite || null;
        const fecEmisionVal = (fecApostillaInput?.value || "").trim();

        // Límite por horizonte de días hábiles visibles (Modo Calendario)
        if (apiData?.max_fecha_horizonte) {
            maxDateObj = new Date(`${apiData.max_fecha_horizonte}T23:59:59.999`);
        }

        if (requiereCodigo && fecEmisionVal) {
            if (fecEmisionVal > minIso) {
                minIso = fecEmisionVal;
            }

            if (vigenciaHoras) {
                const baseEmision = fecEmisionVal === hoyServidor
                    ? new Date()
                    : new Date(`${fecEmisionVal}T23:59:59`);

                const muerte = new Date(baseEmision.getTime() + Number(vigenciaHoras) * 3600 * 1000);

                if (horaLimiteStr) {
                    const [hLim, mLim] = horaLimiteStr.split(":").map((n) => Number(n) || 0);
                    const corteDiaMuerte = new Date(muerte);
                    corteDiaMuerte.setHours(hLim, mLim, 0, 0);
                    if (muerte < corteDiaMuerte) {
                        muerte.setDate(muerte.getDate() - 1);
                    }
                }
                muerte.setHours(23, 59, 59, 999);
                maxDateObj = maxDateObj ? (muerte < maxDateObj ? muerte : maxDateObj) : muerte;
            }
        }

        return { minIso, maxDateObj };
    }

    function crearFuncionDeshabilitar(data, minIso, maxDateObj) {
        return function (date) {
            const iso = toIsoDate(date);
            const dow = date.getDay();

            if (minIso && iso < minIso) return true;
            if (maxDateObj && date > maxDateObj) return true;

            if (Array.isArray(data.fechasLlenas) && data.fechasLlenas.includes(iso)) return true;

            const infoCupo = data.cuposPorFecha?.[iso];
            if (infoCupo && infoCupo.abierto === false) return true;

            if (Array.isArray(data.fechasDesbloqueadas) && data.fechasDesbloqueadas.includes(iso)) {
                return false;
            }

            if (data.fechasBloqueadas && Object.prototype.hasOwnProperty.call(data.fechasBloqueadas, iso)) {
                return true;
            }

            if (esFeriado(data.feriados, iso)) return true;
            if (Array.isArray(data.diasBloqueadosSemana) && data.diasBloqueadosSemana.includes(dow)) return true;

            return false;
        };
    }

    function crearPintorDias(data) {
        return function (_dObj, _dStr, _fp, dayElem) {
            const date = dayElem.dateObj;
            const iso = toIsoDate(date);
            const dow = date.getDay();

            dayElem.classList.remove(
                "fp-day-lleno",
                "fp-day-feriado",
                "fp-day-bloqueado",
                "fp-day-desbloqueado"
            );
            dayElem.removeAttribute("title");

            if (Array.isArray(data.fechasLlenas) && data.fechasLlenas.includes(iso)) {
                dayElem.classList.add("fp-day-lleno");
                dayElem.title = "Cupos agotados";
                return;
            }

            if (Array.isArray(data.fechasDesbloqueadas) && data.fechasDesbloqueadas.includes(iso)) {
                dayElem.classList.add("fp-day-desbloqueado");
                const disp = data.cuposPorFecha?.[iso]?.cupos_disponibles;
                dayElem.title = disp !== undefined
                    ? `Habilitado · ${disp} cupos disponibles`
                    : "Habilitado por administración";
                return;
            }

            if (data.fechasBloqueadas && Object.prototype.hasOwnProperty.call(data.fechasBloqueadas, iso)) {
                dayElem.classList.add("fp-day-bloqueado");
                dayElem.title = String(data.fechasBloqueadas[iso] || "Día bloqueado");
                return;
            }

            if (esFeriado(data.feriados, iso)) {
                dayElem.classList.add("fp-day-feriado");
                dayElem.title = "Feriado";
                return;
            }

            if (Array.isArray(data.diasBloqueadosSemana) && data.diasBloqueadosSemana.includes(dow)) {
                dayElem.classList.add("fp-day-bloqueado");
                dayElem.title = "Día no hábil";
                return;
            }

            const info = data.cuposPorFecha?.[iso];
            if (info && info.abierto) {
                dayElem.title = `${info.cupos_disponibles} cupos disponibles`;
            }
        };
    }

    function actualizarPanelCupoFecha(iso) {
        if (!cupoFechaTitulo || !cupoFechaDetalle) return;

        if (!iso) {
            if (state.estadoFechas?.sucursal?.ventana_abierta === false) {
                cupoFechaTitulo.textContent = "Ventana de reservas cerrada";
                cupoFechaDetalle.textContent =
                    state.estadoFechas.sucursal.ventana_motivo ||
                    "El horario para reservar se encuentra fuera de vigencia en este momento.";
                return;
            }
            cupoFechaTitulo.textContent = "Seleccione un día habilitado en el calendario";
            cupoFechaDetalle.textContent = "Los cupos disponibles y el horario de atención se mostrarán aquí en tiempo real.";
            return;
        }

        cupoFechaTitulo.textContent = formatearFechaHumana(iso);
        const info = state.estadoFechas?.cuposPorFecha?.[iso];

        if (info) {
            cupoFechaDetalle.textContent = `Cupos disponibles: ${info.cupos_disponibles} de ${info.cupo_maximo} · Atención de ${info.hora_inicio} a ${info.hora_fin}`;
        } else {
            cupoFechaDetalle.textContent = "Fecha disponible para reserva.";
        }
    }

    async function cargarCalendarioServicio(preservarFechaActual = false) {
        if (!state.servicio) return false;

        step2Cargando?.classList.remove("hidden");
        setStepError(2, "");

        const suc = obtenerSucursalSeleccionada();
        const params = new URLSearchParams({ _: String(Date.now()) });
        if (suc.id) params.set("sucursal_id", String(suc.id));

        try {
            const resp = await fetch(`/api/estado-fechas/${encodeURIComponent(state.servicio.id)}?${params.toString()}`, {
                headers: { Accept: "application/json" },
            });

            if (!resp.ok) {
                throw new Error("No se pudo obtener la disponibilidad de fechas.");
            }

            const data = await resp.json();
            state.estadoFechas = data;

            if (data.hoy && fecApostillaInput) {
                fecApostillaInput.setAttribute("max", data.hoy);
            }

            if (data.sucursal) {
                if (headerDistrito && data.sucursal.departamento) {
                    headerDistrito.textContent = data.sucursal.departamento;
                }
                if (horarioVentanaBadge && data.sucursal.hora_apertura_reserva && data.sucursal.hora_cierre_reserva) {
                    horarioVentanaBadge.textContent = `Reservas: ${data.sucursal.hora_apertura_reserva} a ${data.sucursal.hora_cierre_reserva}`;
                }
                if (data.sucursal.ventana_abierta === false) {
                    setStepError(
                        2,
                        data.sucursal.ventana_motivo ||
                            "Las reservas están temporalmente cerradas fuera del horario configurado."
                    );
                }
            }

            const { minIso, maxDateObj } = calcularLimitesCalendario(data);
            const disableFn = crearFuncionDeshabilitar(data, minIso, maxDateObj);
            const painterFn = crearPintorDias(data);

            if (state.calendario) {
                state.calendario.destroy();
                state.calendario = null;
            }

            // Modo Siguiente Día Hábil Automático (modo_reserva = 1)
            if (Number(data.modo_reserva) === 1) {
                calendarioAnchor?.classList.add("hidden");
                const auto = data.fecha_asignada_auto;

                if (auto && auto.permitido && auto.fecha) {
                    if (fechaInput) fechaInput.value = auto.fecha;
                    if (cupoFechaTitulo) {
                        cupoFechaTitulo.textContent = `Fecha asignada: ${formatearFechaHumana(auto.fecha)}`;
                    }
                    if (cupoFechaDetalle) {
                        cupoFechaDetalle.textContent = `Cupos disponibles: ${auto.cupos_disponibles} de ${auto.cupo_maximo} · Atención de ${auto.hora_inicio} a ${auto.hora_fin}`;
                    }
                    setStepError(2, "");
                } else {
                    if (fechaInput) fechaInput.value = "";
                    const msgBloqueo = auto?.motivo || "No es posible reservar en este momento.";
                    if (cupoFechaTitulo) {
                        cupoFechaTitulo.textContent = "Reservas no disponibles";
                    }
                    if (cupoFechaDetalle) {
                        cupoFechaDetalle.textContent = msgBloqueo;
                    }
                    setStepError(2, msgBloqueo);
                }

                return true;
            }

            calendarioAnchor?.classList.remove("hidden");
            const valorPrevio = preservarFechaActual ? (fechaInput?.value || "") : "";

            state.calendario = flatpickr(fechaInput, {
                inline: true,
                appendTo: calendarioAnchor || undefined,
                dateFormat: "Y-m-d",
                minDate: minIso,
                maxDate: maxDateObj,
                defaultDate: valorPrevio || null,
                disable: [disableFn],
                onDayCreate: painterFn,
                locale: Spanish,
                onChange: (_selectedDates, dateStr) => {
                    actualizarPanelCupoFecha(dateStr);
                    setStepError(2, "");
                },
            });

            if (valorPrevio && fechaInput.value === valorPrevio) {
                actualizarPanelCupoFecha(valorPrevio);
            } else {
                fechaInput.value = "";
                actualizarPanelCupoFecha("");
            }

            return true;
        } catch (_err) {
            setStepError(2, "No se pudo cargar el calendario de cupos. Verifique su conexión e intente nuevamente.");
            return false;
        } finally {
            step2Cargando?.classList.add("hidden");
        }
    }

    function validarPaso2() {
        if (Number(state.estadoFechas?.modo_reserva) === 1) {
            const auto = state.estadoFechas?.fecha_asignada_auto;
            if (!auto || !auto.permitido || !auto.fecha) {
                setStepError(2, auto?.motivo || "No es posible reservar en este momento.");
                return false;
            }
            if (fechaInput) fechaInput.value = auto.fecha;
            setStepError(2, "");
            return true;
        }

        const val = (fechaInput?.value || "").trim();
        if (!val) {
            setStepError(2, "Seleccione una fecha disponible en el calendario para continuar.");
            return false;
        }

        const info = state.estadoFechas?.cuposPorFecha?.[val];
        if (info && (!info.abierto || info.cupos_disponibles <= 0)) {
            setStepError(2, "La fecha seleccionada ya no cuenta con cupos disponibles. Elija otra fecha.");
            return false;
        }

        setStepError(2, "");
        return true;
    }

    // =========================================================================
    // PASO 3: REQUISITOS DINÁMICOS + DOCUMENTO CON COMPLEMENTO DINÁMICO + DATOS
    // =========================================================================
    async function cargarRequisitosServicio() {
        if (!state.servicio || !listaRequisitos || !requisitosContainer) return;

        const keyActual = String(state.servicio.id);
        if (state.requisitosCargadosPara === keyActual) return;

        while (listaRequisitos.firstChild) {
            listaRequisitos.removeChild(listaRequisitos.firstChild);
        }
        requisitosContainer.classList.add("hidden");
        state.tieneRequisitos = false;

        try {
            const resp = await fetch(`/api/servicios/${encodeURIComponent(keyActual)}/requisitos?t=${Date.now()}`, {
                headers: { Accept: "application/json" },
            });
            if (!resp.ok) throw new Error("Error cargando requisitos");

            const requisitos = await resp.json();
            state.requisitosCargadosPara = keyActual;

            if (!Array.isArray(requisitos) || requisitos.length === 0) {
                return;
            }

            state.tieneRequisitos = true;
            requisitosContainer.classList.remove("hidden");

            requisitos.forEach((req) => {
                const label = document.createElement("label");
                label.className = "flex items-start gap-2.5 rounded-xl border border-arena-200 bg-white p-3 cursor-pointer hover:border-salvia-500 transition";

                const chk = document.createElement("input");
                chk.type = "checkbox";
                chk.className = "req-checkbox mt-0.5 h-4 w-4 rounded border-slate-300 text-salvia-600 focus:ring-salvia-600";
                chk.dataset.id = String(req.id);
                chk.addEventListener("change", () => setStepError(3, ""));

                const texto = document.createElement("span");
                texto.className = "text-xs font-medium text-slate-800 leading-snug";
                texto.textContent = req.nombre ?? "";

                label.appendChild(chk);
                label.appendChild(texto);
                listaRequisitos.appendChild(label);
            });
        } catch (_error) {
            setStepError(3, "No fue posible cargar los requisitos del servicio. Intente nuevamente.");
        }
    }

    function obtenerSiglaDocumentoActual() {
        if (!tipoDocSelect) return "CI";
        const opt = tipoDocSelect.options[tipoDocSelect.selectedIndex];
        return (opt?.dataset?.sigla || "CI").toUpperCase();
    }

    function obtenerEtiquetaDocumentoActual() {
        if (!tipoDocSelect) return "CI";
        const opt = tipoDocSelect.options[tipoDocSelect.selectedIndex];
        return opt?.dataset?.etiqueta || obtenerSiglaDocumentoActual();
    }

    function sincronizarCampoComplemento(limpiarNumero = false) {
        const esCI = obtenerSiglaDocumentoActual() === "CI";

        if (limpiarNumero && ciInput) {
            ciInput.value = "";
        }

        if (esCI) {
            contenedorComplemento?.classList.remove("hidden");
            contenedorNumeroDoc?.classList.remove("sm:col-span-8");
            contenedorNumeroDoc?.classList.add("sm:col-span-5");
            ciHelp?.classList.remove("hidden");
            if (ciInput) ciInput.placeholder = "Ej. 12345678 (7 u 8 dígitos)";
        } else {
            contenedorComplemento?.classList.add("hidden");
            contenedorNumeroDoc?.classList.remove("sm:col-span-5");
            contenedorNumeroDoc?.classList.add("sm:col-span-8");
            ciHelp?.classList.add("hidden");
            if (ciExtInput) ciExtInput.value = "";
            if (ciInput) ciInput.placeholder = "Alfanumérico (5 a 20 caracteres)";
        }

        normalizarYValidarDocumento(false);
    }

    function normalizarYValidarDocumento(mostrarVacio = false) {
        if (!ciInput) return false;

        const esCI = obtenerSiglaDocumentoActual() === "CI";
        let valido = false;

        if (esCI) {
            ciInput.value = ciInput.value.replace(/\D/g, "").slice(0, 8);
            if (ciExtInput) {
                ciExtInput.value = ciExtInput.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase().slice(0, 5);
            }
            valido = /^\d{7,8}$/.test(ciInput.value);
            if (ciError) {
                ciError.textContent = "El número de CI debe contener entre 7 y 8 dígitos numéricos.";
            }
        } else {
            ciInput.value = ciInput.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase().slice(0, 20);
            if (ciExtInput) ciExtInput.value = "";
            valido = /^[A-Z0-9]{5,20}$/.test(ciInput.value);
            if (ciError) {
                ciError.textContent = "El documento debe contener entre 5 y 20 caracteres alfanuméricos.";
            }
        }

        if (ciError) {
            const mostrar = !valido && (mostrarVacio || ciInput.value.length > 0);
            ciError.classList.toggle("hidden", !mostrar);
        }

        return valido;
    }

    function actualizarAvisoPreferencial(mostrarModal = false) {
        if (!tipoPersonaSelect) return;
        const opt = tipoPersonaSelect.options[tipoPersonaSelect.selectedIndex];
        const sigla = opt?.dataset?.sigla || "G";
        const nombreCat = opt?.dataset?.nombre || opt?.textContent?.trim() || "";
        const esPreferencial = sigla !== "G";

        alertaPreferencial?.classList.toggle("hidden", !esPreferencial);

        if (esPreferencial && mostrarModal) {
            Swal.fire({
                icon: "warning",
                title: "Atención Preferencial",
                text: `Ha seleccionado "${nombreCat}". Debe presentar en ventanilla el documento original que acredite esta condición; de lo contrario su ficha será anulada.`,
                confirmButtonText: "Entendido, acepto",
                confirmButtonColor: "#458353",
            });
        }
    }

    function validarPaso3() {
        const checks = Array.from(document.querySelectorAll(".req-checkbox"));
        if (checks.length > 0 && !checks.every((c) => c.checked)) {
            setStepError(3, "Debe marcar todos los requisitos de la Declaración Jurada para continuar.");
            return false;
        }

        if (!normalizarYValidarDocumento(true)) {
            setStepError(3, "Revise el número de documento de identidad.");
            ciInput?.focus();
            return false;
        }

        const n = (nombreInput?.value || "").trim();
        const ap = (apPaternoInput?.value || "").trim();
        const am = (apMaternoInput?.value || "").trim();

        if (!SOLO_LETRAS_REGEX.test(n) || !SOLO_LETRAS_REGEX.test(ap)) {
            setStepError(3, "Ingrese sus nombres y apellido paterno utilizando únicamente letras.");
            return false;
        }

        if (am !== "" && !SOLO_LETRAS_REGEX.test(am)) {
            setStepError(3, "El apellido materno solo debe contener letras.");
            return false;
        }

        const correo = (emailInput?.value || "").trim();
        if (!correo || !emailInput?.checkValidity()) {
            setStepError(3, "Ingrese un correo electrónico válido para recibir el código OTP.");
            emailInput?.focus();
            return false;
        }

        setStepError(3, "");
        return true;
    }

    // =========================================================================
    // PASO 4: RESUMEN CON textContent + TURNSTILE
    // =========================================================================
    function poblarResumenConfirmacion() {
        const suc = obtenerSucursalSeleccionada();
        const optAtencion = tipoPersonaSelect?.options[tipoPersonaSelect.selectedIndex];
        const siglaDoc = obtenerSiglaDocumentoActual();
        const etiquetaDoc = obtenerEtiquetaDocumentoActual();
        const numDoc = (ciInput?.value || "").trim();
        const compDoc = siglaDoc === "CI" ? (ciExtInput?.value || "").trim() : "";

        const nombreCompleto = [
            (nombreInput?.value || "").trim(),
            (apPaternoInput?.value || "").trim(),
            (apMaternoInput?.value || "").trim(),
        ]
            .filter(Boolean)
            .join(" ");

        const fechaVal = (fechaInput?.value || "").trim();
        const infoCupo = state.estadoFechas?.cuposPorFecha?.[fechaVal];
        const horarioTxt = infoCupo ? ` (${infoCupo.hora_inicio} a ${infoCupo.hora_fin})` : "";

        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val || "—";
        };

        setTxt("resumen-sucursal", `${suc.nombre || "Oficina Central"} · Distrito ${suc.departamento}`);
        setTxt("resumen-servicio", state.servicio ? `${state.servicio.nombre} (${state.servicio.codigo})` : "—");
        setTxt("resumen-fecha", `${formatearFechaHumana(fechaVal)}${horarioTxt}`);
        setTxt("resumen-atencion", optAtencion?.dataset?.nombre || optAtencion?.textContent?.trim() || "General");
        setTxt("resumen-ciudadano", nombreCompleto);
        setTxt("resumen-documento", compDoc ? `${etiquetaDoc}: ${numDoc} - ${compDoc}` : `${etiquetaDoc}: ${numDoc}`);
        setTxt("resumen-email", (emailInput?.value || "").trim().toLowerCase());
    }

    const turnstileWidget = document.getElementById("turnstile-widget");
    let turnstileWaitTimer = null;

    function obtenerTokenTurnstile() {
        const turnstileInput = form.querySelector('[name="cf-turnstile-response"]');
        const domToken =
            turnstileInput && typeof turnstileInput.value === "string"
                ? turnstileInput.value.trim()
                : "";

        let apiToken = "";
        if (
            state.turnstileWidgetId !== null &&
            window.turnstile &&
            typeof window.turnstile.getResponse === "function"
        ) {
            try {
                const resp = window.turnstile.getResponse(state.turnstileWidgetId);
                if (typeof resp === "string") {
                    apiToken = resp.trim();
                }
            } catch (_e) {
                apiToken = "";
            }
        }

        if (domToken || apiToken) {
            state.turnstileDomSynced = true;
        } else if (state.turnstileDomSynced) {
            // Si ya estuvo sincronizado y el widget limpió el token (expiración/reset), invalidar estado local
            state.turnstileToken = "";
            state.turnstileDomSynced = false;
        }

        return apiToken || domToken || state.turnstileToken || "";
    }

    function tieneTurnstileValido() {
        return obtenerTokenTurnstile().length > 0;
    }

    function actualizarBotonFinal() {
        if (!btnRegistrar || state.enviando) return;
        btnRegistrar.disabled = !tieneTurnstileValido();
    }

    function manejarTurnstileExito(token) {
        state.turnstileToken = typeof token === "string" ? token.trim() : "";
        const turnstileInput = form.querySelector('[name="cf-turnstile-response"]');
        if (turnstileInput && state.turnstileToken && !turnstileInput.value) {
            turnstileInput.value = state.turnstileToken;
        }
        setStepError(4, "");
        actualizarBotonFinal();
    }

    function manejarTurnstileInvalido(mensaje = "") {
        state.turnstileToken = "";
        state.turnstileDomSynced = false;
        const turnstileInput = form.querySelector('[name="cf-turnstile-response"]');
        if (turnstileInput) {
            turnstileInput.value = "";
        }
        if (mensaje && state.step === 4) {
            setStepError(4, mensaje);
        }
        actualizarBotonFinal();
    }

    turnstileBridge.onSuccess = manejarTurnstileExito;
    turnstileBridge.onInvalidated = manejarTurnstileInvalido;

    function renderizarTurnstileExplicito() {
        if (!turnstileWidget) return false;
        if (state.turnstileWidgetId !== null) return true;

        const sitekey = (turnstileWidget.dataset.sitekey || "").trim();
        if (!sitekey) {
            setStepError(4, "La verificación de seguridad no está disponible en este momento.");
            actualizarBotonFinal();
            return true;
        }

        if (!window.turnstile || typeof window.turnstile.render !== "function") {
            return false;
        }

        // Si existiera un iframe previo por restauración del navegador, limpiamos contenedor
        while (turnstileWidget.firstChild) {
            turnstileWidget.removeChild(turnstileWidget.firstChild);
        }

        state.turnstileWidgetId = window.turnstile.render(turnstileWidget, {
            sitekey,
            theme: "light",
            callback: (token) => manejarTurnstileExito(token),
            "expired-callback": () =>
                manejarTurnstileInvalido("La verificación de seguridad expiró. Por favor, márquela nuevamente."),
            "error-callback": () =>
                manejarTurnstileInvalido("No se pudo completar la verificación de seguridad. Intente de nuevo."),
            "timeout-callback": () =>
                manejarTurnstileInvalido("El tiempo de verificación agotó su espera. Vuelva a intentarlo."),
        });

        actualizarBotonFinal();
        return true;
    }

    function asegurarTurnstileRenderizado() {
        if (renderizarTurnstileExplicito()) {
            if (turnstileWaitTimer) {
                clearInterval(turnstileWaitTimer);
                turnstileWaitTimer = null;
            }
            return;
        }

        if (turnstileWaitTimer) return;

        let intentos = 0;
        turnstileWaitTimer = setInterval(() => {
            intentos += 1;
            if (renderizarTurnstileExplicito() || intentos >= 100) {
                clearInterval(turnstileWaitTimer);
                turnstileWaitTimer = null;
            }
        }, 150);
    }

    // Respaldo reactivo mientras el ciudadano permanece en el Paso 4
    setInterval(() => {
        if (state.step === 4 && !state.enviando) {
            actualizarBotonFinal();
        }
    }, 350);

    // =========================================================================
    // EVENT LISTENERS
    // =========================================================================
    tarjetasServicios.forEach((card) => {
        card.addEventListener("click", () => seleccionarServicioCard(card, false));
    });

    buscadorServicios?.addEventListener("input", filtrarServiciosEnTiempoReal);

    if (sucursalInput && sucursalInput.tagName === "SELECT") {
        sucursalInput.addEventListener("change", () => {
            sincronizarEncabezadoSucursal();
            if (fechaInput) fechaInput.value = "";
            actualizarPanelCupoFecha("");
        });
    }

    codApostillaInput?.addEventListener("input", function () {
        this.value = this.value.replace(/[^A-Za-z0-9\-]/g, "").toUpperCase();
        setStepError(1, "");
    });

    fecApostillaInput?.addEventListener("change", () => {
        if (fechaInput) fechaInput.value = "";
        setStepError(1, "");
    });

    btnStep1Next?.addEventListener("click", async () => {
        if (!validarPaso1()) return;

        if (state.servicio?.requiereCodigo) {
            const codigo = (codApostillaInput?.value || "").trim().toUpperCase();
            const textoOriginal = btnStep1Next.textContent;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

            btnStep1Next.disabled = true;
            btnStep1Next.textContent = "Verificando...";

            try {
                const resp = await fetch("/reserva/verificar-codigo-apostilla", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                    body: JSON.stringify({ codigo_apostilla: codigo }),
                });

                if (resp.ok) {
                    const data = await resp.json();
                    if (data && data.disponible === false) {
                        const msg = data.message || "El código ingresado ya no está disponible.";
                        setStepError(1, msg);
                        Swal.fire({
                            icon: "info",
                            title: "Código ya utilizado",
                            text: msg,
                            confirmButtonText: "Entendido",
                            confirmButtonColor: "#458353",
                        });
                        codApostillaInput?.focus();
                        return;
                    }
                }
                // Fail-open controlado ante errores de red o 429: Paso 3 y Paso 4 siguen protegiendo el código.
            } catch (_err) {
                // Continuar al Paso 2 sin bloquear por error transitorio de red
            } finally {
                btnStep1Next.disabled = false;
                btnStep1Next.textContent = textoOriginal;
            }
        }

        irAPaso(2);
        await cargarCalendarioServicio(true);
    });

    btnStep2Next?.addEventListener("click", async () => {
        if (!validarPaso2()) return;
        irAPaso(3);
        await cargarRequisitosServicio();
    });

    btnStep3Next?.addEventListener("click", async () => {
        if (!validarPaso3()) return;

        const textoOriginal = btnStep3Next.textContent;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
        const esCI = obtenerSiglaDocumentoActual() === "CI";

        btnStep3Next.disabled = true;
        btnStep3Next.textContent = "Verificando...";

        try {
            const resp = await fetch("/reserva/verificar-disponibilidad-documento", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({
                    tipo_documento_id: Number(tipoDocSelect?.value || 0),
                    ci: (ciInput?.value || "").trim(),
                    ci_ext: esCI ? (ciExtInput?.value || "").trim() : "",
                    codigo_apostilla: state.servicio?.requiereCodigo
                        ? (codApostillaInput?.value || "").trim()
                        : "",
                    email: (emailInput?.value || "").trim().toLowerCase(),
                }),
            });

            if (resp.ok) {
                const data = await resp.json();
                if (data && data.disponible === false) {
                    const msg = data.message || "No es posible continuar con el documento ingresado.";
                    setStepError(3, msg);
                    Swal.fire({
                        icon: "info",
                        title: "Trámite no disponible",
                        text: msg,
                        confirmButtonText: "Entendido",
                        confirmButtonColor: "#458353",
                    });
                    return;
                }
            }
            // Fail-open controlado en errores de red o 429: el Paso 4 (Turnstile + backend) sigue siendo fuente de verdad.
        } catch (_err) {
            // Continuar al Paso 4 sin bloquear por error transitorio de red
        } finally {
            btnStep3Next.disabled = false;
            btnStep3Next.textContent = textoOriginal;
        }

        irAPaso(4);
    });

    document.querySelectorAll("[data-go-step]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const target = Number(btn.getAttribute("data-go-step"));
            if (target >= 1 && target <= 4) {
                irAPaso(target);
            }
        });
    });

    tipoDocSelect?.addEventListener("change", () => sincronizarCampoComplemento(true));
    ciInput?.addEventListener("input", () => normalizarYValidarDocumento(false));
    ciExtInput?.addEventListener("input", () => normalizarYValidarDocumento(false));
    tipoPersonaSelect?.addEventListener("change", () => actualizarAvisoPreferencial(true));

    document.querySelectorAll(".solo-letras").forEach((inp) => {
        inp.addEventListener("input", () => {
            inp.value = inp.value
                .replace(/[^A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]/g, "")
                .replace(/\s{2,}/g, " ")
                .replace(/^\s/, "")
                .toUpperCase();
        });
    });

    form.addEventListener("submit", (e) => {
        if (obtenerSiglaDocumentoActual() !== "CI" && ciExtInput) {
            ciExtInput.value = "";
        }

        if (!validarPaso1()) {
            e.preventDefault();
            irAPaso(1);
            return;
        }
        if (!validarPaso2()) {
            e.preventDefault();
            irAPaso(2);
            return;
        }
        if (!validarPaso3()) {
            e.preventDefault();
            irAPaso(3);
            return;
        }
        if (!tieneTurnstileValido()) {
            e.preventDefault();
            setStepError(4, "Por favor, complete el desafío de seguridad Cloudflare Turnstile.");
            return;
        }

        state.enviando = true;
        if (btnRegistrar) {
            btnRegistrar.disabled = true;
            btnRegistrar.textContent = "Enviando código...";
        }
    });

    // =========================================================================
    // INICIALIZACIÓN / RESTAURACIÓN DE ESTADO (old input)
    // =========================================================================
    sincronizarEncabezadoSucursal();
    sincronizarCampoComplemento(false);
    actualizarAvisoPreferencial(false);

    const oldServicioId = root.dataset.oldServicio || "";
    if (oldServicioId) {
        const cardPrev = tarjetasServicios.find((c) => c.dataset.id === oldServicioId);
        if (cardPrev) {
            seleccionarServicioCard(cardPrev, true);
            cargarCalendarioServicio(true);
            cargarRequisitosServicio();
        }
    } else if (tarjetasServicios.length === 1) {
        seleccionarServicioCard(tarjetasServicios[0], false);
    }
});
