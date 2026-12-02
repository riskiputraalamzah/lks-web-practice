/**
 * Siswa mengajukan peminjaman  ->  POST /api/loans  ->  status "pending".
 *
 * Pola yang ditunjukkan:
 *   - Membaca query string dari URL dengan useSearchParams: /loans/new?tool_id=3
 *     (dikirim dari tombol "Pinjam" di halaman Daftar Alat)
 *   - Validasi ringan di frontend (UX cepat) + validasi WAJIB di backend
 *     (keamanan). Frontend boleh dilewati orang iseng, backend tidak.
 *   - Error stok tidak cukup datang sebagai 422 di field "quantity",
 *     jadi otomatis tampil di bawah input jumlah.
 */
import { useMemo } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router'
import { Alert, Loader } from '../../components/Feedback'
import { FormField } from '../../components/FormField'
import { useToast } from '../../context/ToastContext'
import { useFetch } from '../../hooks/useFetch'
import { useForm } from '../../hooks/useForm'
import { todayISO } from '../../lib/format'
import { loanService } from '../../services/loanService'
import { toolService } from '../../services/toolService'

export default function LoanCreatePage() {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const toast = useToast()

  const today = todayISO()
  const form = useForm({
    tool_id: searchParams.get('tool_id') ?? '',
    quantity: '1',
    borrow_date: today,
    due_date: today,
    purpose: '',
  })

  // Ambil daftar alat untuk dropdown (maks 50 per halaman, sesuai batas backend).
  const tools = useFetch((signal) => toolService.list({ per_page: 50 }, signal), [])

  // useMemo: cari alat yang dipilih tanpa menghitung ulang di setiap render.
  const selectedTool = useMemo(
    () => tools.data?.data.find((t) => String(t.id) === String(form.values.tool_id)),
    [tools.data, form.values.tool_id],
  )

  async function handleSubmit(event) {
    event.preventDefault()
    form.setErrors({})

    // Validasi sisi frontend (opsional, hanya untuk respon cepat).
    if (selectedTool && Number(form.values.quantity) > selectedTool.stock) {
      form.setErrors({ quantity: [`Maksimal ${selectedTool.stock} unit.`] })
      return
    }

    form.setSubmitting(true)
    try {
      const res = await loanService.create({
        ...form.values,
        tool_id: form.values.tool_id ? Number(form.values.tool_id) : null,
        quantity: Number(form.values.quantity),
      })
      toast.success(res.message)
      navigate('/loans')
    } catch (err) {
      if (err.status === 422) form.setErrors(err.errors)
      else toast.error(err.message)
    } finally {
      form.setSubmitting(false)
    }
  }

  if (tools.loading) return <Loader />

  return (
    <>
      <div className="page-header">
        <h1>Ajukan Peminjaman</h1>
      </div>

      <form className="card form" onSubmit={handleSubmit} noValidate>
        <Alert type="error">{tools.error?.message}</Alert>

        <FormField
          label="Alat"
          error={form.errors.tool_id}
          hint={selectedTool ? `Stok tersedia: ${selectedTool.stock}` : undefined}
        >
          <select name="tool_id" value={form.values.tool_id} onChange={form.handleChange}>
            <option value="">-- Pilih alat --</option>
            {tools.data?.data.map((t) => (
              <option key={t.id} value={t.id} disabled={t.stock === 0}>
                {t.code} — {t.name} (stok {t.stock})
              </option>
            ))}
          </select>
        </FormField>

        <div className="form-row">
          <FormField label="Jumlah" error={form.errors.quantity}>
            <input
              type="number"
              name="quantity"
              min={1}
              max={selectedTool?.stock}
              value={form.values.quantity}
              onChange={form.handleChange}
            />
          </FormField>
          <FormField label="Tanggal Pinjam" error={form.errors.borrow_date}>
            <input type="date" name="borrow_date" min={today} value={form.values.borrow_date} onChange={form.handleChange} />
          </FormField>
          <FormField label="Rencana Kembali" error={form.errors.due_date}>
            <input
              type="date"
              name="due_date"
              min={form.values.borrow_date}
              value={form.values.due_date}
              onChange={form.handleChange}
            />
          </FormField>
        </div>

        <FormField label="Keperluan" error={form.errors.purpose}>
          <input
            name="purpose"
            placeholder="Contoh: praktik konfigurasi jaringan"
            value={form.values.purpose}
            onChange={form.handleChange}
            maxLength={255}
          />
        </FormField>

        <div className="form-actions">
          <Link to="/loans" className="btn">
            Batal
          </Link>
          <button type="submit" className="btn btn-primary" disabled={form.submitting}>
            {form.submitting ? 'Mengirim...' : 'Ajukan'}
          </button>
        </div>
      </form>
    </>
  )
}
