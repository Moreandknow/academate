export interface GoogleCodeResponse {
  code?: string
  scope?: string
  state?: string
  error?: string
  error_description?: string
  error_uri?: string
}

export interface GooglePopupError {
  type: 'popup_failed_to_open' | 'popup_closed' | 'unknown' | string
}

export interface GoogleCodeClient {
  requestCode: () => void
}

interface GoogleAccountsOAuth2 {
  initCodeClient: (config: {
    client_id: string
    scope: string
    ux_mode: 'popup' | 'redirect'
    select_account?: boolean
    callback: (response: GoogleCodeResponse) => void
    error_callback?: (error: GooglePopupError) => void
  }) => GoogleCodeClient
}

declare global {
  interface Window {
    google?: {
      accounts?: {
        oauth2?: GoogleAccountsOAuth2
      }
    }
  }
}

const GOOGLE_ERROR_MESSAGES: Record<string, string> = {
  cancelled: 'Proses otorisasi dengan Google dibatalkan.',
  invalid_state: 'Sesi otorisasi Google tidak valid atau telah kedaluwarsa. Silakan coba lagi.',
  email_unverified: 'Email pada akun Google Anda belum terverifikasi. Gunakan akun Google lain yang terverifikasi.',
  not_configured: 'Login dengan Google belum dikonfigurasi pada server.',
  oauth_failed: 'Gagal memverifikasi akun dengan Google. Silakan coba beberapa saat lagi.',
}

export function resolveGoogleOAuthError(code: unknown): string {
  if (typeof code !== 'string' || !code.trim()) return ''
  return GOOGLE_ERROR_MESSAGES[code.trim()] || 'Terjadi kendala saat masuk dengan Google. Silakan coba lagi.'
}

export function useGoogleOAuthQueryError(onError: (message: string) => void) {
  const route = useRoute()
  const router = useRouter()

  onMounted(async () => {
    const raw = route.query.google_error
    const code = Array.isArray(raw) ? raw[0] : raw
    const message = resolveGoogleOAuthError(code)
    if (!message) return

    onError(message)

    const cleanedQuery = { ...route.query }
    delete cleanedQuery.google_error
    await router.replace({ query: cleanedQuery })
  })
}

let gsiScriptPromise: Promise<GoogleAccountsOAuth2 | null> | null = null

export function loadGoogleOAuth2Client(): Promise<GoogleAccountsOAuth2 | null> {
  if (!import.meta.client) return Promise.resolve(null)

  const existing = window.google?.accounts?.oauth2
  if (existing) {
    return Promise.resolve(existing)
  }

  if (gsiScriptPromise) {
    return gsiScriptPromise
  }

  gsiScriptPromise = new Promise((resolve) => {
    const existingScript = document.querySelector<HTMLScriptElement>('script[src="https://accounts.google.com/gsi/client"]')

    const finish = () => {
      resolve(window.google?.accounts?.oauth2 ?? null)
    }

    if (existingScript) {
      if (window.google?.accounts?.oauth2) {
        finish()
        return
      }
      existingScript.addEventListener('load', finish, { once: true })
      existingScript.addEventListener('error', () => resolve(null), { once: true })
      setTimeout(finish, 8000)
      return
    }

    const script = document.createElement('script')
    script.src = 'https://accounts.google.com/gsi/client'
    script.async = true
    script.defer = true
    script.onload = finish
    script.onerror = () => resolve(null)
    document.head.appendChild(script)
  })

  return gsiScriptPromise
}
