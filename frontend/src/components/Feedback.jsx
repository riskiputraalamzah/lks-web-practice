/**
 * Komponen kecil untuk 3 kondisi umum saat mengambil data:
 * loading, error, dan data kosong.
 */

export function Loader({ text = 'Memuat data...' }) {
  return (
    <div className="loader">
      <span className="spinner" aria-hidden="true" />
      {text}
    </div>
  )
}

/** Kotak pesan. type: 'error' | 'success' | 'info' */
export function Alert({ type = 'info', children, onRetry }) {
  if (!children) return null
  return (
    <div className={`alert alert-${type}`} role="alert">
      <span>{children}</span>
      {onRetry && (
        <button type="button" className="btn btn-sm" onClick={onRetry}>
          Coba lagi
        </button>
      )}
    </div>
  )
}

export function EmptyState({ children }) {
  return <div className="empty">{children}</div>
}
