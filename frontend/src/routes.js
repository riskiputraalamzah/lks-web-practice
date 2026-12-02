/**
 * ============================================================================
 *  Daftar route aplikasi (dibaca oleh App.jsx)
 * ============================================================================
 *  path       : pola URL, ":id" = parameter dinamis -> diterima komponen
 *               sebagai props.params.id
 *  component  : halaman yang ditampilkan
 *  guestOnly  : hanya untuk yang BELUM login (halaman login)
 *  roles      : role yang boleh membuka. Kosong/tidak ada = semua user login
 *
 *  Urutan penting: route dicek dari atas ke bawah, yang PERTAMA cocok dipakai.
 */
import CategoryFormPage from './pages/categories/CategoryFormPage'
import CategoryListPage from './pages/categories/CategoryListPage'
import DashboardPage from './pages/DashboardPage'
import LoanCreatePage from './pages/loans/LoanCreatePage'
import LoanListPage from './pages/loans/LoanListPage'
import LoginPage from './pages/LoginPage'
import ToolFormPage from './pages/tools/ToolFormPage'
import ToolListPage from './pages/tools/ToolListPage'

export const routes = [
  { path: '/login', component: LoginPage, guestOnly: true },

  { path: '/', component: DashboardPage },

  { path: '/categories', component: CategoryListPage, roles: ['admin'] },
  { path: '/categories/new', component: CategoryFormPage, roles: ['admin'] },
  { path: '/categories/:id/edit', component: CategoryFormPage, roles: ['admin'] },

  { path: '/tools', component: ToolListPage },
  { path: '/tools/new', component: ToolFormPage, roles: ['admin'] },
  { path: '/tools/:id/edit', component: ToolFormPage, roles: ['admin'] },

  { path: '/loans', component: LoanListPage },
  { path: '/loans/new', component: LoanCreatePage, roles: ['student'] },
]
