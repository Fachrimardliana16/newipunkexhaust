import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/admin.css',
                'resources/js/app.js',
                // Perilaku khusus panel admin. Dipisah supaya storefront tidak
                // mengunduh crop image, dropzone, hero builder, dan print resi.
                'resources/js/admin.js',
                // Perilaku bar aksi lengket halaman produk. Berkas terpisah
                // supaya tidak menambah berat app.js yang dimuat semua halaman.
                'resources/js/bar-aksi.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
