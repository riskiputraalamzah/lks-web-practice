import { api } from '../lib/api'

/**
 * Endpoint kategori (CRUD #1).
 * Pola nama fungsi dibuat sama untuk semua resource:
 *   list, get, create, update, remove
 * sehingga mudah dihafal saat lomba.
 */
export const categoryService = {
  /** GET /categories?q=...   -> { data: [ ... ] }  (tanpa pagination) */
  list: (query, signal) => api.get('/categories', { query, signal }),

  /** GET /categories/:id     -> { data: {...} } */
  get: (id, signal) => api.get(`/categories/${id}`, { signal }),

  /** POST /categories        -> 201 { data: {...}, message } */
  create: (payload) => api.post('/categories', payload),

  /** PUT /categories/:id     -> { data: {...}, message } */
  update: (id, payload) => api.put(`/categories/${id}`, payload),

  /** DELETE /categories/:id  -> 204 (null) */
  remove: (id) => api.delete(`/categories/${id}`),
}
