import axios from 'axios'
import { getDeviceId } from '../utils/deviceId'

export const publicBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

// Public (no login) API. Deliberately has no global error interceptor.
const publicApi = axios.create({
  baseURL: publicBaseUrl,
  headers: { Accept: 'application/json' },
})

publicApi.interceptors.request.use(config => {
  config.headers['X-Device-Id'] = getDeviceId()
  return config
})

export default publicApi
