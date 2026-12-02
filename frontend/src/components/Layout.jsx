import { useAuth } from '../context/AuthContext'
import { Link, useRouter } from '../router/Router'

/**
 * Kerangka halaman setelah login: navbar + isi halaman.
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

export function Layout({ children }) {
  const { user, logout } = useAuth()
  const { pathname } = useRouter()

  const isActive = (to) => (to === '/' ? pathname === '/' : pathname.startsWith(to))

  return (
    <div className="app">
      <header className="navbar">
        <div className="navbar-inner">
          <Link to="/" className="brand">
            🔧 Lab RPL
          </Link>
          <nav className="nav-links">
            {MENUS.filter((m) => m.roles.includes(user.role)).map((m) => (
              <Link key={m.label} to={m.to} className={isActive(m.to) ? 'active' : ''}>
                {m.label}
              </Link>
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
      <main className="container">{children}</main>
    </div>
  )
}
