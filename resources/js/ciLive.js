// resources/js/ciLive.js

// ========== utilidades ==========
// Flexibilizamos las validaciones para permitir letras (Pasaportes y CE)
const isValidCI    = v => /^$|^[A-Za-z0-9]{5,20}$/.test((v || '').trim());
const isValidCIExt = v => /^$|^[A-Za-z0-9]{1,5}$/.test((v || '').trim());

function debounce(fn, ms = 250) {
  let t = null;
  return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); };
}

function ensureList(root) {
  let ul = root.querySelector('ul.ci-suggest-list');
  if (!ul) {
    ul = document.createElement('ul');
    ul.className = 'ci-suggest-list';
    root.appendChild(ul);
  }
  // estilos del dropdown
  ul.style.position = 'absolute';
  ul.style.zIndex = '9999';
  ul.style.background = '#fff';
  ul.style.border = '1px solid #e2e8f0';
  ul.style.borderRadius = '6px';
  ul.style.padding = '6px 0';
  ul.style.margin = '4px 0 0 0'; // Separación visual sutil
  ul.style.listStyle = 'none';
  ul.style.maxHeight = '240px';
  ul.style.overflowY = 'auto';
  ul.style.boxShadow = '0 10px 15px -3px rgba(0, 0, 0, 0.1)';
  ul.style.display = 'none';
  return ul;
}

// Reemplaza la URL y recarga la tabla
function syncUrl(ci, ext, pCI = 'ci', pEXT = 'ci_ext') {
  const url = new URL(window.location.href);
  const curCi  = url.searchParams.get(pCI)  || '';
  const curExt = url.searchParams.get(pEXT) || '';

  // Limpiar espacios y forzar mayúsculas antes de comparar
  const cleanCi = (ci || '').trim().toUpperCase();
  const cleanExt = (ext || '').trim().toUpperCase();

  if (cleanCi === curCi && cleanExt === curExt) return;

  if (cleanCi)  url.searchParams.set(pCI, cleanCi);  else url.searchParams.delete(pCI);
  if (cleanExt) url.searchParams.set(pEXT, cleanExt); else url.searchParams.delete(pEXT);

  window.location.replace(url.toString());
}

