/**
 * ============================================================================
 *  CRUD #1 — Form Kategori (CREATE + UPDATE dalam SATU komponen)
 * ============================================================================
 *  Route:
 *    /categories/new        -> mode tambah  (id tidak ada)
 *    /categories/:id/edit   -> mode edit    (id ada)
 *
 *  Alur mode edit:
 *    1. GET /categories/:id  -> isi form dengan data lama
 *    2. User ubah data       -> PUT /categories/:id
 *
 *  Pola submit yang dipakai di SEMUA form project ini:
 *    try {
 *      await service.create/update(...)
 *      toast sukses + pindah halaman
 *    } catch (err) {
 *      422 -> tampilkan err.errors per field
 *      lainnya -> tampilkan err.message
 *    } finally {
 *      setSubmitting(false)
 *    }
 */
import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { Alert, Loader } from '../../components/Feedback'
import { FormField } from '../../components/FormField'
import { useToast } from '../../context/ToastContext'
import { useForm } from '../../hooks/useForm'
import { categoryService } from '../../services/categoryService'

export default function CategoryFormPage() {
  const { id } = useParams() // bagian ":id" di URL, selalu berupa string
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const toast = useToast()
  const form = useForm({ name: '', description: '' })
  const { setValues } = form
  const [loading, setLoading] = useState(isEdit)
  const [message, setMessage] = useState(null)

  // Mode edit: ambil data lama lalu masukkan ke form.
  useEffect(() => {
    if (!isEdit) return
    const controller = new AbortController()

    categoryService
      .get(id, controller.signal)
      .then((res) => {
        setValues({
          name: res.data.name,
          description: res.data.description ?? '', // null -> '' agar input tetap "controlled"
        })
        setLoading(false)
      })
      .catch((err) => {
        if (err.name === 'AbortError') return
        setMessage(err.message) // contoh: 404 data tidak ditemukan
        setLoading(false)
      })

    return () => controller.abort()
  }, [isEdit, id, setValues])

  async function handleSubmit(event) {
    event.preventDefault()
    form.setSubmitting(true)
    form.setErrors({})
    setMessage(null)

    try {
      const res = isEdit
        ? await categoryService.update(id, form.values)
        : await categoryService.create(form.values)

      toast.success(res.message) // pesan sukses dari backend
      navigate('/categories')
    } catch (err) {
      if (err.status === 422) {
        form.setErrors(err.errors)
      } else {
        setMessage(err.message)
      }
    } finally {
      form.setSubmitting(false)
    }
  }

  if (loading) return <Loader />

  return (
    <>
      <div className="page-header">
        <h1>{isEdit ? 'Edit Kategori' : 'Tambah Kategori'}</h1>
      </div>

      <form className="card form" onSubmit={handleSubmit} noValidate>
        <Alert type="error">{message}</Alert>

        <FormField label="Nama Kategori" error={form.errors.name}>
          <input name="name" value={form.values.name} onChange={form.handleChange} maxLength={100} />
        </FormField>

        <FormField label="Deskripsi" error={form.errors.description} hint="Opsional">
          <textarea
            name="description"
            rows={3}
            value={form.values.description}
            onChange={form.handleChange}
          />
        </FormField>

        <div className="form-actions">
          <Link to="/categories" className="btn">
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
