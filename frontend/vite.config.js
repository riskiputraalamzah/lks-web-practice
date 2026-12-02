import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// Konfigurasi Vite (alat build & dev server bawaan template React).
// Dev server jalan di http://localhost:5173 -> alamat ini yang harus
// diizinkan di backend (FRONTEND_URL di .env Laravel / config/cors.php).
export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
  },
})
