/**
 * Dashboard — contoh mengambil BEBERAPA endpoint SEKALIGUS (paralel)
 * dengan Promise.all, bukan satu per satu (lebih cepat).
 *
 * Trik: untuk sekadar menghitung jumlah data, minta per_page=1 lalu baca
 * meta.total dari pagination Laravel. Tidak perlu endpoint khusus.
 */
import { Alert, Loader } from '../components/Feedback'
import { useAuth } from '../context/AuthContext'
import { useFetch } from '../hooks/useFetch'
import { Link } from '../router/Router'
import { categoryService } from '../services/categoryService'
import { loanService } from '../services/loanService'
import { toolService } from '../services/toolService'

export default function DashboardPage() {
  const { user, isAdmin } = useAuth()

  const { data, loading, error, reload } = useFetch(async (signal) => {
    const [categories, tools, pending, approved] = await Promise.all([
      categoryService.list({}, signal),
      toolService.list({ per_page: 1 }, signal),
      loanService.list({ status: 'pending' }, signal),
      loanService.list({ status: 'approved' }, signal),
    ])

    return {
      categories: categories.data.length,
      tools: tools.meta.total,
      pending: pending.meta.total,
      approved: approved.meta.total,
    }
  }, [])

  return (
    <>
      <div className="page-header">
        <div>
          <h1>Halo, {user.name} 👋</h1>
          <p className="muted">
            {isAdmin
              ? 'Kelola data alat dan proses pengajuan peminjaman siswa.'
              : 'Lihat daftar alat dan ajukan peminjaman.'}
          </p>
        </div>
      </div>

      {loading && <Loader />}
      {error && (
        <Alert type="error" onRetry={reload}>
          {error.message}
        </Alert>
      )}

      {data && (
        <div className="stats">
          {isAdmin && <StatCard label="Kategori" value={data.categories} to="/categories" />}
          <StatCard label="Jenis Alat" value={data.tools} to="/tools" />
          <StatCard
            label={isAdmin ? 'Menunggu Persetujuan' : 'Pengajuan Saya (menunggu)'}
            value={data.pending}
            to="/loans?status=pending"
            highlight={data.pending > 0}
          />
          <StatCard
            label={isAdmin ? 'Sedang Dipinjam' : 'Sedang Saya Pinjam'}
            value={data.approved}
            to="/loans?status=approved"
          />
        </div>
      )}
    </>
  )
}

function StatCard({ label, value, to, highlight = false }) {
  return (
    <Link to={to} className={`card stat ${highlight ? 'stat-highlight' : ''}`}>
      <span className="stat-value">{value}</span>
      <span className="stat-label">{label}</span>
    </Link>
  )
}
