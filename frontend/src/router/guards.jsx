/**
 * ============================================================================
 *  Route guard — komponen penjaga akses halaman
 * ============================================================================
 *  Guard di React Router hanyalah komponen biasa yang dipasang sebagai
 *  "layout route" (Route tanpa path). Isinya memilih salah satu:
 *    - <Outlet/>    : lolos, tampilkan route anak di dalamnya
 *    - <Navigate/>  : tidak lolos, pindahkan ke halaman lain
 *    - halaman lain : misal halaman 403
 *
 *  Pemakaian (lihat App.jsx):
 *    <Route element={<RequireAuth />}>
 *      <Route path="/tools" element={<ToolListPage />} />   <- terlindungi
 *    </Route>
 *
 *  INGAT: guard di frontend hanya demi kenyamanan tampilan. Keamanan
 *  sebenarnya ada di middleware backend (auth:sanctum & role).
 */
import { Navigate, Outlet } from 'react-router'
import { Loader } from '../components/Feedback'
import { useAuth } from '../context/AuthContext'
import { ForbiddenPage } from '../pages/StatusPages'

/**
 * Harus sudah login.
 *
 * Status 'loading' WAJIB ditangani lebih dulu. Saat halaman di-refresh, token
 * masih diperiksa ke /auth/me. Kalau langsung dianggap belum login, user yang
 * sebenarnya sudah login akan terlempar ke /login setiap kali refresh.
 */
export function RequireAuth() {
  const { status } = useAuth()

  if (status === 'loading') return <Loader text="Memeriksa sesi login..." />

  // replace: /login MENGGANTI riwayat, supaya tombol Back tidak kembali ke
  // halaman terlarang lalu dilempar ke /login lagi (berputar-putar).
  if (status !== 'authenticated') return <Navigate to="/login" replace />

  return <Outlet />
}

/**
 * Harus punya salah satu role.
 * Dipasang DI DALAM <RequireAuth>, jadi `user` pasti sudah terisi.
 *
 * Contoh: <Route element={<RequireRole roles={['admin']} />}>
 */
export function RequireRole({ roles }) {
  const { user } = useAuth()

  return roles.includes(user.role) ? <Outlet /> : <ForbiddenPage />
}

/** Hanya untuk yang BELUM login (halaman login). Sudah login -> ke Dashboard. */
export function GuestOnly() {
  const { status } = useAuth()

  if (status === 'loading') return <Loader text="Memeriksa sesi login..." />
  if (status === 'authenticated') return <Navigate to="/" replace />

  return <Outlet />
}
