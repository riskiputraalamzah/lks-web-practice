import { Link } from '../router/Router'

export function NotFoundPage() {
  return (
    <div className="status-page">
      <h1>404</h1>
      <p>Halaman tidak ditemukan.</p>
      <Link to="/" className="btn btn-primary">
        Kembali ke Dashboard
      </Link>
    </div>
  )
}

export function ForbiddenPage() {
  return (
    <div className="status-page">
      <h1>403</h1>
      <p>Anda tidak memiliki akses ke halaman ini.</p>
      <Link to="/" className="btn btn-primary">
        Kembali ke Dashboard
      </Link>
    </div>
  )
}
