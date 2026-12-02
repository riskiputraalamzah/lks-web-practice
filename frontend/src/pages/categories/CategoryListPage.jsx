/**
 * ============================================================================
 *  CRUD #1 — Daftar Kategori (READ + DELETE)
 * ============================================================================
 *  Pola yang ditunjukkan:
 *   - useFetch untuk GET data, otomatis fetch ulang saat kata kunci berubah
 *   - Pencarian dengan "debounce": request dikirim 400ms setelah user
 *     BERHENTI mengetik, bukan setiap huruf (hemat request ke server)
 *   - Hapus data: konfirmasi -> DELETE -> tangani 409 -> reload daftar
 */
import { useEffect, useState } from 'react'
import { Alert, EmptyState, Loader } from '../../components/Feedback'
import { useToast } from '../../context/ToastContext'
import { useFetch } from '../../hooks/useFetch'
import { Link } from '../../router/Router'
import { categoryService } from '../../services/categoryService'

export default function CategoryListPage() {
  const toast = useToast()
  const [search, setSearch] = useState('')         // nilai di input (berubah tiap ketik)
  const [keyword, setKeyword] = useState('')       // nilai yang dikirim ke server
  const [deletingId, setDeletingId] = useState(null)

  // Debounce: tunggu 400ms setelah user berhenti mengetik.
  useEffect(() => {
    const timer = setTimeout(() => setKeyword(search.trim()), 400)
    return () => clearTimeout(timer) // ketikan baru -> batalkan timer lama
  }, [search])

  const { data, loading, error, reload } = useFetch(
    (signal) => categoryService.list({ q: keyword }, signal),
    [keyword],
  )

  async function handleDelete(category) {
    if (!window.confirm(`Hapus kategori "${category.name}"?`)) return

    setDeletingId(category.id)
    try {
      await categoryService.remove(category.id) // 204 No Content
      toast.success(`Kategori "${category.name}" dihapus.`)
      reload() // ambil ulang daftar dari server agar data selalu sinkron
    } catch (err) {
      // 409: kategori masih dipakai alat -> pesan dari backend ditampilkan apa adanya
      toast.error(err.message)
    } finally {
      setDeletingId(null)
    }
  }

  const categories = data?.data ?? []

  return (
    <>
      <div className="page-header">
        <div>
          <h1>Kategori Alat</h1>
          <p className="muted">CRUD #1 — contoh CRUD dasar tanpa pagination.</p>
        </div>
        <Link to="/categories/new" className="btn btn-primary">
          + Tambah Kategori
        </Link>
      </div>

      <div className="card">
        <div className="toolbar">
          <input
            type="search"
            placeholder="Cari nama kategori..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>

        {error && (
          <Alert type="error" onRetry={reload}>
            {error.message}
          </Alert>
        )}

        {loading && !data ? (
          <Loader />
        ) : categories.length === 0 ? (
          <EmptyState>{keyword ? 'Kategori tidak ditemukan.' : 'Belum ada kategori.'}</EmptyState>
        ) : (
          <table className={`table ${loading ? 'is-refreshing' : ''}`}>
            <thead>
              <tr>
                <th>#</th>
                <th>Nama</th>
                <th>Deskripsi</th>
                <th className="text-center">Jumlah Alat</th>
                <th className="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {categories.map((category, index) => (
                // key WAJIB unik & stabil -> pakai id dari database, bukan index
                <tr key={category.id}>
                  <td>{index + 1}</td>
                  <td>
                    <strong>{category.name}</strong>
                  </td>
                  <td className="muted">{category.description || '-'}</td>
                  <td className="text-center">{category.tools_count}</td>
                  <td className="text-right actions">
                    <Link to={`/categories/${category.id}/edit`} className="btn btn-sm">
                      Edit
                    </Link>
                    <button
                      className="btn btn-sm btn-danger"
                      onClick={() => handleDelete(category)}
                      disabled={deletingId === category.id}
                    >
                      {deletingId === category.id ? 'Menghapus...' : 'Hapus'}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </>
  )
}
