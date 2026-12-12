import { defineStore } from 'pinia'
import { extractApiError } from '~/composables/useApi'
import type { User } from '~/types/academate'

const TOKEN_KEY = 'academate_token'
const USER_KEY = 'academate_user'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: null as string | null,
    user: null as User | null,
    initialized: false,
    loading: false,
    googleClientId: null as string | null,
    googleConfigLoaded: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.token && state.user),
    isProfileCompleted: (state) => Boolean(state.user?.nim?.trim() && state.user?.study_program?.trim()),
    initials: (state) => {
      const name = state.user?.name?.trim() || 'AC'
      const parts = name.split(/\s+/).filter(Boolean)
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
      return `${parts[0][0]}${parts[1][0]}`.toUpperCase()
    },
    shortName: (state) => {
      const name = state.user?.name?.trim() || ''
      const parts = name.split(/\s+/).filter(Boolean)
      if (parts.length <= 1) return name
      return `${parts[0]} ${parts[1][0]}.`
    },
  },

  actions: {
    hydrateFromStorage() {
      if (!import.meta.client || this.initialized) return
      const storedToken = localStorage.getItem(TOKEN_KEY) || sessionStorage.getItem(TOKEN_KEY)
      const storedUser = localStorage.getItem(USER_KEY) || sessionStorage.getItem(USER_KEY)

      if (storedToken) {
        this.token = storedToken
      }
      if (storedUser) {
        try {
          this.user = JSON.parse(storedUser) as User
        } catch {
          this.user = null
        }
      }
      this.initialized = true
    },

    persistSession(token: string, user: User, remember = true) {
      this.token = token
      this.user = user
      this.initialized = true
      if (!import.meta.client) return

      const primary = remember ? localStorage : sessionStorage
      const secondary = remember ? sessionStorage : localStorage
      secondary.removeItem(TOKEN_KEY)
      secondary.removeItem(USER_KEY)

      primary.setItem(TOKEN_KEY, token)
      primary.setItem(USER_KEY, JSON.stringify(user))
    },

    updateStoredUser(user: User) {
      this.user = user
      if (!import.meta.client) return
      if (localStorage.getItem(TOKEN_KEY)) {
        localStorage.setItem(USER_KEY, JSON.stringify(user))
      } else if (sessionStorage.getItem(TOKEN_KEY)) {
        sessionStorage.setItem(USER_KEY, JSON.stringify(user))
      }
    },

    clearSession() {
      this.token = null
      this.user = null
      this.initialized = true
      if (!import.meta.client) return
      localStorage.removeItem(TOKEN_KEY)
      localStorage.removeItem(USER_KEY)
      sessionStorage.removeItem(TOKEN_KEY)
      sessionStorage.removeItem(USER_KEY)
    },

    async fetchMe() {
      this.hydrateFromStorage()
      if (!this.token) return null
      const { apiFetch } = useApi()
      try {
        const res = await apiFetch<{ data: User }>('/auth/me')
        this.updateStoredUser(res.data)
        return res.data
      } catch (err: unknown) {
        const parsed = extractApiError(err)
        if (parsed.status === 401 || parsed.status === 403 || !this.user) {
          this.clearSession()
          return null
        }
        return this.user
      }
    },

    async login(payload: { email: string; password: string; remember: boolean }) {
      const { apiFetch } = useApi()
      this.loading = true
      try {
        const res = await apiFetch<{ data: { user: User; token: string } }>('/auth/login', {
          method: 'POST',
          body: {
            ...payload,
            device_name: import.meta.client && window.innerWidth < 768 ? 'mobile-web' : 'desktop-web',
          },
          skipAuthRedirect: true,
        })
        this.persistSession(res.data.token, res.data.user, payload.remember)
        return res.data.user
      } finally {
        this.loading = false
      }
    },

    async register(payload: {
      name: string
      nim: string
      study_program: string
      timezone: string
      email: string
      password: string
      password_confirmation: string
    }) {
      const { apiFetch } = useApi()
      this.loading = true
      try {
        const res = await apiFetch<{ data: { user: User; token: string } }>('/auth/register', {
          method: 'POST',
          body: {
            ...payload,
            device_name: import.meta.client && window.innerWidth < 768 ? 'mobile-web' : 'desktop-web',
          },
          skipAuthRedirect: true,
        })
        this.persistSession(res.data.token, res.data.user, true)
        return res.data.user
      } finally {
        this.loading = false
      }
    },

    getGoogleRedirectUrl(source: 'login' | 'register' = 'login', remember = true): string {
      const config = useRuntimeConfig()
      const baseUrl = String(config.public.apiBaseUrl || '').replace(/\/+$/, '')
      const params = new URLSearchParams({
        source,
        remember: remember ? '1' : '0',
      })
      return `${baseUrl}/auth/google/redirect?${params.toString()}`
    },

    async fetchGoogleConfig(): Promise<string | null> {
      if (this.googleConfigLoaded) return this.googleClientId
      const { apiFetch } = useApi()
      try {
        const res = await apiFetch<{ data: { enabled: boolean; client_id: string | null } }>('/auth/google/config', {
          skipAuthRedirect: true,
        })
        this.googleClientId = res.data.enabled && res.data.client_id ? res.data.client_id : null
        this.googleConfigLoaded = true
        return this.googleClientId
      } catch {
        return null
      }
    },

    async loginWithGooglePopupCode(code: string, remember = true) {
      const { apiFetch } = useApi()
      this.loading = true
      try {
        const res = await apiFetch<{
          data: {
            user: User
            token: string
            remember?: boolean
            is_new_user?: boolean
          }
        }>('/auth/google/popup', {
          method: 'POST',
          body: {
            code,
            remember,
            device_name: import.meta.client && window.innerWidth < 768 ? 'mobile-web' : 'desktop-web',
          },
          skipAuthRedirect: true,
        })
        this.persistSession(res.data.token, res.data.user, res.data.remember ?? remember)
        return res.data
      } finally {
        this.loading = false
      }
    },

    async exchangeGoogleCode(code: string) {
      const { apiFetch } = useApi()
      this.loading = true
      try {
        const res = await apiFetch<{
          data: {
            user: User
            token: string
            remember?: boolean
            is_new_user?: boolean
          }
        }>('/auth/google/exchange', {
          method: 'POST',
          body: {
            code,
            device_name: import.meta.client && window.innerWidth < 768 ? 'mobile-web' : 'desktop-web',
          },
          skipAuthRedirect: true,
        })
        this.persistSession(res.data.token, res.data.user, res.data.remember ?? true)
        return res.data
      } finally {
        this.loading = false
      }
    },

    async completeProfile(payload: {
      name: string
      nim: string
      study_program: string
      timezone: string
    }) {
      const { apiFetch } = useApi()
      this.loading = true
      try {
        const res = await apiFetch<{ data: User }>('/auth/complete-profile', {
          method: 'POST',
          body: payload,
          skipAuthRedirect: true,
        })
        this.updateStoredUser(res.data)
        return res.data
      } finally {
        this.loading = false
      }
    },

    async logout() {
      const { apiFetch } = useApi()
      try {
        if (this.token) {
          await apiFetch('/auth/logout', { method: 'POST', skipAuthRedirect: true })
        }
      } catch {
        // Proceed with client cleanup even if token already invalidated
      } finally {
        this.clearSession()
      }
    },
  },
})
