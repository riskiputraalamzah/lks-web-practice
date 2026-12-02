/**
 * ============================================================================
 *  App — daftar semua route (React Router v7, declarative mode)
 * ============================================================================
 *  Route bersarang (nested) dibaca dari luar ke dalam. Contoh /tools/new:
 *
 *    RequireAuth      -> belum login?        ke /login
 *      Layout         -> navbar + <Outlet/>
 *        RequireRole  -> bukan admin?        halaman 403
 *          ToolFormPage
 *
 *  Route TANPA path (hanya element) disebut "layout route": tidak mengubah
 *  URL, hanya membungkus route anak. Guard dan Layout memakai cara ini.
 *
 *  Urutan penulisan route TIDAK penting. React Router memilih yang paling
 *  spesifik: /tools/new menang atas /tools/:id, dan "*" selalu terakhir.
 *
 *  Kenapa tidak memakai loader/action (data mode)?
 *  Supaya pengambilan data tetap terlihat jelas di komponen: useFetch/useForm
 *  -> service -> lib/api.js. Itulah inti materi komunikasi FE <-> BE.
 *  React Router di sini HANYA mengurus perpindahan halaman.
 */
import { Route, Routes } from 'react-router'
import { Layout } from './components/Layout'
import CategoryFormPage from './pages/categories/CategoryFormPage'
import CategoryListPage from './pages/categories/CategoryListPage'
import DashboardPage from './pages/DashboardPage'
import LoanCreatePage from './pages/loans/LoanCreatePage'
import LoanListPage from './pages/loans/LoanListPage'
import LoginPage from './pages/LoginPage'
import { NotFoundPage } from './pages/StatusPages'
import ToolFormPage from './pages/tools/ToolFormPage'
import ToolListPage from './pages/tools/ToolListPage'
import { GuestOnly, RequireAuth, RequireRole } from './router/guards'
import { ScrollToTop } from './router/ScrollToTop'

export default function App() {
  return (
    <>
      <ScrollToTop />

      <Routes>
        {/* ---------- Hanya yang BELUM login ---------- */}
        <Route element={<GuestOnly />}>
          <Route path="/login" element={<LoginPage />} />
        </Route>

        {/* ---------- Harus login ---------- */}
        <Route element={<RequireAuth />}>
          <Route element={<Layout />}>
            {/* Admin & siswa */}
            <Route path="/" element={<DashboardPage />} />
            <Route path="/tools" element={<ToolListPage />} />
            <Route path="/loans" element={<LoanListPage />} />

            {/* Khusus admin */}
            <Route element={<RequireRole roles={['admin']} />}>
              <Route path="/categories" element={<CategoryListPage />} />
              <Route path="/categories/new" element={<CategoryFormPage />} />
              {/* ":id" dibaca di halaman dengan useParams() */}
              <Route path="/categories/:id/edit" element={<CategoryFormPage />} />

              <Route path="/tools/new" element={<ToolFormPage />} />
              <Route path="/tools/:id/edit" element={<ToolFormPage />} />
            </Route>

            {/* Khusus siswa */}
            <Route element={<RequireRole roles={['student']} />}>
              <Route path="/loans/new" element={<LoanCreatePage />} />
            </Route>

            {/* URL lain -> 404. Ada di dalam RequireAuth, jadi yang belum
                login tetap diarahkan ke /login. */}
            <Route path="*" element={<NotFoundPage />} />
          </Route>
        </Route>
      </Routes>
    </>
  )
}
