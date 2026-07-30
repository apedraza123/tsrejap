document.addEventListener('DOMContentLoaded', function () {
  const form             = document.getElementById('consultaForm');
  const ciInput          = document.getElementById('ci');
  const ciExtInput       = document.getElementById('ci_ext');
  const ciError          = document.getElementById('ci-error');
  const ayudaExt         = document.getElementById('ayuda-ext');
  const resultSection    = document.getElementById('result-section');
  const formSection      = document.getElementById('form-section');
  const nuevaBusquedaBtn = document.getElementById('nuevaBusquedaBtn');
  const btnDescargarPdf  = document.getElementById('btnDescargarPdf');
  const tipoDocSelector  = document.getElementById('tipo_documento_selector'); 

  const tokenMeta = document.querySelector('meta[name="csrf-token"]');
  const token     = tokenMeta ? tokenMeta.getAttribute('content') : '';

  function s(x) { return (x ?? '').toString(); }
  function soloFecha(iso) { return (iso ?? '').toString().slice(0, 10); }

  function fechaConDia(iso) {
    const ymd = soloFecha(iso);
    if (!ymd) return '';
    const d = new Date(ymd + 'T12:00:00');
    const abbr = ['DO', 'LU', 'MA', 'MI', 'JU', 'VI', 'SA'][d.getDay()];
    const larga = d.toLocaleDateString('es-BO', { day: '2-digit', month: 'long', year: 'numeric' });
    return `${abbr}, ${larga}`; 
  }

  // ==========================================
  // LÓGICA DE CONTROL DE TECLADO Y SELECTOR
  // ==========================================
  if (tipoDocSelector && ciInput) {
    
    // Cuando cambia el selector (CI -> Pasaporte, etc)
    tipoDocSelector.addEventListener('change', () => {
      const esCI = tipoDocSelector.value === 'CI';
      
      // Limpiamos el input para evitar que se queden letras si pasa de Pasaporte a CI
      ciInput.value = ''; 
      
      if (ciExtInput) {
          ciExtInput.style.display = 'none';
          ciExtInput.value = ''; 
      }
      
      if (ayudaExt) ayudaExt.style.display = esCI ? 'block' : 'none';
      ciInput.placeholder = esCI ? "Número de CI" : "Ingrese Pasaporte / CE";
    });

    // Mientras el usuario teclea
    ciInput.addEventListener('input', function() {
      const esCI = tipoDocSelector.value === 'CI';
      
      if (esCI) {
          // MODO CI: Borra cualquier cosa que no sea número, límite 8
          this.value = this.value.replace(/\D/g, '').slice(0, 8);
      } else {
          // MODO PASAPORTE/CE: Permite letras y números, límite 20
          this.value = this.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 20);
      }

      // Mostrar extensión solo si es CI y ya escribió algo
      const hasValue = this.value.trim() !== '';
      if (ciExtInput) {
          ciExtInput.style.display = (esCI && hasValue) ? 'inline-block' : 'none';
      }
    });
  }

  // ==========================================
  // ENVÍO DE FORMULARIO AJAX
  // ==========================================
  form.addEventListener('submit', async function (e) {
    e.preventDefault();

    const ci     = ciInput.value.trim().toUpperCase();
    const ci_ext = (ciExtInput?.value || '').trim().toUpperCase();
    const tipo   = tipoDocSelector ? tipoDocSelector.value : 'CI';

    // Validación Final antes de enviar
    if (tipo === 'CI' && !/^\d{5,8}$/.test(ci)) {
        if (ciError) { ciError.textContent = "El CI debe tener entre 5 y 8 números."; ciError.style.display = 'block'; }
        return;
    } else if (tipo !== 'CI' && !/^[A-Z0-9]{5,20}$/.test(ci)) {
        if (ciError) { ciError.textContent = "El documento debe tener entre 5 y 20 caracteres alfanuméricos."; ciError.style.display = 'block'; }
        return;
    }
    
    if (ciError) ciError.style.display = 'none';

    const url = form.getAttribute('action'); 

    try {
      const formData = new FormData();
      formData.append('ci', ci);
      formData.append('tipo_documento', tipo); 
      if (ci_ext) formData.append('ci_ext', ci_ext);

      const resp = await fetch(url, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json'
        },
        body: formData
      });

      if (!resp.ok) throw new Error('Error de conexión con el servidor.');

      const data = await resp.json();

      if (!data.success) {
        Swal.fire({ icon: 'warning', title: 'Atención', text: data.message || 'No se encontró ninguna reserva.' });
        return;
      }

      // PINTAR DATOS
      const p = data.persona || {};
      const f = data.ficha   || {};
      const estado = s(data.estado).trim();

      const nombreCompleto = [p.nombre, p.apellido_paterno, p.apellido_materno].filter(Boolean).join(' ');
      document.getElementById('res-nombre').textContent = nombreCompleto;
      
      const labelDoc = document.getElementById('res-label-doc');
      if (labelDoc) labelDoc.textContent = `${p.tipo_documento || 'Documento'}:`;
      
      document.getElementById('res-ci').textContent = [p.ci, p.ci_ext].filter(Boolean).join(' - ');
      document.getElementById('res-servicio').textContent = s(f.servicio);
      document.getElementById('res-fecha').textContent = fechaConDia(f.fecha_reserva);
      document.getElementById('res-ficha').textContent = s(f.numero_ficha); 
      
      const resEstadoObj = document.getElementById('res-estado');
      resEstadoObj.textContent = estado || 'Pendiente';
      resEstadoObj.style.color = (estado.toLowerCase() === 'pendiente') ? '#d63384' : '#16a34a';

      if (btnDescargarPdf) {
        if (estado.toLowerCase() === 'pendiente') {
          const base = btnDescargarPdf.getAttribute('data-pdf-base'); 
          const params = new URLSearchParams({
            ci: p.ci,
            numero: f.numero_ficha,
            fecha: soloFecha(f.fecha_reserva),
            servicio: f.servicio,
            nombre: nombreCompleto,
            codigo_apostilla: f.codigo_apostilla || ''
          });
          btnDescargarPdf.href = `${base}?${params.toString()}`;
          btnDescargarPdf.style.display = 'inline-block';
        } else {
          btnDescargarPdf.style.display = 'none';
        }
      }

      formSection.style.display   = 'none';
      resultSection.style.display = 'block';
      
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    }
  });

  nuevaBusquedaBtn?.addEventListener('click', function () {
    form.reset();
    formSection.style.display   = 'block';
    resultSection.style.display = 'none';
    if (ciExtInput) ciExtInput.style.display = 'none';
    if (ayudaExt) ayudaExt.style.display = 'block';
    if (ciError) ciError.style.display = 'none';
    if (ciInput) ciInput.placeholder = "Número de CI";
  });
});