/**
 * ============================================================================
 *  Halaman Login — contoh lengkap alur form -> backend
 * ============================================================================
 *  1. User isi email & password (controlled input lewat useForm)
 *  2. Submit -> login() di AuthContext -> POST /api/auth/login
 *  3. Berhasil -> token disimpan, status jadi 'authenticated', pindah ke "/"
 *     Gagal 422 -> error per field ditampilkan di bawah input
 *     Gagal 401 -> "Email atau password salah." ditampilkan di atas form
 */
import { useState } from 'react'
import { Alert } from '../components/Feedback'
import { FormField } from '../components/FormField'
import { useAuth } from '../context/AuthContext'
import { useForm } from '../hooks/useForm'
import { useRouter } from '../router/Router'

export default function LoginPage() {
  const { login, notice } = useAuth()
  const { navigate } = useRouter()
  const form = useForm({ email: '', password: '' })
  const [message, setMessage] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault() // cegah form me-reload halaman

    form.setSubmitting(true)
    form.setErrors({})
    setMessage(null)

    try {
      await login(form.values.email, form.values.password)
      navigate('/', { replace: true })
    } catch (err) {
      if (err.status === 422) form.setErrors(err.errors) // error validasi per field
      setMessage(err.message) // 401 / server mati / dll
      form.setSubmitting(false)
    }
    // Catatan: setSubmitting(false) tidak dipanggil saat sukses karena
    // komponen ini langsung ditutup (pindah halaman).
  }

  return (
    <div className="auth-page">
      <form className="card auth-card" onSubmit={handleSubmit} noValidate>
        <h1>Peminjaman Alat Lab</h1>
        <p className="muted">Silakan login untuk melanjutkan.</p>

        {!message && notice && <Alert type="info">{notice}</Alert>}
        <Alert type="error">{message}</Alert>

        <FormField label="Email" error={form.errors.email}>
          <input
            type="email"
            name="email"
            autoComplete="username"
            value={form.values.email}
            onChange={form.handleChange}
            autoFocus
          />
        </FormField>

        <FormField label="Password" error={form.errors.password}>
          <input
            type="password"
            name="password"
            autoComplete="current-password"
            value={form.values.password}
            onChange={form.handleChange}
          />
        </FormField>

        <button type="submit" className="btn btn-primary btn-block" disabled={form.submitting}>
          {form.submitting ? 'Memproses...' : 'Login'}
        </button>

        <div className="demo-accounts">
          <strong>Akun demo</strong> (password: <code>password</code>)
          <br />
          Admin: <code>admin@lab.test</code> · Siswa: <code>siswa@lab.test</code>
        </div>
      </form>
    </div>
  )
}
