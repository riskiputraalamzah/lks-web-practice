/**
 * Titik masuk aplikasi React.
 *
 * Urutan Provider PENTING (luar -> dalam):
 *   RouterProvider  : lokasi URL, dipakai semua komponen
 *   ToastProvider   : notifikasi
 *   AuthProvider    : status login (butuh api.js)
 *   App             : memilih halaman
 *
 * StrictMode (khusus development) sengaja menjalankan useEffect DUA KALI
 * untuk membantu menemukan bug. Karena itu setiap fetch di project ini
 * memakai AbortController + cleanup, sehingga request pertama dibatalkan
 * dan tidak terjadi double request yang hasilnya saling menimpa.
 */
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import App from './App'
import { AuthProvider } from './context/AuthContext'
import { ToastProvider } from './context/ToastContext'
import { RouterProvider } from './router/Router'
import './styles.css'

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <RouterProvider>
      <ToastProvider>
        <AuthProvider>
          <App />
        </AuthProvider>
      </ToastProvider>
    </RouterProvider>
  </StrictMode>,
)
