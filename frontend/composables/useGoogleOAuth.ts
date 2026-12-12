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
