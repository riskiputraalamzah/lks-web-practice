/**
 * Modal tolak peminjaman.
 * Contoh bahwa error validasi 422 juga bisa ditampilkan di dalam modal,
 * bukan hanya di halaman form (field admin_note wajib diisi).
 */
import { useState } from 'react'
import { Alert } from '../../components/Feedback'
import { FormField } from '../../components/FormField'
import { Modal } from '../../components/Modal'
import { useForm } from '../../hooks/useForm'
import { loanService } from '../../services/loanService'

export default function RejectLoanModal({ loan, onClose, onRejected }) {
  const form = useForm({ admin_note: '' })
  const [message, setMessage] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault()
    form.setSubmitting(true)
    form.setErrors({})
    setMessage(null)

    try {
      const res = await loanService.reject(loan.id, form.values.admin_note)
      onRejected(res.message)
    } catch (err) {
      if (err.status === 422) form.setErrors(err.errors)
      else setMessage(err.message)
      form.setSubmitting(false)
    }
  }

  return (
    <Modal title="Tolak Peminjaman" onClose={onClose}>
      <form onSubmit={handleSubmit} noValidate>
        <p className="muted">
          {loan.user?.name} — {loan.tool?.name} ({loan.quantity} unit)
        </p>

        <Alert type="error">{message}</Alert>

        <FormField label="Alasan penolakan" error={form.errors.admin_note}>
          <textarea
            name="admin_note"
            rows={3}
            value={form.values.admin_note}
            onChange={form.handleChange}
            autoFocus
          />
        </FormField>

        <div className="form-actions">
          <button type="button" className="btn" onClick={onClose}>
            Batal
          </button>
          <button type="submit" className="btn btn-danger" disabled={form.submitting}>
            {form.submitting ? 'Memproses...' : 'Tolak'}
          </button>
        </div>
      </form>
    </Modal>
  )
}
