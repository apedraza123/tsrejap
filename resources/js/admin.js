// resources/js/admin.js
// Interacciones declarativas del panel Administrativo y de Operadores
// Separación estricta: sin código inline en Blade ni innerHTML inseguro

document.addEventListener("DOMContentLoaded", () => {
    // 1. Barra lateral colapsable (Panel Admin en móviles/tablets)
    const sidebar = document.getElementById("admin-sidebar");
    const backdrop = document.getElementById("admin-sidebar-backdrop");

    function closeSidebar() {
        sidebar?.classList.remove("is-open");
        backdrop?.classList.remove("is-open");
    }

    function toggleSidebar() {
        const willOpen = !sidebar?.classList.contains("is-open");
        sidebar?.classList.toggle("is-open", Boolean(willOpen));
        backdrop?.classList.toggle("is-open", Boolean(willOpen));
    }

    document.querySelectorAll("[data-sidebar-toggle]").forEach((btn) => {
        btn.addEventListener("click", toggleSidebar);
    });
    document.querySelectorAll("[data-sidebar-close]").forEach((btn) => {
        btn.addEventListener("click", closeSidebar);
    });
    backdrop?.addEventListener("click", closeSidebar);

    // 2. Navegación móvil colapsable (Panel Operador)
    const opMobileNav = document.getElementById("operador-mobile-nav");
    document.querySelectorAll("[data-mobile-nav-toggle]").forEach((btn) => {
        btn.addEventListener("click", () => {
            if (!opMobileNav) return;
            const hidden = opMobileNav.classList.toggle("hidden");
            btn.setAttribute("aria-expanded", hidden ? "false" : "true");
        });
    });

    // 3. Gestor declarativo de modales (Auditoría OTP, Prioridades, etc.)
    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add("is-open");
        document.body.classList.add("overflow-hidden");
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove("is-open");
        if (!document.querySelector(".adm-modal-overlay.is-open")) {
            document.body.classList.remove("overflow-hidden");
        }
    }

    document.addEventListener("click", (ev) => {
        const openBtn = ev.target.closest("[data-modal-open]");
        if (openBtn) {
            ev.preventDefault();
            openModal(openBtn.dataset.modalOpen);
            return;
        }

        const closeBtn = ev.target.closest("[data-modal-close]");
        if (closeBtn) {
            ev.preventDefault();
            closeModal(closeBtn.dataset.modalClose);
            return;
        }

        if (ev.target.classList?.contains("adm-modal-overlay") && ev.target.id) {
            closeModal(ev.target.id);
        }
    });

    document.addEventListener("keydown", (ev) => {
        if (ev.key === "Escape") {
            closeSidebar();
            document.querySelectorAll(".adm-modal-overlay.is-open").forEach((m) => {
                if (m.id) closeModal(m.id);
            });
        }
    });

    // 4. Confirmación segura para formularios destructivos (reemplaza onsubmit="return confirm(...)")
    document.querySelectorAll("form[data-confirm]").forEach((form) => {
        form.addEventListener("submit", (ev) => {
            if (form.dataset.confirmed === "1") return;
            ev.preventDefault();

            const msg = form.dataset.confirm || "¿Confirma ejecutar esta acción?";

            if (window.Swal) {
                window.Swal.fire({
                    icon: "warning",
                    title: "Confirmar acción",
                    text: msg,
                    showCancelButton: true,
                    confirmButtonText: "Sí, continuar",
                    cancelButtonText: "Cancelar",
                    confirmButtonColor: "#458353",
                }).then((res) => {
                    if (res.isConfirmed) {
                        form.dataset.confirmed = "1";
                        form.submit();
                    }
                });
            } else if (window.confirm(msg)) {
                form.dataset.confirmed = "1";
                form.submit();
            }
        });
    });

    // 5. Toggles declarativos de secciones (ej. Servicios -> requiere_codigo_externo)
    document.querySelectorAll("input[type='checkbox'][data-toggle-section]").forEach((chk) => {
        const selector = chk.dataset.toggleSection;
        const target = selector ? document.querySelector(selector) : null;
        if (!target) return;

        const sync = () => {
            target.classList.toggle("hidden", !chk.checked);
        };
        chk.addEventListener("change", sync);
        sync();
    });

    // 6. Sanitización alfanumérica en mayúsculas (ej. verify_code)
    document.querySelectorAll("[data-alnum-upper]").forEach((inp) => {
        inp.addEventListener("input", () => {
            inp.value = inp.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase();
        });
    });

    // 7. Configuración Global: visibilidad de días hábiles según modo_reserva
    const modoReserva = document.getElementById("modo_reserva");
    const divDiasVisibles = document.getElementById("div_dias_visibles");
    if (modoReserva && divDiasVisibles) {
        const syncModo = () => {
            divDiasVisibles.classList.toggle("hidden", modoReserva.value === "1");
        };
        modoReserva.addEventListener("change", syncModo);
        syncModo();
    }

    // 8. Reglas por Fecha (workdays/_form.blade.php): validación horaria
    const workdayForm = document.querySelector("form[data-workday-form]");
    if (workdayForm) {
        const apRes = document.getElementById("hora_apertura_reserva");
        const ciRes = document.getElementById("hora_cierre_reserva");
        const errRes = document.getElementById("error-horas-reserva");
        const iniAt = document.getElementById("hora_inicio");
        const finAt = document.getElementById("corte_hora");
        const errAt = document.getElementById("error-horas");
        const submitBtn = workdayForm.querySelector("button[type='submit']");

        const validarHoras = () => {
            const badReserva = Boolean(apRes?.value && ciRes?.value && ciRes.value <= apRes.value);
            const badAtencion = Boolean(iniAt?.value && finAt?.value && finAt.value <= iniAt.value);

            errRes?.classList.toggle("hidden", !badReserva);
            errAt?.classList.toggle("hidden", !badAtencion);

            if (submitBtn) {
                submitBtn.disabled = badReserva || badAtencion;
            }
        };

        [apRes, ciRes, iniAt, finAt].forEach((el) => el?.addEventListener("change", validarHoras));
        validarHoras();
    }

    // 9. Exportación CSV y PDF en Reportes (admin/fichas/reporte.blade.php)
    const reporteConfig = document.getElementById("admin-reporte-config");
    if (reporteConfig) {
        const exportarReporte = (tipo) => {
            const params = new URLSearchParams({
                nivel: document.querySelector("select[name='nivel']")?.value || "fecha",
                fecha_desde: document.querySelector("input[name='fecha_desde']")?.value || "",
                fecha_hasta: document.querySelector("input[name='fecha_hasta']")?.value || "",
                servicio_id: document.querySelector("select[name='servicio_id']")?.value || "",
                tipo_persona: document.querySelector("select[name='tipo_persona']")?.value || "",
            });

            const baseUrl = tipo === "csv" ? reporteConfig.dataset.urlCsv : reporteConfig.dataset.urlPdf;
            if (baseUrl) {
                window.location.href = `${baseUrl}?${params.toString()}`;
            }
        };

        document.getElementById("btnReporteCsv")?.addEventListener("click", () => exportarReporte("csv"));
        document.getElementById("btnReportePdf")?.addEventListener("click", () => exportarReporte("pdf"));
    }

    // 10. Formulario público de verificación de comprobante por código
    const formVerificar = document.getElementById("form-verificar-codigo");
    if (formVerificar) {
        formVerificar.addEventListener("submit", (ev) => {
            ev.preventDefault();
            const input = document.getElementById("code");
            const code = (input?.value || "").trim().toUpperCase();
            if (!code) return;
            const baseUrl = (formVerificar.dataset.baseUrl || "/verificar").replace(/\/+$/, "");
            window.location.href = `${baseUrl}/${encodeURIComponent(code)}`;
        });
    }
});
