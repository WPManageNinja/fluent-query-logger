import {defineConfig} from 'vite';
import vue from '@vitejs/plugin-vue';

// One script and one stylesheet with fixed names. WordPress adds the plugin version to their addresses.
export default defineConfig({
    plugins: [vue()],
    publicDir: false,
    build: {
        outDir: 'assets',
        emptyOutDir: true,
        cssCodeSplit: false,
        chunkSizeWarningLimit: 800,
        rollupOptions: {
            input: 'resources/admin/app.js',
            output: {
                format: 'iife',
                entryFileNames: 'app.js',
                assetFileNames: 'app[extname]'
            }
        }
    }
});
