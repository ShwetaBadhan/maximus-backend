import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

export default defineConfig(({ command }) => ({
  base: command === 'build' ? './' : '/',
  plugins: [react()],
  build: {
    outDir: '../backend/public/build',
    emptyOutDir: true,
  },
  server: {
    port: 5173,
    proxy: {
      '/api': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
        rewrite: (path) => `/job-portal/backend/public${path}`,
      },
      '/sanctum': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
        rewrite: (path) => `/job-portal/backend/public${path}`,
      },
      '/storage': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
        rewrite: (path) => `/job-portal/backend/public${path}`,
      },
    },
  },
}))
