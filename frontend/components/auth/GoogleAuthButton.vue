<template>
  <button
    type="button"
    class="dc-btn-secondary w-full py-2.5 text-xs sm:text-sm font-semibold border-dc-border hover:border-dc-primary/60"
    :disabled="disabled || busy"
    @click="handleClick"
  >
    <Loader2 v-if="busy" class="h-4 w-4 animate-spin" />
    <svg
      v-else
      class="h-4 w-4 shrink-0"
      viewBox="0 0 24 24"
      aria-hidden="true"
    >
      <path
        fill="#4285F4"
        d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"
      />
      <path
        fill="#34A853"
        d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"
      />
      <path
        fill="#FBBC05"
        d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"
      />
      <path
        fill="#EA4335"
        d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"
      />
    </svg>
    <span>{{ busy ? busyLabel : label }}</span>
  </button>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import { loadGoogleOAuth2Client, type GoogleCodeClient } from '~/composables/useGoogleOAuth'

const props = withDefaults(
  defineProps<{
    source: 'login' | 'register'
    remember?: boolean
    label?: string
    disabled?: boolean
  }>(),
  {
    remember: true,
    label: 'Lanjutkan dengan Google',
    disabled: false,
  }
)

const emit = defineEmits<{
  error: [message: string]
}>()

const auth = useAuthStore()
const toast = useToast()

const busy = ref(false)
const busyLabel = ref('Menghubungkan ke Google...')
let codeClient: GoogleCodeClient | null = null
let safetyTimer: ReturnType<typeof setTimeout> | null = null

function clearSafetyTimer() {
  if (safetyTimer) {
    clearTimeout(safetyTimer)
    safetyTimer = null
  }
}

function resetBusy() {
  clearSafetyTimer()
  busy.value = false
}

function fallbackRedirect() {
  clearSafetyTimer()
  busyLabel.value = 'Mengalihkan ke Google...'
  const url = auth.getGoogleRedirectUrl(props.source, props.remember)
  window.location.assign(url)
}

async function handlePopupCode(code: string) {
  clearSafetyTimer()
  busyLabel.value = 'Memverifikasi akun Google...'
  try {
    await auth.loginWithGooglePopupCode(code, props.remember)

    if (!auth.isProfileCompleted) {
      toast.info('Akun Google terhubung! Lengkapi NIM dan program studi Anda untuk melanjutkan.')
      await navigateTo('/complete-profile', { replace: true })
      return
    }

    toast.success('Berhasil masuk ke Academate.')
    await navigateTo('/dashboard', { replace: true })
  } catch (err: unknown) {
    emit('error', extractApiError(err, 'Gagal masuk dengan Google. Silakan coba beberapa saat lagi.').message)
    resetBusy()
  }
}

onMounted(async () => {
  const [clientId, oauth2] = await Promise.all([
    auth.fetchGoogleConfig(),
    loadGoogleOAuth2Client(),
  ])

  if (!clientId || !oauth2) return

  codeClient = oauth2.initCodeClient({
    client_id: clientId,
    scope: 'openid email profile',
    ux_mode: 'popup',
    select_account: true,
    callback: (response) => {
      if (response.error || !response.code) {
        if (response.error === 'access_denied') {
          emit('error', 'Proses otorisasi dengan Google dibatalkan.')
        } else {
          emit('error', 'Gagal memverifikasi akun dengan Google. Silakan coba lagi.')
        }
        resetBusy()
        return
      }

      void handlePopupCode(response.code)
    },
    error_callback: (err) => {
      if (err.type === 'popup_failed_to_open') {
        fallbackRedirect()
        return
      }
      if (err.type !== 'popup_closed') {
        emit('error', 'Gagal membuka jendela login Google. Silakan coba lagi.')
      }
      resetBusy()
    },
  })
})

onBeforeUnmount(() => {
  clearSafetyTimer()
  codeClient = null
})

function handleClick() {
  if (busy.value || props.disabled) return
  emit('error', '')
  busy.value = true

  if (codeClient) {
    busyLabel.value = 'Menunggu pilihan akun Google...'
    clearSafetyTimer()
    safetyTimer = setTimeout(() => {
      if (busy.value && busyLabel.value === 'Menunggu pilihan akun Google...') {
        resetBusy()
      }
    }, 45000)
    try {
      codeClient.requestCode()
    } catch {
      fallbackRedirect()
    }
    return
  }

  fallbackRedirect()
}
</script>
