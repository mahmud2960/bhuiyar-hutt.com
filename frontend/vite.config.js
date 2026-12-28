import { fileURLToPath } from 'node:url'
import { cwd } from 'node:process'
import { defineConfig, searchForWorkspaceRoot } from 'vite'
import react from '@vitejs/plugin-react'

// https://vitejs.dev/config/
export default defineConfig(({ command }) => ({
  base: command === 'build' ? '/storefront/' : '/',
  plugins: [react()],
  server: {
    fs: {
      allow: [
        searchForWorkspaceRoot(cwd()),
        fileURLToPath(new URL('../backend/public/js/meta-ad-visit.js', import.meta.url)),
        fileURLToPath(new URL('../backend/public/js/storefront-back-to-top.js', import.meta.url)),
        fileURLToPath(new URL('../backend/public/css/storefront-back-to-top.css', import.meta.url)),
      ],
    },
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
      '/js/checkout-guard.js': 'http://127.0.0.1:8000',
      '/order/track/form': {
        target: 'http://127.0.0.1:8000',
      },
    },
  },
  build: {
    outDir: '../backend/public/storefront',
    emptyOutDir: true,
    rollupOptions: {
      output: {
        manualChunks: {
          react: ['react', 'react-dom', 'react-router-dom'],
          mui: ['@mui/material', '@mui/icons-material', '@emotion/react', '@emotion/styled'],
          state: ['@reduxjs/toolkit', 'react-redux'],
          media: ['swiper', 'framer-motion', 'react-image-gallery'],
        },
      },
    },
  },
}))
