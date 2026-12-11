import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue(), vueDevTools(), tailwindcss()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  // Configure the development server here.
  server: {
    // The `proxy` object is where define proxy rules.
    proxy: {
      // Rule 1: Proxy all requests starting with `/api`
      '/api': {
        target: 'http://localhost:8000',
        changeOrigin: true, 
      },
      // Proxy all requests starting with `/storage`
      '/storage': {
        target: 'http://localhost:8000', 
        changeOrigin: true,
        secure: false,
        ws: false,
      },
    },
  },
})
