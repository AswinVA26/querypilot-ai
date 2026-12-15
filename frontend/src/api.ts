import axios from 'axios'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: { Accept: 'application/json', 'Content-Type': 'application/json' }
})

api.interceptors.request.use(config => {
  const token = localStorage.getItem('qp_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

export type Workspace = { id: number; name: string }
export type QueryRecord = { id: number; question: string; sql_query: string; explanation: string; status: string; created_at?: string }
