import { defineStore } from 'pinia'
import http, { getToken, setToken } from '../api/http'

const USER_KEY = 'viewapprove_user'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: getToken(),
    user: JSON.parse(localStorage.getItem(USER_KEY) || 'null'),
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    role: (state) => state.user?.role ?? null,
    userName: (state) => state.user?.name ?? '',
  },

  actions: {
    async login(credentials) {
      this.loading = true
      try {
        const { data } = await http.post('/login', credentials)
        this.setSession(data.token, data.user)
        return data.user
      } finally {
        this.loading = false
      }
    },

    async loadUser() {
      try {
        const { data } = await http.get('/me')
        this.user = data.user
        localStorage.setItem(USER_KEY, JSON.stringify(data.user))
      } catch {
        this.logout()
      }
    },

    setSession(token, user) {
      this.token = token
      this.user = user
      setToken(token)
      localStorage.setItem(USER_KEY, JSON.stringify(user))
    },

    setUser(user) {
      this.user = user
      localStorage.setItem(USER_KEY, JSON.stringify(user))
    },

    logout() {
      this.token = null
      this.user = null
      setToken(null)
      localStorage.removeItem(USER_KEY)
    },
  },
})

export function homeFor(role) {
  const map = {
    user: 'user.dashboard',
    atasan: 'atasan.queue',
    direktur: 'direktur.queue',
    admin: 'admin.dashboard',
  }
  return map[role] || 'login'
}