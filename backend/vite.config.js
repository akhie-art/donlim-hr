import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/ujian-builder/index.jsx',
                'resources/js/certificate-builder/index.jsx',
                'resources/js/calendar-training/index.jsx',
                'resources/js/kandidat-view/index.jsx',
                'resources/js/pemberkasan-edit/index.jsx',
                'resources/js/onboarding-sync/index.jsx',
                'resources/js/admin-profile/index.jsx',
                'resources/js/admin-pages/index.jsx',
            ],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
});
