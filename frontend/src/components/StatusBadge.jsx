/**
 * Badge warna untuk status peminjaman.
 * Label teks diambil dari backend (status_label) supaya satu sumber kebenaran;
 * frontend hanya menentukan warnanya.
 */
const COLORS = {
  pending: 'badge-warning',
  approved: 'badge-info',
  rejected: 'badge-danger',
  returned: 'badge-success',
}

export function StatusBadge({ status, label }) {
  return <span className={`badge ${COLORS[status] ?? ''}`}>{label ?? status}</span>
}
