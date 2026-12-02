/**
 * ============================================================================
 *  CRUD #2 — Form Alat (CREATE + UPDATE)
 * ============================================================================
 *  Pola sama dengan CategoryFormPage, ditambah:
 *   - dropdown kategori yang datanya diambil dari API (relasi)
 *   - konversi tipe data: input HTML selalu menghasilkan STRING,
 *     jadi stok & category_id diubah ke Number sebelum dikirim
 */
import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { Alert, Loader } from '../../components/Feedback'
import { FormField } from '../../components/FormField'
import { useToast } from '../../context/ToastContext'
import { useFetch } from '../../hooks/useFetch'
import { useForm } from '../../hooks/useForm'
import { categoryService } from '../../services/categoryService'
import { toolService } from '../../services/toolService'

const EMPTY = { category_id: '', code: '', name: '', stock: '0', description: '' }

export default function ToolFormPage() {
  const { id } = useParams() // bagian ":id" di URL, selalu berupa string
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const toast = useToast()
  const form = useForm(EMPTY)
  const { setValues } = form
  const [loading, setLoading] = useState(isEdit)
  const [message, setMessage] = useState(null)

  const categories = useFetch((signal) => categoryService.list({}, signal), [])

  useEffect(() => {
    if (!isEdit) return
    const controller = new AbortController()

    toolService
      .get(id, controller.signal)
      .then(({ data }) => {
        setValues({
          category_id: String(data.category_id), // <select> butuh string
          code: data.code,
          name: data.name,
          stock: String(data.stock),
          description: data.description ?? '',
        })
        setLoading(false)
      })
      .catch((err) => {
        if (err.name === 'AbortError') return
        setMessage(err.message)
        setLoading(false)
      })

    return () => controller.abort()
  }, [isEdit, id, setValues])

  async function handleSubmit(event) {
    event.preventDefault()
    form.setSubmitting(true)
    form.setErrors({})
    setMessage(null)

    // Siapkan payload dengan tipe data yang benar.
    const payload = {
      ...form.values,
      category_id: form.values.category_id ? Number(form.values.category_id) : null,
      stock: form.values.stock === '' ? null : Number(form.values.stock),
    }

    try {
      const res = isEdit
        ? await toolService.update(id, payload)
        : await toolService.create(payload)

      toast.success(res.message)
      navigate('/tools')
    } catch (err) {
      if (err.status === 422) form.setErrors(err.errors)
      else setMessage(err.message)
    } finally {
      form.setSubmitting(false)
    }
  }

  if (loading || categories.loading) return <Loader />

  return (
    <>
      <div className="page-header">
        <h1>{isEdit ? 'Edit Alat' : 'Tambah Alat'}</h1>
      </div>

      <form className="card form" onSubmit={handleSubmit} noValidate>
        <Alert type="error">{message ?? categories.error?.message}</Alert>

        <FormField label="Kategori" error={form.errors.category_id}>
          <select name="category_id" value={form.values.category_id} onChange={form.handleChange}>
            <option value="">-- Pilih kategori --</option>
            {categories.data?.data.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name}
              </option>
            ))}
          </select>
        </FormField>

        <div className="form-row">
          <FormField label="Kode Alat" error={form.errors.code} hint="Contoh: LAB-NET-005">
            <input name="code" value={form.values.code} onChange={form.handleChange} maxLength={30} />
          </FormField>

          <FormField label="Stok" error={form.errors.stock}>
            <input type="number" name="stock" min={0} value={form.values.stock} onChange={form.handleChange} />
          </FormField>
        </div>

        <FormField label="Nama Alat" error={form.errors.name}>
          <input name="name" value={form.values.name} onChange={form.handleChange} maxLength={150} />
        </FormField>

        <FormField label="Deskripsi" error={form.errors.description} hint="Opsional">
          <textarea name="description" rows={3} value={form.values.description} onChange={form.handleChange} />
        </FormField>

        <div className="form-actions">
          <Link to="/tools" className="btn">
            Batal
          </Link>
          <button type="submit" className="btn btn-primary" disabled={form.submitting}>
            {form.submitting ? 'Menyimpan...' : 'Simpan'}
          </button>
        </div>
      </form>
    </>
  )
}
