// resources/js/ciLive.js
// Autocompletado en vivo por CI / Documento sin estilos inline ni innerHTML inseguro

function debounce(fn, ms = 250) {
    let t = null;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}

function ensureList(root) {
    let ul = root.querySelector("ul.ci-suggest-list");
    if (!ul) {
        ul = document.createElement("ul");
        ul.className = "ci-suggest-list";
        root.appendChild(ul);
    }
    return ul;
}

function syncUrl(ci, ext, pCI = "ci", pEXT = "ci_ext") {
    const url = new URL(window.location.href);
    const curCi = url.searchParams.get(pCI) || "";
    const curExt = url.searchParams.get(pEXT) || "";

    const cleanCi = (ci || "").trim().toUpperCase();
    const cleanExt = (ext || "").trim().toUpperCase();

    if (cleanCi === curCi && cleanExt === curExt) return;

    if (cleanCi) url.searchParams.set(pCI, cleanCi);
    else url.searchParams.delete(pCI);

    if (cleanExt) url.searchParams.set(pEXT, cleanExt);
    else url.searchParams.delete(pEXT);

    window.location.replace(url.toString());
}

function wireCiLiveContainer(root) {
    const pCI = root.dataset.paramCi || "ci";
    const pEXT = root.dataset.paramExt || "ci_ext";
    const one = root.dataset.one === "1";
    const suggestUrl = root.dataset.suggestUrl || "";

    const ciInput = root.querySelector(".ci-live-ci");
    const extInput = root.querySelector(".ci-live-ext");
    if (!ciInput) return;

    const list = ensureList(root);
    let opts = [];
    let idx = -1;

    function clearChildren(node) {
        while (node.firstChild) {
            node.removeChild(node.firstChild);
        }
    }

    function hideList() {
        list.classList.remove("is-open");
        idx = -1;
        opts = [];
        clearChildren(list);
    }

    function showList() {
        list.classList.add("is-open");
    }

    function highlight(newIndex) {
        idx = newIndex;
        Array.from(list.children).forEach((li, k) => {
            li.classList.toggle("is-highlighted", k === idx);
        });
    }

    function applySelection(i) {
        if (i < 0 || i >= opts.length) return;
        const sel = opts[i];
        ciInput.value = sel.ci + (sel.ext ? " - " + sel.ext : "");
        hideList();
        syncUrl(sel.ci, sel.ext, pCI, pEXT);
    }

    function render(items) {
        clearChildren(list);
        items.forEach((o, i) => {
            const li = document.createElement("li");
            li.className = "ci-suggest-item";
            li.dataset.index = String(i);

            const docSpan = document.createElement("span");
            docSpan.className = "ci-suggest-doc";
            docSpan.textContent = `${o.ci || ""}${o.ext ? " - " + o.ext : ""}`;

            const nombreParte = typeof o.label === "string" && o.label.includes("—")
                ? o.label.split("—").slice(1).join("—").trim()
                : "";

            const nameSpan = document.createElement("span");
            nameSpan.className = "ci-suggest-name";
            nameSpan.textContent = nombreParte ? `— ${nombreParte}` : "";

            li.appendChild(docSpan);
            if (nombreParte) {
                li.appendChild(nameSpan);
            }

            li.addEventListener("mouseenter", () => highlight(i));
            li.addEventListener("click", () => applySelection(i));
            list.appendChild(li);
        });

        if (items.length > 0) showList();
        else hideList();
    }

    function ejecutarBusquedaManual() {
        const q = (ciInput.value || "").trim().toUpperCase();
        if (q === "") {
            syncUrl("", "", pCI, pEXT);
            return;
        }

        let doc = q;
        let ext = "";
        if (q.includes("-")) {
            const partes = q.split("-");
            doc = (partes[0] || "").trim();
            ext = (partes[1] || "").trim();
        }

        hideList();
        syncUrl(doc, ext, pCI, pEXT);
    }

    ciInput.form?.addEventListener("submit", (e) => {
        e.preventDefault();
        ejecutarBusquedaManual();
    });

    let lastQuery = "";
    let abortCtrl = null;

    async function fetchSuggest() {
        let rawValue = ciInput.value || "";
        rawValue = rawValue.replace(/[^A-Za-z0-9\-\s]/g, "").toUpperCase();
        ciInput.value = rawValue;

        const q = rawValue.trim();
        if (q === "") {
            hideList();
            lastQuery = "";
            if (abortCtrl) {
                abortCtrl.abort();
                abortCtrl = null;
            }
            return;
        }

        if (q.length < 2 || !suggestUrl) {
            hideList();
            return;
        }

        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        const signal = abortCtrl.signal;

        const url = new URL(suggestUrl, window.location.origin);
        url.searchParams.set("q", q);
        url.searchParams.set("today", "1");

        lastQuery = q;

        try {
            const res = await fetch(url.toString(), {
                headers: { Accept: "application/json" },
                cache: "no-store",
                signal,
            });
            if (!res.ok) throw new Error("HTTP " + res.status);

            const data = await res.json();
            if (lastQuery !== (ciInput.value || "").trim()) return;

            const items = Array.isArray(data) ? data : [];
            opts = items;
            if (items.length === 0) hideList();
            else render(items);
        } catch (err) {
            if (err?.name !== "AbortError") hideList();
        }
    }

    const debouncedFetch = debounce(fetchSuggest, 250);
    ciInput.addEventListener("input", debouncedFetch);
    ciInput.addEventListener("focus", debouncedFetch);

    ciInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            if (list.classList.contains("is-open") && idx >= 0) {
                applySelection(idx);
            } else {
                ejecutarBusquedaManual();
            }
            return;
        }

        if (!list.classList.contains("is-open")) return;
        if (e.key === "ArrowDown") {
            e.preventDefault();
            highlight(Math.min(idx + 1, opts.length - 1));
        } else if (e.key === "ArrowUp") {
            e.preventDefault();
            highlight(Math.max(idx - 1, 0));
        } else if (e.key === "Escape") {
            hideList();
        }
    });

    ciInput.addEventListener("blur", () => {
        setTimeout(() => {
            const v = (ciInput.value || "").trim();
            if (v === "") {
                hideList();
                syncUrl("", "", pCI, pEXT);
            }
        }, 200);
    });

    document.addEventListener("click", (ev) => {
        if (!root.contains(ev.target)) hideList();
    });

    if (!one && extInput) {
        const toggleExt = () => {
            const has = (ciInput.value || "").trim() !== "";
            extInput.classList.toggle("is-hidden", !has);
            if (!has) extInput.value = "";
        };
        toggleExt();
        ciInput.addEventListener("input", toggleExt);
    }
}

export function initCiLive() {
    document.querySelectorAll(".js-ci-live").forEach(wireCiLiveContainer);
}

document.addEventListener("DOMContentLoaded", initCiLive);
