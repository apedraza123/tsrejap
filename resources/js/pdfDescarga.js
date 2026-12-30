document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("descarga-ficha-root");
    if (!root) return;

    const pdfUrl = root.dataset.pdfUrl || "";
    const autoDownload = root.dataset.autoDownload === "1";
    const statusMsg = document.getElementById("estado-descarga-msg");

    if (autoDownload && pdfUrl) {
        if (statusMsg) {
            statusMsg.textContent = "Iniciando descarga automática de su comprobante PDF...";
            statusMsg.classList.remove("hidden");
        }

        window.setTimeout(() => {
            const link = document.createElement("a");
            link.href = pdfUrl;
            link.rel = "noopener";
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }, 400);
    }
});
