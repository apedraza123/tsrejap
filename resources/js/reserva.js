// ===== Imports (Vite) =====
import flatpickr from "flatpickr";
import "flatpickr/dist/themes/light.css";
import { Spanish } from "flatpickr/dist/l10n/es.js";
import Swal from "sweetalert2";

// Localiza flatpickr
flatpickr.localize(Spanish);

// ===== Helpers calendario =====
function esFeriado(feriados, iso) {
  const md = iso.slice(5);
  return feriados.includes(iso) || feriados.includes(md);
}

function disableFnFactory(data, emisionLimit = null, muerteLimit = null) {
  return function (date) {
    const offset = date.getTimezoneOffset() * 60000;
    const localDate = new Date(date.getTime() - offset);
    const iso = localDate.toISOString().slice(0, 10);
    const dow = date.getDay();

    if (emisionLimit) {
        const limitDate = new Date(emisionLimit);
        limitDate.setHours(0,0,0,0);
        if (date < limitDate) return true; 
    }
    if (muerteLimit && date > muerteLimit) return true;   

    if (data.fechasLlenas.includes(iso)) return true;
    if (data.fechasDesbloqueadas.includes(iso)) return false;
    if (Object.prototype.hasOwnProperty.call(data.fechasBloqueadas, iso)) {
        return true;
    }
    
    if (esFeriado(data.feriados, iso) || data.diasBloqueadosSemana.includes(dow)) return true;
    return false;
  };
}

function painterFactory(data) {
  return function (_dObj, _dStr, _fp, dayElem) {
    const date = dayElem.dateObj;
    const offset = date.getTimezoneOffset() * 60000;
    const localDate = new Date(date.getTime() - offset);
    const iso = localDate.toISOString().split("T")[0];
    const dow = date.getDay();

    dayElem.style.backgroundColor = "";
    dayElem.style.color = "";
    dayElem.title = "";

    if (data.fechasLlenas.includes(iso)) {
      dayElem.style.backgroundColor = "#f87171";
      dayElem.style.color = "#fff";
      dayElem.title = "Límite de fichas alcanzado";
      return;
    }

    if (data.fechasDesbloqueadas.includes(iso)) {
      dayElem.title = "Desbloqueado por administrador";
      return;
    }

    const esFD = esFeriado(data.feriados, iso) || data.diasBloqueadosSemana.includes(dow);
    // CORRECCIÓN: Manejo como Objeto y aprovechamiento del motivo
    if (Object.prototype.hasOwnProperty.call(data.fechasBloqueadas, iso)) {
      dayElem.style.backgroundColor = esFD ? "#2563eb" : "#16a34a";
      dayElem.style.color = "#fff";
      dayElem.title = data.fechasBloqueadas[iso]; // <- UX mejorada
      return;
    }
    

    if (esFD) {
      dayElem.style.backgroundColor = "#2563eb";
      dayElem.style.color = "#fff";
      dayElem.title = esFeriado(data.feriados, iso) ? "Feriado" : "Bloqueado por horario";
    }
  };
}

let calendario = null;

async function mostrarCalendarioActualizado(servicioId) {
  if (!servicioId) return;

  const fEmision = document.getElementById("fecha_emision_apostilla");
  const seccionApos = document.getElementById("seccion-apostilla-dinamica");
  
  let minD = "today"; 
  let maxD = null;

  if (fEmision && fEmision.value && seccionApos.style.display !== 'none') {
    minD = fEmision.value + "T00:00:00"; 
    let dE = new Date(minD);
    maxD = new Date(dE.getTime() + (120 * 60 * 60 * 1000));
    if (maxD.getHours() < 12) {
        maxD.setDate(maxD.getDate() - 1);
    }
  }

  try {
      const res = await fetch(`/api/estado-fechas/${servicioId}?_=${Date.now()}`);
      if (!res.ok) throw new Error("Error en la respuesta del servidor");
      const data = await res.json();

      if (!calendario) {
        calendario = flatpickr("#fecha", {
          dateFormat: "Y-m-d",
          minDate: minD,
          maxDate: maxD,
          disable: [disableFnFactory(data, minD === "today" ? null : minD, maxD)],
          onDayCreate: painterFactory(data),
          locale: Spanish
        });
      } else {
        calendario.set("minDate", minD);
        calendario.set("maxDate", maxD);
        const disableFunc = disableFnFactory(data, minD === "today" ? null : minD, maxD);
        calendario.set("disable", [disableFunc]);
        calendario.redraw();
      }
  } catch (error) {
      console.error("Error cargando fechas:", error);
      Swal.fire({
          icon: "error",
          title: "Error de conexión",
          text: "No se pudieron cargar las fechas disponibles. Por favor, revise su conexión o intente seleccionar el servicio nuevamente."
      });
  }
}

