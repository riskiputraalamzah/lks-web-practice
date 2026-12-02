import { Link, NavLink, Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'

/**
 * Kerangka halaman setelah login: navbar + isi halaman.
 * Dipasang sebagai layout route di App.jsx. <Outlet/> adalah "lubang" tempat
 * halaman (route anak) ditampilkan, menggantikan props children.
 *
 * Menu disesuaikan dengan role user.
 * (Ini hanya soal TAMPILAN. Keamanan sebenarnya tetap di backend:
 *  siswa yang menembak endpoint admin langsung tetap ditolak 403.)
 */
const MENUS = [
  { to: '/', label: 'Dashboard', roles: ['admin', 'student'] },
  { to: '/categories', label: 'Kategori', roles: ['admin'] },
  { to: '/tools', label: 'Alat', roles: ['admin', 'student'] },
  { to: '/loans', label: 'Peminjaman', roles: ['admin'] },
  { to: '/loans', label: 'Peminjaman Saya', roles: ['student'] },
]

export function Layout() {
  const { user, logout } = useAuth()
  const { pathname } = useLocation()

  return (
    <div className="app">
      <header className="navbar">
        <div className="navbar-inner">
          <Link to="/" className="brand">
            🔧 Lab RPL
          </Link>
          <nav className="nav-links">
            {MENUS.filter((m) => m.roles.includes(user.role)).map((m) => (
              // NavLink = Link yang otomatis diberi class "active" (dan
              // aria-current="page") jika URL cocok. Menu "/loans" tetap aktif
              // di "/loans/new". Khusus "/" perlu `end` (harus sama persis),
              // karena semua URL diawali "/".
              <NavLink key={m.label} to={m.to} end={m.to === '/'}>
                {m.label}
              </NavLink>
            ))}
          </nav>
          <div className="nav-user">
            <span>
              {user.name} <small className="muted">({user.role_label})</small>
            </span>
            <button className="btn btn-sm" onClick={logout}>
              Logout
            </button>
          </div>
        </div>
      </header>
      <main className="container">
        {/* key={pathname}: paksa halaman dibuat ulang saat URL berubah.
            Tanpa key, pindah dari /categories/1/edit ke /categories/new memakai
            ULANG komponen CategoryFormPage yang sama (React melihat komponen
            sejenis di posisi yang sama), sehingga isi form lama ikut terbawa.
            Query string (?status=...) tidak termasuk pathname, jadi ganti tab
            status di halaman peminjaman tidak membuat ulang halaman. */}
        <Outlet key={pathname} />
      </main>
    </div>
  )
}
