/**
 * ============================================================================
 *  Peminjaman — FLOW STATUS (pending -> approved -> returned / rejected)
 * ============================================================================
 *  Pola yang ditunjukkan:
 *   - Filter status & nomor halaman disimpan di URL (?status=pending&page=2)
 *     supaya selalu sejalan (ganti filter = kembali ke halaman 1), bisa di-refresh,
 *     di-bookmark, dan ditautkan dari Dashboard. Dibaca & diubah dengan
 *     useSearchParams, mirip useState tetapi nilainya tinggal di URL.
 *   - Tombol aksi ditentukan oleh `allowed_next` dari backend, sehingga
 *     aturan flow TIDAK ditulis dua kali (backend tetap satu-satunya sumber
 *     kebenaran). Frontend hanya menambah pengecekan role.
 *   - Aksi PATCH tanpa body (approve/return) dan dengan body (reject).
 *   - State "actingId" untuk men-disable tombol di baris yang sedang diproses.
 */
import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Alert, EmptyState, Loader } from '../../components/Feedback'
import { Pagination } from '../../components/Pagination'
import { StatusBadge } from '../../components/StatusBadge'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { useFetch } from '../../hooks/useFetch'
import { formatDate } from '../../lib/format'
import { loanService } from '../../services/loanService'
import RejectLoanModal from './RejectLoanModal'

const TABS = [
  { value: '', label: 'Semua' },
  { value: 'pending', label: 'Menunggu' },
  { value: 'approved', label: 'Dipinjam' },
  { value: 'returned', label: 'Dikembalikan' },
  { value: 'rejected', label: 'Ditolak' },
]

