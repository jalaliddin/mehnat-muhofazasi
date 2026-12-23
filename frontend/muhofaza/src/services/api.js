import axios from 'axios'
import { notify } from './notify'
import { errorMessage, shouldNotify } from '../utils/errorMessage'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  }
})

api.interceptors.request.use(config => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  response => response,
  error => {
    // 401 — sessiya tugagan: login sahifasiga qaytariladi. Login so'rovining o'zi 401 bersa (noto'g'ri parol),
    // sahifa qayta yuklanmaydi — aks holda "Login yoki parol noto'g'ri" xabari ko'rinmay qoladi.
    const isLoginRequest = error.config?.url?.endsWith('/auth/login')
    if (error.response?.status === 401 && !isLoginRequest) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      window.location.href = '/login'
    }
    // Xato foydalanuvchiga ko'rinsin. Xatoni o'zi ko'rsatadigan chaqiriqlar `silent: true` beradi.
    if (shouldNotify(error)) notify(errorMessage(error), 'error')
    return Promise.reject(error)
  }
)

export default api