// ===== NUEVA FUNCIÓN CENTRALIZADA DE ESTADO DEL BOTÓN =====
// (Para que el Turnstile la llame automáticamente, asegúrate de tener data-callback="actualizarEstadoBoton" en el div del captcha en tu Blade)
window.actualizarEstadoBoton = function() {
    const btn = document.getElementById("btn-registrar");
    if (!btn) return;

    // 1. Validar Requisitos (Soporta servicios sin requisitos)
    const checks = document.querySelectorAll(".req-checkbox");
    const requisitosOk = checks.length === 0 || Array.from(checks).every(cb => cb.checked);

    // 2. Validar CI
    const ciInput = document.getElementById("ci");
    const errorText = document.getElementById("ci-error");
    const ciOk = ciInput && ciInput.value.trim().length > 0 && errorText && errorText.style.display === "none";

    // 3. Validar Fecha
    const fechaInput = document.getElementById("fecha");
    const fechaOk = fechaInput && fechaInput.value.trim() !== "";

    // 4. Validar Email
    const emailInput = document.getElementById("email");
    const emailOk = emailInput && emailInput.checkValidity() && emailInput.value.trim() !== "";

    // 5. Validar Turnstile
    const turnstileInput = document.querySelector('[name="cf-turnstile-response"]');
    const turnstileOk = turnstileInput && turnstileInput.value.trim() !== "";

    // Habilitamos el botón solo si todo es correcto
    btn.disabled = !(requisitosOk && ciOk && fechaOk && emailOk && turnstileOk);
};

// ===== Validaciones =====
function validarRequisitos() {
  const checks = document.querySelectorAll(".req-checkbox");
  const todosMarcados = checks.length === 0 || Array.from(checks).every(cb => cb.checked);
  
  const campos = ["#nombre", "#apellido_paterno", "#apellido_materno", "#tipo_documento", "#ci", "#ci_ext", "#tipo_persona_id", "#email"]
    .map(s => document.querySelector(s)).filter(Boolean);

  if (todosMarcados) {
    campos.forEach(i => (i.disabled = false));
    document.getElementById("fecha-container").style.display = "block";
    validarCI(document.getElementById("ci"), document.getElementById("ci-error"));
  } else {
    campos.forEach(i => (i.disabled = true));
    document.getElementById("fecha-container").style.display = "none";
  }

  window.actualizarEstadoBoton();
}

function validarCI(ciInput, errorText) {
    const tipoSelect = document.getElementById("tipo_documento");
    const tipoDoc = tipoSelect.options[tipoSelect.selectedIndex]?.dataset?.sigla || "CI"; 
    
    const extInput = document.getElementById("ci_ext");
    const helpText = document.getElementById("ci-help");
    
    let esValido = false;

    if (tipoDoc === "CI") {
        ciInput.value = ciInput.value.replace(/\D/g, "");
        if (ciInput.value.length > 8) ciInput.value = ciInput.value.slice(0, 8);
        
        esValido = ciInput.value.length >= 7 && ciInput.value.length <= 8;
        
        if(extInput) {
            extInput.style.display = ciInput.value.trim() !== "" ? "block" : "none";
            if (ciInput.value.trim() === "") extInput.value = "";
        }
        if(helpText) helpText.style.display = "block";
        if(errorText) errorText.textContent = "El CI debe tener entre 7 y 8 dígitos numéricos.";

    } else {
        ciInput.value = ciInput.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase();
        if (ciInput.value.length > 20) ciInput.value = ciInput.value.slice(0, 20);
        
        esValido = ciInput.value.length >= 5; 
        
        if(extInput) {
            extInput.style.display = "none";
            extInput.value = "";
        }
        if(helpText) helpText.style.display = "none";
        if(errorText) errorText.textContent = "El documento debe tener al menos 5 caracteres (letras y números).";
    }

    if (esValido) {
        if (errorText) errorText.style.display = "none";
    } else {
        if (errorText) errorText.style.display = ciInput.value.length > 0 ? "block" : "none";
    }

    window.actualizarEstadoBoton();
}

