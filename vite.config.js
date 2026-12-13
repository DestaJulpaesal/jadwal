import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/public.css',
                'resources/css/pages/login.css',
                'resources/css/pages/home.css',
                'resources/css/pages/public-info.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
});