export default function LoanListPage() {
  const { isAdmin } = useAuth()
  const [searchParams, setSearchParams] = useSearchParams()
  const toast = useToast()

  const status = searchParams.get('status') ?? ''
  // Nilai dari URL bisa diubah siapa saja (?page=abc), jadi dipastikan angka >= 1.
  const page = Math.max(1, parseInt(searchParams.get('page'), 10) || 1)
  const [actingId, setActingId] = useState(null)
  const [rejecting, setRejecting] = useState(null) // loan yang sedang ditolak (modal)

  const { data, loading, error, reload } = useFetch(
    (signal) => loanService.list({ status, page }, signal),
    [status, page],
  )

  /** Tulis filter ke URL. Nilai bawaan (semua status, halaman 1) tidak ditulis. */
  function applyFilter(nextStatus, nextPage = 1) {
    const params = {}
    if (nextStatus) params.status = nextStatus
    if (nextPage > 1) params.page = nextPage
    // replace: ganti tab/halaman tidak menambah riwayat Back.
    setSearchParams(params, { replace: true })
  }

  // Halaman bisa melebihi batas, misal data terakhir di halaman 2 baru saja
  // disetujui sehingga tab "Menunggu" tinggal 1 halaman -> mundur ke halaman
  // terakhir. Cukup dicek saat `data` baru datang.
  useEffect(() => {
    const lastPage = data?.meta.last_page
    if (lastPage && page > lastPage) applyFilter(status, lastPage)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [data])

  /**
   * Helper untuk menjalankan aksi apa pun pada satu peminjaman.
   * Setelah sukses -> reload() agar daftar & stok sesuai kondisi terbaru
   * di server (lebih aman daripada mengubah state lokal secara manual).
   */
  async function runAction(loan, action, confirmText, successText = 'Berhasil.') {
    if (confirmText && !window.confirm(confirmText)) return

    setActingId(loan.id)
    try {
      const res = await action()
      // DELETE (204) tidak punya body -> res = null, pakai pesan cadangan
      toast.success(res?.message ?? successText)
      reload()
    } catch (err) {
      // 409 contoh: stok tidak cukup / status sudah berubah oleh admin lain
      toast.error(err.message)
    } finally {
      setActingId(null)
    }
  }

  const loans = data?.data ?? []

  return (
    <>
      <div className="page-header">
        <div>
          <h1>{isAdmin ? 'Pengajuan Peminjaman' : 'Peminjaman Saya'}</h1>
          <p className="muted">
            Alur: Menunggu → Dipinjam → Dikembalikan, atau Menunggu → Ditolak.
          </p>
        </div>
        {!isAdmin && (
          <Link to="/loans/new" className="btn btn-primary">
            + Ajukan Peminjaman
          </Link>
        )}
      </div>

      <div className="card">
        <div className="tabs" role="tablist">
          {TABS.map((tab) => (
            <button
              key={tab.value}
              role="tab"
              aria-selected={status === tab.value}
              className={`tab ${status === tab.value ? 'active' : ''}`}
              onClick={() => applyFilter(tab.value)}
            >
              {tab.label}
            </button>
          ))}
        </div>

        {error && (
          <Alert type="error" onRetry={reload}>
            {error.message}
          </Alert>
        )}

        {loading && !data ? (
          <Loader />
        ) : loans.length === 0 ? (
          <EmptyState>Tidak ada data peminjaman.</EmptyState>
        ) : (
          <table className={`table ${loading ? 'is-refreshing' : ''}`}>
            <thead>
              <tr>
                {isAdmin && <th>Peminjam</th>}
                <th>Alat</th>
                <th className="text-center">Jumlah</th>
                <th>Tanggal</th>
                <th>Keperluan</th>
                <th>Status</th>
                <th className="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {loans.map((loan) => {
                const busy = actingId === loan.id
                const can = (next) => loan.allowed_next.includes(next)

                return (
                  <tr key={loan.id}>
                    {isAdmin && <td>{loan.user?.name}</td>}
                    <td>
                      <strong>{loan.tool?.name}</strong>
                      <div className="muted small">{loan.tool?.code}</div>
                    </td>
                    <td className="text-center">{loan.quantity}</td>
                    <td className="small">
                      {formatDate(loan.borrow_date)} – {formatDate(loan.due_date)}
                    </td>
                    <td className="small">{loan.purpose}</td>
                    <td>
                      <StatusBadge status={loan.status} label={loan.status_label} />
                      {loan.admin_note && <div className="muted small">Catatan: {loan.admin_note}</div>}
                    </td>
                    <td className="text-right actions">
                      {isAdmin && can('approved') && (
                        <button
                          className="btn btn-sm btn-primary"
                          disabled={busy}
                          onClick={() =>
                            runAction(loan, () => loanService.approve(loan.id), `Setujui peminjaman ${loan.tool?.name}?`)
                          }
                        >
                          Setujui
                        </button>
                      )}
                      {isAdmin && can('rejected') && (
                        <button className="btn btn-sm btn-danger" disabled={busy} onClick={() => setRejecting(loan)}>
                          Tolak
                        </button>
                      )}
                      {isAdmin && can('returned') && (
                        <button
                          className="btn btn-sm"
                          disabled={busy}
                          onClick={() =>
                            runAction(loan, () => loanService.markReturned(loan.id), 'Tandai alat sudah dikembalikan?')
                          }
                        >
                          Tandai Kembali
                        </button>
                      )}
                      {!isAdmin && loan.status === 'pending' && (
                        <button
                          className="btn btn-sm btn-danger"
                          disabled={busy}
                          onClick={() =>
                            runAction(
                              loan,
                              () => loanService.cancel(loan.id),
                              'Batalkan pengajuan ini?',
                              'Pengajuan dibatalkan.',
                            )
                          }
                        >
                          Batalkan
                        </button>
                      )}
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        )}

        <Pagination meta={data?.meta} onChange={(next) => applyFilter(status, next)} />
      </div>

      {rejecting && (
        <RejectLoanModal
          loan={rejecting}
          onClose={() => setRejecting(null)}
          onRejected={(message) => {
            setRejecting(null)
            toast.success(message)
            reload()
          }}
        />
      )}
    </>
  )
}
