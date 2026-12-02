/**
 * ============================================================================
 *  AuthContext — state login global (siapa user yang sedang login)
 * ============================================================================
 *
 * Context dipakai agar data user bisa diakses dari komponen mana pun
 * tanpa "prop drilling" (oper props berlapis-lapis).
 *
 * Status:
 *   'loading'       -> sedang cek token ke /auth/me (saat halaman di-refresh)
 *   'authenticated' -> sudah login, `user` terisi
 *   'guest'         -> belum login
 *
 * Pemakaian di komponen:
 *   const { user, status, login, logout } = useAuth()
 */
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { setUnauthorizedHandler, tokenStorage } from '../lib/api'
import { authService } from '../services/authService'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // Jika tidak ada token, langsung 'guest' tanpa perlu request ke server.
  const [status, setStatus] = useState(() => (tokenStorage.get() ? 'loading' : 'guest'))
  // Pesan untuk halaman login, misal "Sesi berakhir".
  const [notice, setNotice] = useState(null)

  // Dijalankan saat logout ATAU saat token ditolak server (401).
  const clearSession = useCallback((message = null) => {
    tokenStorage.clear()
    setUser(null)
    setStatus('guest')
    setNotice(message)
  }, [])

  // Daftarkan handler 401 ke api.js: token kedaluwarsa -> logout otomatis.
  useEffect(() => {
    setUnauthorizedHandler(() => clearSession('Sesi Anda telah berakhir, silakan login kembali.'))
    return () => setUnauthorizedHandler(null)
  }, [clearSession])

  // Saat aplikasi pertama dibuka (atau di-refresh): kalau ada token di
  // localStorage, pastikan token masih valid dengan memanggil /auth/me.
  useEffect(() => {
    if (!tokenStorage.get()) return

    const controller = new AbortController()

    authService
      .me(controller.signal)
      .then((res) => {
        setUser(res.data)
        setStatus('authenticated')
      })
      .catch((err) => {
        if (err.name === 'AbortError') return
        clearSession() // token tidak valid -> anggap belum login
      })

    return () => controller.abort()
  }, [clearSession])

  const login = useCallback(async (email, password) => {
    // Jika gagal, error (ApiError) DILEMPAR ke komponen LoginPage
    // supaya pesan error bisa ditampilkan di form.
    const res = await authService.login(email, password)

    tokenStorage.set(res.token)
    setUser(res.user)
    setStatus('authenticated')
    setNotice(null)
    return res.user
  }, [])

  const logout = useCallback(async () => {
    try {
      // Beri tahu server agar token dihapus dari tabel personal_access_tokens.
      await authService.logout()
    } catch {
      // Walau request gagal (misal server mati), sesi lokal tetap dihapus.
    } finally {
      clearSession('Anda berhasil logout.')
    }
  }, [clearSession])

  const value = useMemo(
    () => ({
      user,
      status,
      notice,
      isAdmin: user?.role === 'admin',
      login,
      logout,
    }),
    [user, status, notice, login, logout],
  )

  return <AuthContext value={value}>{children}</AuthContext>
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth() harus dipakai di dalam <AuthProvider>')
  return ctx
}
