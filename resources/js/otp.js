function formatMMSS(totalSeconds) {
    const sec = Math.max(0, Math.floor(totalSeconds));
    const minutes = String(Math.floor(sec / 60)).padStart(2, "0");
    const seconds = String(sec % 60).padStart(2, "0");
    return `${minutes}:${seconds}`;
}

document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("otp-root");
    if (!root) return;

    const codigoInput = document.getElementById("codigo");
    const countdownEl = document.getElementById("otp-countdown");
    const timerBox = document.getElementById("otp-timer-box");
    const timerStatus = document.getElementById("otp-timer-status");
    const btnConfirmar = document.getElementById("btn-confirmar-otp");
    const btnReenviar = document.getElementById("btn-reenviar-otp");
    const formVerificar = document.getElementById("form-verificar-otp");
    const formReenviar = document.getElementById("form-reenviar-otp");

    let otpRemaining = Math.max(0, Number(root.dataset.otpRemaining || 0));
    let preReservaRemaining = Math.max(0, Number(root.dataset.prereservaRemaining || 0));
    let resendRemaining = Math.max(0, Number(root.dataset.resendRemaining || 0));

    // Entrada estrictamente numérica de 6 dígitos
    if (codigoInput) {
        codigoInput.addEventListener("input", () => {
            codigoInput.value = codigoInput.value.replace(/\D/g, "").slice(0, 6);
        });
    }

    function renderTimers() {
        if (countdownEl) {
            countdownEl.textContent = formatMMSS(otpRemaining);
        }

        if (preReservaRemaining <= 0) {
            timerBox?.classList.add("otp-timer-expired");
            if (timerStatus) {
                timerStatus.textContent = "La pre-reserva expiró. Inicie una nueva solicitud.";
            }
            if (btnConfirmar) btnConfirmar.disabled = true;
            if (btnReenviar) {
                btnReenviar.disabled = true;
                btnReenviar.textContent = "Solicitud expirada";
            }
            return;
        }

        if (otpRemaining <= 0) {
            timerBox?.classList.add("otp-timer-expired");
            if (timerStatus) {
                timerStatus.textContent = "El código expiró. Solicite uno nuevo con el botón inferior.";
            }
            if (btnConfirmar) btnConfirmar.disabled = true;
        }

        if (btnReenviar) {
            if (resendRemaining > 0) {
                btnReenviar.disabled = true;
                btnReenviar.textContent = `Reenviar código disponible en ${resendRemaining} s`;
            } else {
                btnReenviar.disabled = false;
                btnReenviar.textContent = "Reenviar código de verificación";
            }
        }
    }

    renderTimers();

    const intervalId = window.setInterval(() => {
        if (otpRemaining > 0) otpRemaining -= 1;
        if (preReservaRemaining > 0) preReservaRemaining -= 1;
        if (resendRemaining > 0) resendRemaining -= 1;

        renderTimers();

        if (otpRemaining <= 0 && preReservaRemaining <= 0 && resendRemaining <= 0) {
            window.clearInterval(intervalId);
        }
    }, 1000);

    formVerificar?.addEventListener("submit", () => {
        if (btnConfirmar) {
            btnConfirmar.disabled = true;
            btnConfirmar.textContent = "Verificando código...";
        }
    });

    formReenviar?.addEventListener("submit", () => {
        if (btnReenviar) {
            btnReenviar.disabled = true;
            btnReenviar.textContent = "Enviando nuevo código...";
        }
    });
});
