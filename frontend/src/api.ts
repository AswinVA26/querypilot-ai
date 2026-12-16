import axios from 'axios'

// Use the same-origin API by default. Vite proxies /api to the local Laravel
// server during development; production can override this with VITE_API_URL.
export const api = axios.create({
  baseURL: (import.meta.env.VITE_API_URL || '/api').replace(/\/$/, ''),
  headers: { Accept: 'application/json', 'Content-Type': 'application/json' }
})

api.interceptors.request.use(config => {
  const token = localStorage.getItem('qp_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  response => response,
  error => {
    // An expired/revoked token should not leave the app stuck in an
    // authenticated state with every protected request failing.
    if (error.response?.status === 401) {
      localStorage.removeItem('qp_token')
      window.dispatchEvent(new Event('qp:unauthorized'))
    }
    return Promise.reject(error)
  }
)

export type Workspace = { id: number; name: string }
export type QueryRecord = { id: number; question: string; sql_query: string; explanation: string; status: string; created_at?: string }
