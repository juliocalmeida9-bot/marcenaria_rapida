import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      // Proxy only PHP files to the backend
      '^/src/.*\\.php': {
        target: 'http://localhost/marcenaria_rapida/',
        changeOrigin: true,
        rewrite: (path) => path.replace(/^\/src/, '/src')
      }
    }
  }
})
