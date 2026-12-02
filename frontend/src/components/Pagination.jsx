/**
 * Pagination berdasarkan "meta" dari Laravel paginate():
 *   meta = { current_page, last_page, per_page, total, from, to }
 *
 * Contoh:
 *   <Pagination meta={data.meta} onChange={setPage} />
 */
export function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) {
    return meta ? <p className="pagination-info">Total {meta.total} data</p> : null
  }

  const { current_page: page, last_page: lastPage } = meta
  const pages = Array.from({ length: lastPage }, (_, i) => i + 1)

  return (
    <nav className="pagination" aria-label="Navigasi halaman">
      <span className="pagination-info">
        Menampilkan {meta.from}–{meta.to} dari {meta.total} data
      </span>
      <div className="pagination-buttons">
        <button className="btn btn-sm" disabled={page <= 1} onClick={() => onChange(page - 1)}>
          ‹ Sebelumnya
        </button>
        {pages.map((p) => (
          <button
            key={p}
            className={`btn btn-sm ${p === page ? 'btn-primary' : ''}`}
            onClick={() => onChange(p)}
            aria-current={p === page ? 'page' : undefined}
          >
            {p}
          </button>
        ))}
        <button className="btn btn-sm" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>
          Berikutnya ›
        </button>
      </div>
    </nav>
  )
}
