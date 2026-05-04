import { defineConfig } from 'vite';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { writeFileSync, unlinkSync, existsSync } from 'node:fs';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import FullReload from 'vite-plugin-full-reload';

const __dirname = fileURLToPath(new URL('.', import.meta.url));

export default defineConfig(() => {
    return {
        base: './',
        publicDir: 'public',
        root: '.',
        server: {
            port: 5173,
            strictPort: true,
            origin: 'http://localhost:5173',
            hmr: { host: 'localhost' },
            watch: { usePolling: true },
            fs: {
                strict: true,
                allow: [resolve(__dirname)],
            },
        },
        resolve: {
            alias: {
                '@': resolve(__dirname, 'src'),
                '@components': resolve(__dirname, 'src/vue/components'),
                '@images': resolve(__dirname, 'images'),
            },
        },
        plugins: [
            vue(),
            tailwindcss(),
            FullReload(['**/*.php']),
            {
                name: 'dev-server-indicator',
                configureServer() {
                    const filePath = resolve(__dirname, '.vite-dev-server');
                    writeFileSync(filePath, 'dev server running');
                    console.log('Created .vite-dev-server flag file');
                },
                closeBundle() {
                    const filePath = resolve(__dirname, '.vite-dev-server');
                    if (existsSync(filePath)) {
                        unlinkSync(filePath);
                        console.log('Removed .vite-dev-server flag file');
                    }
                },
            },
        ],
        build: {
            outDir: 'dist',
            emptyOutDir: true,
            manifest: true,
            cssMinify: false,
            rollupOptions: {
                input: {
                    style: resolve(__dirname, 'src/main.css'),
                    vue: resolve(__dirname, 'src/vue/main.js'),
                },
                output: {
                    assetFileNames: (assetInfo) => {
                        if (assetInfo.name && assetInfo.name.endsWith('.css')) {
                            return 'css/[name]-[hash][extname]';
                        }
                        return 'assets/[name]-[hash][extname]';
                    },
                    entryFileNames: 'assets/[name]-[hash].js',
                },
            },
        },
    };
});
