/**
 * ============================================================================
 *  CRUD #2 — Daftar Alat (READ dengan PENCARIAN + FILTER + PAGINATION)
 * ============================================================================
 *  Semua filter dikirim sebagai query string:
 *     GET /api/tools?q=router&category_id=1&page=2
 *  Backend yang melakukan filter & pagination (bukan JavaScript di browser),
 *  sehingga tetap cepat walau datanya ribuan.
 *
 *  Admin  : tombol Edit & Hapus
 *  Siswa  : tombol Pinjam -> /loans/new?tool_id=ID
 */
import { useEffect, useState } from 'react'
import { Alert, EmptyState, Loader } from '../../components/Feedback'
import { Pagination } from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { useFetch } from '../../hooks/useFetch'
import { Link } from '../../router/Router'
import { categoryService } from '../../services/categoryService'
import { toolService } from '../../services/toolService'

export default function ToolListPage() {
  const { isAdmin } = useAuth()
  const toast = useToast()

  const [search, setSearch] = useState('')
  const [filters, setFilters] = useState({ q: '', category_id: '', page: 1 })

  // Debounce pencarian. Setiap filter berubah, halaman kembali ke 1.
  useEffect(() => {
    const timer = setTimeout(() => {
      setFilters((f) => (f.q === search.trim() ? f : { ...f, q: search.trim(), page: 1 }))
    }, 400)
    return () => clearTimeout(timer)
  }, [search])

  // Data alat: fetch ulang otomatis setiap `filters` berubah.
  const tools = useFetch((signal) => toolService.list(filters, signal), [filters])

  // Data kategori untuk dropdown filter (cukup diambil sekali).
  const categories = useFetch((signal) => categoryService.list({}, signal), [])

  async function handleDelete(tool) {
    if (!window.confirm(`Hapus alat "${tool.name}"?`)) return
    try {
      await toolService.remove(tool.id)
      toast.success(`Alat "${tool.name}" dihapus.`)
      tools.reload()
    } catch (err) {
      toast.error(err.message)
    }
  }

  const list = tools.data?.data ?? []

  return (
    <>
      <div className="page-header">
        <div>
          <h1>Daftar Alat</h1>
          <p className="muted">CRUD #2 — dengan relasi kategori, pencarian, filter, dan pagination.</p>
        </div>
        {isAdmin && (
          <Link to="/tools/new" className="btn btn-primary">
            + Tambah Alat
          </Link>
        )}
      </div>

      <div className="card">
        <div className="toolbar">
          <input
            type="search"
            placeholder="Cari nama atau kode alat..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
          <select
            value={filters.category_id}
            onChange={(e) => setFilters((f) => ({ ...f, category_id: e.target.value, page: 1 }))}
          >
            <option value="">Semua kategori</option>
            {categories.data?.data.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name}
              </option>
            ))}
          </select>
        </div>

        {tools.error && (
          <Alert type="error" onRetry={tools.reload}>
            {tools.error.message}
          </Alert>
        )}

        {tools.loading && !tools.data ? (
          <Loader />
        ) : list.length === 0 ? (
          <EmptyState>Alat tidak ditemukan.</EmptyState>
        ) : (
          <table className={`table ${tools.loading ? 'is-refreshing' : ''}`}>
            <thead>
              <tr>
                <th>Kode</th>
                <th>Nama Alat</th>
                <th>Kategori</th>
                <th className="text-center">Stok Tersedia</th>
                <th className="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {list.map((tool) => (
                <tr key={tool.id}>
                  <td>
                    <code>{tool.code}</code>
                  </td>
                  <td>
                    <strong>{tool.name}</strong>
                    {tool.description && <div className="muted small">{tool.description}</div>}
                  </td>
                  <td>{tool.category?.name}</td>
                  <td className="text-center">
                    <span className={tool.stock === 0 ? 'text-danger' : ''}>{tool.stock}</span>
                  </td>
                  <td className="text-right actions">
                    {isAdmin ? (
                      <>
                        <Link to={`/tools/${tool.id}/edit`} className="btn btn-sm">
                          Edit
                        </Link>
                        <button className="btn btn-sm btn-danger" onClick={() => handleDelete(tool)}>
                          Hapus
                        </button>
                      </>
                    ) : tool.stock > 0 ? (
                      <Link to={`/loans/new?tool_id=${tool.id}`} className="btn btn-sm btn-primary">
                        Pinjam
                      </Link>
                    ) : (
                      <span className="muted small">Stok habis</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}

        <Pagination
          meta={tools.data?.meta}
          onChange={(page) => setFilters((f) => ({ ...f, page }))}
        />
      </div>
    </>
  )
}
