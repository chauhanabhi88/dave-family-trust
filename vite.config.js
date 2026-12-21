import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/frontend.css',
                'resources/js/frontend.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                    preload: false,
                }),
                // Design Option B: UI text, and Gujarati (Hind Vadodara also carries Latin).
                // Only the body weight is preloaded; the browser fetches the rest when a page
                // uses it, which keeps the first load light on mobile data.
                bunny('Plus Jakarta Sans', {
                    weights: [400, 500, 600, 700, 800],
                    subsets: ['latin', 'latin-ext'],
                    preload: [{ weight: 400, style: 'normal' }],
                }),
                bunny('Hind Vadodara', {
                    weights: [400, 500, 600, 700],
                    subsets: ['gujarati', 'latin', 'latin-ext'],
                    preload: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
