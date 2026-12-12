import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        react({ fastRefresh: false }),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/student/main.jsx'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        hmr: {
            host: '192.168.0.191',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