// ========== cableado componente ==========
function wireCiLiveContainer(root) {
  const pCI        = root.dataset.paramCi  || 'ci';
  const pEXT       = root.dataset.paramExt || 'ci_ext';
  const one        = root.dataset.one === '1';
  const suggestUrl = root.dataset.suggestUrl || '';

  const ciInput    = root.querySelector('.ci-live-ci');
  const extInput   = root.querySelector('.ci-live-ext');
  if (!ciInput) return;

  // Evitamos que el formulario HTML tradicional haga submit, nosotros controlamos la URL
  ciInput.form?.addEventListener('submit', e => {
      e.preventDefault();
      ejecutarBusquedaManual();
  });

  // posicionamiento
  const originalPosition = getComputedStyle(root).position;
  if (originalPosition === 'static') root.style.position = 'relative';

  const list = ensureList(root);

  function positionList() {
    list.style.top  = (ciInput.offsetTop + ciInput.offsetHeight) + 'px';
    list.style.left = ciInput.offsetLeft + 'px';
    list.style.minWidth = ciInput.offsetWidth + 'px';
    list.style.maxWidth = ciInput.offsetWidth + 'px';
  }
  positionList();
  window.addEventListener('resize', positionList);

  let opts = []; 
  let idx  = -1; 

  function hideList() { list.style.display = 'none'; idx = -1; opts = []; list.innerHTML = ''; }
  function showList() { positionList(); list.style.display = 'block'; }

  function render(items) {
    list.innerHTML = '';
    items.forEach((o, i) => {
      const li = document.createElement('li');
      // Pintamos la coincidencia con un estilo más limpio
      li.innerHTML = `<span style="font-weight: bold; color: #1e293b;">${o.ci}${o.ext ? ' - '+o.ext : ''}</span> <span style="color: #64748b; font-size: 0.9em;">— ${o.label.split('—')[1] || ''}</span>`;
      li.style.padding = '10px 14px';
      li.style.cursor = 'pointer';
      li.style.borderBottom = '1px solid #f1f5f9';
      li.dataset.index = i;
      li.onmouseenter = () => highlight(i);
      li.onclick = () => applySelection(i);
      list.appendChild(li);
    });
    if (items.length) showList(); else hideList();
  }

  function highlight(i) {
    idx = i;
    [...list.children].forEach((li, k) => {
      li.style.background = k === idx ? '#f1f5f9' : 'transparent';
    });
  }

  function applySelection(i) {
    if (i < 0 || i >= opts.length) return;
    const sel = opts[i];
    ciInput.value = sel.ci + (sel.ext ? ' - ' + sel.ext : '');
    hideList();
    syncUrl(sel.ci, sel.ext, pCI, pEXT);
  }

  // --- NUEVA FUNCIÓN: Búsqueda Manual ---
  // Se ejecuta cuando el operador presiona Enter y NO eligió nada de la lista
  function ejecutarBusquedaManual() {
      const q = (ciInput.value || '').trim().toUpperCase();
      if (q === '') {
          syncUrl('', '', pCI, pEXT);
          return;
      }
      
      let doc = q;
      let ext = '';
      
      if (q.includes('-')) {
          const partes = q.split('-');
          doc = partes[0].trim();
          ext = partes[1].trim();
      }
      
      hideList();
      syncUrl(doc, ext, pCI, pEXT);
  }

  // ----- Autocomplete -----
  let lastQuery  = '';
  let abortCtrl  = null;

  async function fetchSuggest() {
    // Forzamos mayúsculas limpias en la búsqueda local
    let rawValue = ciInput.value || '';
    // Evitamos enviar caracteres raros al backend
    rawValue = rawValue.replace(/[^A-Za-z0-9\-\s]/g, '').toUpperCase();
    ciInput.value = rawValue;

    const q = rawValue.trim();

    if (q === '') {
      hideList();
      lastQuery = '';
      if (abortCtrl) { abortCtrl.abort(); abortCtrl = null; }
      return;
    }

    if (q.length < 2 || !suggestUrl) { hideList(); return; }

    if (abortCtrl) abortCtrl.abort();
    abortCtrl = new AbortController();
    const signal = abortCtrl.signal;

    const url = new URL(suggestUrl, window.location.origin);
    url.searchParams.set('q', q);
    url.searchParams.set('today', '1');

    lastQuery = q;

    try {
      const res = await fetch(url.toString(), {
        headers: { 'Accept': 'application/json' },
        cache: 'no-store',
        signal,
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);

      const data = await res.json();
      if (lastQuery !== (ciInput.value || '').trim()) return;

      const items = Array.isArray(data) ? data : [];
      opts = items;
      if (items.length === 0) hideList(); else render(items);
    } catch (e) {
      if (e.name !== 'AbortError') hideList();
    }
  }

  const debouncedFetch = debounce(fetchSuggest, 250);
  ciInput.addEventListener('input', debouncedFetch);
  ciInput.addEventListener('focus', debouncedFetch);

  // Teclado
  ciInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { 
        e.preventDefault(); 
        
        // Si hay una lista visible y un ítem resaltado, seleccionarlo
        if (list.style.display !== 'none' && idx >= 0) {
            applySelection(idx);
        } else {
            // Si no hay lista o no seleccionó nada, buscar textualmente lo que escribió
            ejecutarBusquedaManual();
        }
        return; 
    }

    if (list.style.display === 'none') return;
    if (e.key === 'ArrowDown') { e.preventDefault(); highlight(Math.min(idx + 1, opts.length - 1)); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(Math.max(idx - 1, 0)); }
    else if (e.key === 'Escape') { hideList(); }
  });

  // Limpiar filtros si el input queda vacío al perder el foco
  ciInput.addEventListener('blur', () => {
    // Le damos un pequeñísimo retraso para permitir que el click en la lista (applySelection) ocurra primero
    setTimeout(() => {
        const v = (ciInput.value || '').trim();
        if (v === '') {
            hideList();
            syncUrl('', '', pCI, pEXT);
        }
    }, 200);
  });

  document.addEventListener('click', (ev) => {
    if (!root.contains(ev.target)) hideList();
  });

  if (!one && extInput) {
    const toggleExt = () => {
      const has = (ciInput.value || '').trim() !== '';
      extInput.style.display = has ? 'block' : 'none';
      if (!has) extInput.value = '';
    };
    toggleExt();
    ciInput.addEventListener('input', toggleExt);
  }
}

// ========== Inicialización global ==========
export function initCiLive() {
  document.querySelectorAll('.js-ci-live').forEach(wireCiLiveContainer);
}
document.addEventListener('DOMContentLoaded', initCiLive);