async function cargarRequisitosPorServicio(servicioId) {
    const cont = document.getElementById("requisitos-container");
    const list = document.getElementById("lista-requisitos");
    
    if (list) list.innerHTML = ""; 
    if (cont) cont.style.display = "none";

    if (!servicioId) return;

    try {
        const res = await fetch(`/api/servicios/${servicioId}/requisitos?t=${Date.now()}`);
        if (!res.ok) throw new Error("Error obteniendo requisitos");
        const requisitos = await res.json();

        if (!Array.isArray(requisitos) || requisitos.length === 0) {
            validarRequisitos();
            return;
        }

        list.innerHTML = ""; 
        cont.style.display = "block";

        requisitos.forEach((req) => {
            const id = `req_${req.id}`;
            const label = document.createElement("label");
            label.classList.add("checkbox-item");

            const chk = document.createElement("input");
            chk.type = "checkbox";
            chk.className = "req-checkbox";
            chk.dataset.id = String(req.id);
            chk.id = id;

            const span = document.createElement("span");
            span.textContent = req.nombre ?? "";

            label.appendChild(chk);
            label.appendChild(document.createTextNode(" "));
            label.appendChild(span);
            list.appendChild(label);
        });

        list.querySelectorAll(".req-checkbox").forEach(chk => {
            chk.addEventListener("change", validarRequisitos);
        });

    } catch (error) {
        console.error("Error cargando requisitos", error);
    }
    validarRequisitos();
}

function aplicarFiltroSoloLetras() {
  document.querySelectorAll(".solo-letras").forEach(inp => {
    inp.addEventListener("input", () => {
      inp.value = inp.value
        .replace(/[^A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]/g, "")
        .replace(/\s{2,}/g, " ")
        .replace(/^\s/, "")
        .toUpperCase();
    });
  });
}

