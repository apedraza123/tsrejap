import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/estilos.css',
                'resources/css/app.css',
                'resources/css/publico.css',
                'resources/js/app.js',
                'resources/js/reserva.js',
                'resources/js/otp.js',
                'resources/js/pdfDescarga.js',
                'resources/js/consulta.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        host: '192.168.0.9',
        port: 5173,
        hmr: {
            host: '192.168.0.9',
        },
    },
});
