/**
 * Titik masuk aplikasi React.
 *
 * Urutan Provider PENTING (luar -> dalam):
 *   BrowserRouter   : React Router, lokasi URL dari History API browser.
 *                     Semua Link/useNavigate/useParams harus ada di dalamnya
 *   ToastProvider   : notifikasi
 *   AuthProvider    : status login (butuh api.js)
 *   App             : daftar route
 *
 * StrictMode (khusus development) sengaja menjalankan useEffect DUA KALI
 * untuk membantu menemukan bug. Karena itu setiap fetch di project ini
 * memakai AbortController + cleanup, sehingga request pertama dibatalkan
 * dan tidak terjadi double request yang hasilnya saling menimpa.
 */
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router'
import App from './App'
import { AuthProvider } from './context/AuthContext'
import { ToastProvider } from './context/ToastContext'
import './styles.css'

createRoot(document.getElementById('root')).render(
  <StrictMode>
    {/* useTransitions={false}: perpindahan URL langsung diterapkan, satu render
        dengan setState lain. Bawaannya, React Router menunda perubahan URL
        dengan startTransition, sehingga setPage(1) + setSearchParams(...) di
        LoanListPage menjadi DUA render dan mengirim satu request sia-sia. */}
    <BrowserRouter useTransitions={false}>
      <ToastProvider>
        <AuthProvider>
          <App />
        </AuthProvider>
      </ToastProvider>
    </BrowserRouter>
  </StrictMode>,
)
