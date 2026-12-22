import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'path';

export default defineConfig({
  plugins: [react()],
  define: {
    'process.env.NODE_ENV': JSON.stringify('production'),
  },
  build: {
    outDir: 'assets/dist',
    emptyOutDir: true,
    lib: {
      entry: resolve(__dirname, 'src/main.jsx'),
      name: 'MuseumWayangUI',
      formats: ['iife'],
      fileName: () => 'liquid-ui.js',
    },
    rollupOptions: {
      output: {
        assetFileNames: 'liquid-ui.[ext]',
      },
    },
  },
});
