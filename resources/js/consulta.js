import Swal from "sweetalert2";

function safeStr(val) {
    return (val ?? "").toString();
}

function soloFecha(iso) {
    return safeStr(iso).slice(0, 10);
}

function fechaConDia(iso) {
    const ymd = soloFecha(iso);
    if (!ymd) return "—";
    const d = new Date(`${ymd}T12:00:00`);
    if (Number.isNaN(d.getTime())) return ymd;
    return d.toLocaleDateString("es-BO", {
        weekday: "long",
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
}

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("consultaForm");
    if (!form) return;

    const tipoDocSelector = document.getElementById("tipo_documento_selector");
    const ciInput = document.getElementById("ci");
    const ciExtInput = document.getElementById("ci_ext");
    const numeroCol = document.getElementById("consulta-numero-col");
    const complementoCol = document.getElementById("consulta-complemento-col");
    const ayudaExt = document.getElementById("ayuda-ext");
    const ciError = document.getElementById("ci-error");
    const btnBuscar = document.getElementById("btn-buscar-consulta");

    const formSection = document.getElementById("form-section");
    const resultSection = document.getElementById("result-section");
    const nuevaBusquedaBtn = document.getElementById("nuevaBusquedaBtn");
    const btnDescargarPdf = document.getElementById("btnDescargarPdf");

    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    const token = tokenMeta ? tokenMeta.getAttribute("content") : "";

    function mostrarErrorCampo(mensaje = "") {
        if (!ciError) return;
        if (mensaje) {
            ciError.textContent = mensaje;
            ciError.classList.remove("hidden");
        } else {
            ciError.textContent = "";
            ciError.classList.add("hidden");
        }
    }

    function sincronizarComplemento(limpiarDocumento = false) {
        const esCI = !tipoDocSelector || tipoDocSelector.value === "CI";

        if (limpiarDocumento && ciInput) {
            ciInput.value = "";
        }

        if (esCI) {
            complementoCol?.classList.remove("hidden");
            numeroCol?.classList.remove("sm:col-span-8");
            numeroCol?.classList.add("sm:col-span-5");
            ayudaExt?.classList.remove("hidden");
            if (ciInput) ciInput.placeholder = "Ej. 12345678";
        } else {
            complementoCol?.classList.add("hidden");
            numeroCol?.classList.remove("sm:col-span-5");
            numeroCol?.classList.add("sm:col-span-8");
            ayudaExt?.classList.add("hidden");
            if (ciExtInput) ciExtInput.value = "";
            if (ciInput) ciInput.placeholder = "Ingrese Pasaporte / C. EXT.";
        }

        mostrarErrorCampo("");
    }

    tipoDocSelector?.addEventListener("change", () => sincronizarComplemento(true));

    ciInput?.addEventListener("input", () => {
        const esCI = !tipoDocSelector || tipoDocSelector.value === "CI";
        if (esCI) {
            ciInput.value = ciInput.value.replace(/\D/g, "").slice(0, 8);
        } else {
            ciInput.value = ciInput.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase().slice(0, 20);
            if (ciExtInput) ciExtInput.value = "";
        }
        mostrarErrorCampo("");
    });

    ciExtInput?.addEventListener("input", () => {
        ciExtInput.value = ciExtInput.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase().slice(0, 5);
    });

    sincronizarComplemento(false);

    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        const tipo = tipoDocSelector ? tipoDocSelector.value : "CI";
        const esCI = tipo === "CI";

        if (!esCI && ciExtInput) {
            ciExtInput.value = "";
        }

        const ci = (ciInput?.value || "").trim().toUpperCase();
        const ciExt = esCI ? (ciExtInput?.value || "").trim().toUpperCase() : "";

        if (esCI && !/^\d{5,8}$/.test(ci)) {
            mostrarErrorCampo("El número de CI debe contener entre 5 y 8 dígitos numéricos.");
            ciInput?.focus();
            return;
        }

        if (!esCI && !/^[A-Z0-9]{5,20}$/.test(ci)) {
            mostrarErrorCampo("El documento debe contener entre 5 y 20 caracteres alfanuméricos.");
            ciInput?.focus();
            return;
        }

        mostrarErrorCampo("");

        if (btnBuscar) {
            btnBuscar.disabled = true;
            btnBuscar.textContent = "Consultando...";
        }

        try {
            const formData = new FormData();
            formData.append("ci", ci);
            formData.append("tipo_documento", tipo);
            if (esCI && ciExt) {
                formData.append("ci_ext", ciExt);
            }

            const resp = await fetch(form.getAttribute("action"), {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": token,
                    Accept: "application/json",
                },
                body: formData,
            });

            if (resp.status === 429) {
                throw new Error("Demasiadas consultas seguidas. Espere un minuto e intente nuevamente.");
            }
            if (!resp.ok) {
                throw new Error("No fue posible conectar con el servidor de consultas.");
            }

            const data = await resp.json();

            if (!data.success) {
                Swal.fire({
                    icon: "info",
                    title: "Sin resultados",
                    text: data.message || "No se encontró ninguna reserva para el documento ingresado.",
                    confirmButtonColor: "#458353",
                });
                return;
            }

            const p = data.persona || {};
            const f = data.ficha || {};
            const estado = safeStr(data.estado || "Pendiente").trim();
            const estadoLower = estado.toLowerCase();

            const nombreCompleto = [p.nombre, p.apellido_paterno, p.apellido_materno]
                .filter(Boolean)
                .join(" ");

            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val;
            };

            setText("res-nombre", nombreCompleto || "—");
            setText("res-label-doc", `Documento (${p.tipo_documento || "CI"})`);
            setText("res-ci", [p.ci, p.ci_ext].filter(Boolean).join(" - ") || "—");
            setText("res-servicio", safeStr(f.servicio) || "—");
            setText(
                "res-sucursal",
                f.sucursal ? `${f.sucursal} (${f.departamento || "Cochabamba"})` : "Oficina Central"
            );
            setText("res-fecha", fechaConDia(f.fecha_reserva));
            setText("res-hora", f.hora_atencion ? `Hora estimada: ${f.hora_atencion}` : "");
            setText("res-ficha", safeStr(f.numero_ficha) || "—");

            const resEstado = document.getElementById("res-estado");
            if (resEstado) {
                resEstado.textContent = estado;
                resEstado.classList.remove(
                    "estado-pill-pendiente",
                    "estado-pill-atendido",
                    "estado-pill-cancelado"
                );
                if (estadoLower === "atendido") {
                    resEstado.classList.add("estado-pill-atendido");
                } else if (estadoLower === "cancelado" || estadoLower === "anulado") {
                    resEstado.classList.add("estado-pill-cancelado");
                } else {
                    resEstado.classList.add("estado-pill-pendiente");
                }
            }

            if (btnDescargarPdf) {
                if (estadoLower === "pendiente" && f.pdf_url) {
                    btnDescargarPdf.href = f.pdf_url;
                    btnDescargarPdf.classList.remove("hidden");
                    btnDescargarPdf.classList.add("inline-flex");
                } else {
                    btnDescargarPdf.removeAttribute("href");
                    btnDescargarPdf.classList.add("hidden");
                    btnDescargarPdf.classList.remove("inline-flex");
                }
            }

            formSection?.classList.add("hidden");
            resultSection?.classList.remove("hidden");
        } catch (err) {
            Swal.fire({
                icon: "error",
                title: "Error de consulta",
                text: err?.message || "Ocurrió un inconveniente al consultar la reserva.",
                confirmButtonColor: "#458353",
            });
        } finally {
            if (btnBuscar) {
                btnBuscar.disabled = false;
                btnBuscar.textContent = "Consultar Reserva";
            }
        }
    });

    nuevaBusquedaBtn?.addEventListener("click", () => {
        form.reset();
        sincronizarComplemento(true);
        resultSection?.classList.add("hidden");
        formSection?.classList.remove("hidden");
        ciInput?.focus();
    });
});
