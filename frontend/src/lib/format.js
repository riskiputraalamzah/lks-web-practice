/**
 * Helper format tampilan. Backend mengirim tanggal dalam format standar
 * ("2026-12-02" / ISO 8601); mengubahnya ke format Indonesia adalah
 * tugas frontend.
 */
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
})

export function formatDate(value) {
  if (!value) return '-'
  // "2026-12-02" (tanpa jam) dibaca sebagai jam 00:00 waktu lokal,
  // supaya tanggalnya tidak bergeser karena zona waktu.
  const date = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value)
  return dateFormatter.format(date)
}

/** Tanggal hari ini dalam format YYYY-MM-DD (untuk <input type="date">). */
export function todayISO() {
  const d = new Date()
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
