import { api } from '../lib/api'

/**
 * Endpoint peminjaman (FLOW STATUS).
 *   pending -> approved -> returned
 *   pending -> rejected
 */
export const loanService = {
  /** GET /loans?status=&page=  (admin: semua, siswa: miliknya sendiri) */
  list: (query, signal) => api.get('/loans', { query, signal }),

  get: (id, signal) => api.get(`/loans/${id}`, { signal }),

  /** Siswa: POST /loans -> status awal "pending" */
  create: (payload) => api.post('/loans', payload),

  /** Siswa: DELETE /loans/:id (hanya saat pending) */
  cancel: (id) => api.delete(`/loans/${id}`),

  /** Admin: PATCH /loans/:id/approve */
  approve: (id) => api.patch(`/loans/${id}/approve`),

  /** Admin: PATCH /loans/:id/reject  body: { admin_note } */
  reject: (id, adminNote) => api.patch(`/loans/${id}/reject`, { admin_note: adminNote }),

  /** Admin: PATCH /loans/:id/return */
  markReturned: (id) => api.patch(`/loans/${id}/return`),
}
