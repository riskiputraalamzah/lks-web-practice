/**
 * Service = kumpulan fungsi yang mewakili endpoint backend.
 * Komponen cukup memanggil authService.login(...) tanpa perlu tahu
 * URL, method, atau format body-nya.
 */
import { api } from '../lib/api'

export const authService = {
  /**
   * POST /api/auth/login
   * Response: { message, token, token_type, expires_in, user: {...} }
   */
  login: (email, password) => api.post('/auth/login', { email, password }),

  /** GET /api/auth/me  -> { data: user } */
  me: (signal) => api.get('/auth/me', { signal }),

  /** POST /api/auth/logout -> { message } */
  logout: () => api.post('/auth/logout'),
}
