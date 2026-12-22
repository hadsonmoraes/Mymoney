import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        rollupOptions: {
            output: {
                // Vite 8 (Rolldown) substituiu manualChunks por codeSplitting.groups
                codeSplitting: {
                    groups: [
                        {
                            name: 'alpine',
                            test: /node_modules\/alpinejs/,
                        },
                    ],
                },
            },
        },
    },
});
