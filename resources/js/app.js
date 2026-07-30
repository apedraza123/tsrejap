import './bootstrap';

import Alpine from 'alpinejs';
import './ciLive';


window.Alpine = Alpine;

// ===== CSRF TOKEN GLOBAL =====
window.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

// Si usas axios (ya viene en bootstrap.js normalmente):
import axios from 'axios';
axios.defaults.headers.common['X-CSRF-TOKEN'] = window.csrfToken;
axios.defaults.withCredentials = true;

// Si usas fetch, tendrás disponible window.csrfToken
// Ejemplo:
// fetch('/reserva', {
//   method: 'POST',
//   headers: {
//     'Content-Type': 'application/json',
//     'X-CSRF-TOKEN': window.csrfToken,
//   },
//   body: JSON.stringify({...}),
// });

Alpine.start();
