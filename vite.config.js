import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/estilos.css', // <--- ¡AGREGA ESTA LÍNEA!
                'resources/css/app.css',     // (Puedes dejar esta o borrarla, no importa)
                'resources/js/app.js',
                'resources/js/reserva.js', 
				'resources/js/consulta.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        host: '192.168.0.9', // Le dice a Vite que escuche en esta IP
        port: 5173,            // Puerto por defecto de Vite
        hmr: {
            host: '192.168.0.9' // Asegura que el "Hot Reload" apunte a la IP correcta y no a localhost
        }
    }
});