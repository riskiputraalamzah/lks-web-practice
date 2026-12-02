/**
 * ============================================================================
 *  App — memilih halaman berdasarkan URL + menjaga akses (route guard)
 * ============================================================================
 *  Urutan pengecekan untuk setiap URL:
 *    1. Cari route yang cocok (matchPath). Tidak ada -> 404
 *    2. Masih cek token (status 'loading')  -> tampilkan loader
 *    3. Halaman guestOnly tapi sudah login  -> lempar ke "/"
 *    4. Halaman butuh login tapi belum      -> lempar ke "/login"
 *    5. Role tidak sesuai                   -> halaman 403
 *    6. Lolos semua                         -> tampilkan halaman
 */
import { Loader } from './components/Feedback'
import { Layout } from './components/Layout'
import { useAuth } from './context/AuthContext'
import { ForbiddenPage, NotFoundPage } from './pages/StatusPages'
import { matchPath, Navigate, useRouter } from './router/Router'
import { routes } from './routes'

function findRoute(pathname) {
  for (const route of routes) {
    const params = matchPath(route.path, pathname)
    if (params) return { route, params }
  }
  return null
}

export default function App() {
  const { pathname } = useRouter()
  const { status, user } = useAuth()

  if (status === 'loading') {
    return <Loader text="Memeriksa sesi login..." />
  }

  const match = findRoute(pathname)
  const isLoggedIn = status === 'authenticated'

  if (!match) {
    return isLoggedIn ? (
      <Layout>
        <NotFoundPage />
      </Layout>
    ) : (
      <Navigate to="/login" replace />
    )
  }

  const { route, params } = match
  const Page = route.component

  if (route.guestOnly) {
    return isLoggedIn ? <Navigate to="/" replace /> : <Page params={params} />
  }

  if (!isLoggedIn) {
    return <Navigate to="/login" replace />
  }

  if (route.roles && !route.roles.includes(user.role)) {
    return (
      <Layout>
        <ForbiddenPage />
      </Layout>
    )
  }

  return (
    <Layout>
      {/* key={pathname}: paksa halaman dibuat ulang saat URL berubah,
          misal dari /categories/1/edit ke /categories/new, supaya state
          form tidak terbawa dari halaman sebelumnya. */}
      <Page key={pathname} params={params} />
    </Layout>
  )
}