// Iniciar Eventos del DOM
document.addEventListener("DOMContentLoaded", () => {
  const servicioSelect = document.getElementById("servicio_id");
  const tipoPersonaSelect = document.getElementById("tipo_persona_id"); 
  const seccionApos = document.getElementById("seccion-apostilla-dinamica");
  const codApos = document.getElementById("codigo_apostilla");
  const fecApos = document.getElementById("fecha_emision_apostilla");
  const fecha = document.getElementById("fecha");
  const ciInput = document.getElementById("ci");
  const errorText = document.getElementById("ci-error");
  const emailInput = document.getElementById("email");

 if (fecApos) {
    const hoy = new Date().toLocaleDateString('en-CA'); 
    fecApos.setAttribute("max", hoy);
    fecApos.addEventListener("change", validarPasoApostilla);
 }

 if (tipoPersonaSelect) {
    tipoPersonaSelect.addEventListener("change", function() {
        const selectedOption = this.options[this.selectedIndex];
        const sigla = selectedOption.dataset.sigla;
        const nombreCat = selectedOption.text.split('(')[0].trim();

        if (sigla !== 'G') {
            const nombreSeguro = nombreCat
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");

            Swal.fire({
                title: "¡ADVERTENCIA DE SEGURIDAD!",
                html: `
                    <p style="color: #dc2626; font-weight: bold;">Ha seleccionado: ${nombreSeguro}</p>
                    <p>Debe presentar documento original que acredite esta condición.</p>
                    <ul style="text-align: left; font-size: 0.9em;">
                        <li>Si no lo presenta, su ficha será <b>ANULADA</b>.</li>
                        <li>Deberá hacer una nueva reserva.</li>
                    </ul>
                `,
                icon: "warning",
                confirmButtonText: "ACEPTO LAS CONDICIONES",
                confirmButtonColor: "#dc2626", 
                allowOutsideClick: false 
            });
        }
    });
 }

 if (servicioSelect) {
    servicioSelect.addEventListener("change", function () {
      const txt = this.options[this.selectedIndex].text.toUpperCase();
      
      if (document.getElementById("fecha-container")) {
          document.getElementById("fecha-container").style.display = "none";
      }
      if (fecha) fecha.value = "";
      window.actualizarEstadoBoton();

      if (txt.includes("RECOGER APOSTILLADO") || txt.includes("APOSTILLA")) {
         seccionApos.style.display = "block";
         codApos.required = true;
         fecApos.required = true;
      } else {
         seccionApos.style.display = "none";
         codApos.required = false;
         fecApos.required = false;
         codApos.value = "";
         fecApos.value = "";
         cargarRequisitosPorServicio(this.value);
         mostrarCalendarioActualizado(this.value);
      }
    });
  }

 function validarPasoApostilla() {
    const codApos = document.getElementById("codigo_apostilla");
    const fecApos = document.getElementById("fecha_emision_apostilla");
    const servicioSelect = document.getElementById("servicio_id");
    
    const codOk = codApos.value.trim().length > 4;
    const fecOk = fecApos.value !== "";

    if (codOk && fecOk) {
        cargarRequisitosPorServicio(servicioSelect.value);
        mostrarCalendarioActualizado(servicioSelect.value);
    } else {
        document.getElementById("requisitos-container").style.display = "none";
        document.getElementById("fecha-container").style.display = "none";
    }
 }

 if (codApos) {
    codApos.addEventListener("input", function() {
        this.value = this.value.replace(/[^A-Za-z0-9]/g, "").toUpperCase();
        validarPasoApostilla();
    });
 }

 if (tipoPersonaSelect) tipoPersonaSelect.disabled = true;

 if (fecha) {
    fecha.addEventListener("click", () => mostrarCalendarioActualizado(servicioSelect?.value));
    fecha.addEventListener("focus", () => mostrarCalendarioActualizado(servicioSelect?.value));
    fecha.addEventListener("change", window.actualizarEstadoBoton);
 }
 
 const tipoDocSelect = document.getElementById("tipo_documento");
 if (tipoDocSelect) {
      tipoDocSelect.addEventListener("change", () => validarCI(ciInput, errorText));
 }

 if (ciInput) {
    ciInput.addEventListener("input", () => validarCI(ciInput, errorText));
 }

 if (emailInput) {
    emailInput.addEventListener("input", window.actualizarEstadoBoton);
 }

 const form = document.querySelector("form");
  if (form) {
    form.addEventListener("submit", e => {
      const soloLetras = /^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]+$/;
      const n = document.getElementById("nombre")?.value.trim() || "";
      const ap = document.getElementById("apellido_paterno")?.value.trim() || "";
      const am = document.getElementById("apellido_materno")?.value.trim() || "";
      const btnRegistrar = document.getElementById("btn-registrar");

      if (!soloLetras.test(n) || !soloLetras.test(ap) || !soloLetras.test(am)) {
        e.preventDefault();
        Swal.fire({ icon: "error", title: "Campos inválidos", text: "Verifique el formato de los nombres." });
        return false;
      }
      
      const selectValidacion = document.getElementById("tipo_documento");
      const tipo = selectValidacion.options[selectValidacion.selectedIndex]?.dataset?.sigla || "CI";
      if (tipo === "CI" && !/^\d{7,8}$/.test(ciInput.value)) {
        e.preventDefault();
        Swal.fire({ icon: "error", title: "Error en CI", text: "El CI boliviano debe tener entre 7 y 8 dígitos numéricos." });
        return false;
      } else if (tipo !== "CI" && !/^[A-Z0-9]{5,20}$/.test(ciInput.value)) {
        e.preventDefault();
        Swal.fire({ icon: "error", title: "Error en Documento", text: "Verifique que su documento extranjero sea correcto (solo letras y números, min 5 caracteres)." });
        return false;
      }

      if (emailInput && (!emailInput.checkValidity() || emailInput.value.trim() === "")) {
        e.preventDefault();
        Swal.fire({ icon: "error", title: "Correo inválido", text: "Debe ingresar un correo electrónico válido." });
        return false;
      }

      // Desbloquear forzosamente TODOS los campos para que viajen en el POST
      ["#nombre", "#apellido_paterno", "#apellido_materno", "#tipo_documento", "#tipo_persona_id", "#ci", "#ci_ext", "#email"].forEach(selector => {
          const el = document.querySelector(selector);
          if (el) el.disabled = false;
      });

      if (btnRegistrar) {
         btnRegistrar.disabled = true;
         btnRegistrar.innerText = "Procesando...";
      }

      return true;
    });
  }
 aplicarFiltroSoloLetras();
});