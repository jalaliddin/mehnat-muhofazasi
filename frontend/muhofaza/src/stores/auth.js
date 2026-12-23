import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'
import { homeFor } from '../router/access'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'))
  const token = ref(localStorage.getItem('token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.role === 'admin')
  // Auditor faqat Monitoring bo'limini ko'radi.
  const isAuditor = computed(() => user.value?.role === 'auditor')
  const isRegistrar = computed(() => user.value?.role === 'registrar')
  const isOperator = computed(() => user.value?.role === 'operator')
  const homePath = computed(() => homeFor(user.value?.role))
  const organizationId = computed(() => user.value?.organization_id)

  async function login(username, password) {
    const response = await api.post('/auth/login', { username, password }, { silent: true })
    token.value = response.data.token
    user.value = response.data.user
    localStorage.setItem('token', token.value)
    localStorage.setItem('user', JSON.stringify(user.value))
    return response.data
  }

  async function logout() {
    try {
      await api.post('/auth/logout', null, { silent: true })
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('token')
      localStorage.removeItem('user')
    }
  }

  async function fetchMe() {
    const response = await api.get('/auth/me', { silent: true })
    user.value = response.data
    localStorage.setItem('user', JSON.stringify(user.value))
    return response.data
  }

  return { user, token, isAuthenticated, isAdmin, isAuditor, isRegistrar, isOperator, homePath, organizationId, login, logout, fetchMe }
})
