/**
 * ============================================================================
 *  useForm — custom hook untuk form CREATE / UPDATE
 * ============================================================================
 *
 * Mengurus:
 *   values      -> isi form (controlled input)
 *   errors      -> error validasi dari Laravel (422), bentuk { field: ['pesan'] }
 *   submitting  -> true saat request berjalan (tombol simpan di-disable,
 *                  mencegah data tersimpan dobel karena tombol diklik 2x)
 *
 * Contoh:
 *   const form = useForm({ name: '', description: '' })
 *   <input name="name" value={form.values.name} onChange={form.handleChange} />
 *   {form.errors.name && <p>{form.errors.name[0]}</p>}
 */
import { useCallback, useState } from 'react'

export function useForm(initialValues) {
  const [values, setValues] = useState(initialValues)
  const [errors, setErrors] = useState({})
  const [submitting, setSubmitting] = useState(false)

  // Satu handler untuk SEMUA input: memakai atribut name sebagai key.
  const handleChange = useCallback((event) => {
    const { name, value, type } = event.target
    setValues((prev) => ({
      ...prev,
      // input number tetap disimpan sebagai string agar bisa dikosongkan;
      // konversi ke Number dilakukan saat submit.
      [name]: type === 'checkbox' ? event.target.checked : value,
    }))
    // Hapus error field itu begitu user mulai memperbaikinya.
    setErrors((prev) => (prev[name] ? { ...prev, [name]: undefined } : prev))
  }, [])

  return {
    values,
    setValues, // dipakai saat mode edit: isi form dengan data dari server
    errors,
    setErrors,
    submitting,
    setSubmitting,
    handleChange,
  }
}
