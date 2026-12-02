import { api } from '../lib/api'

/** Endpoint alat (CRUD #2, dengan pencarian, filter, dan pagination). */
export const toolService = {
  /**
   * GET /tools?q=&category_id=&page=&per_page=
   * -> { data: [...], links: {...}, meta: { current_page, last_page, total, ... } }
   */
  list: (query, signal) => api.get('/tools', { query, signal }),

  get: (id, signal) => api.get(`/tools/${id}`, { signal }),

  create: (payload) => api.post('/tools', payload),

  update: (id, payload) => api.put(`/tools/${id}`, payload),

  remove: (id) => api.delete(`/tools/${id}`),
}
