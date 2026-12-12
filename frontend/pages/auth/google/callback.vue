<template>
  <div class="min-h-screen bg-dc-bg relative overflow-hidden flex items-center justify-center p-4">
    <div class="dc-orb w-80 h-80 -top-24 left-1/4 opacity-40" />
    <div class="dc-orb w-72 h-72 -bottom-24 -left-20 opacity-35" />

    <div class="relative z-10 w-full max-w-md dc-glass rounded-2xl p-6 sm:p-8 space-y-5 text-center">
      <div class="flex justify-center">
        <div class="rounded-xl bg-white px-4 py-2 shadow-sm">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-8 w-auto object-contain" />
        </div>
      </div>

      <template v-if="errorMessage">
        <div class="space-y-4 text-left">
          <CommonErrorAlert title="Masuk dengan Google Gagal" :message="errorMessage" :dismissible="false" />
          <NuxtLink to="/login" class="dc-btn-primary w-full py-2.5 text-xs sm:text-sm">
            Kembali ke Halaman Masuk
          </NuxtLink>
        </div>
      </template>

      <template v-else>
        <div class="py-4 space-y-3">
          <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-dc-primary/15 border border-dc-primary/40 text-dc-primary">
            <Loader2 class="h-6 w-6 animate-spin" />
          </div>
          <div class="space-y-1">
            <h1 class="text-lg font-bold text-white">Menghubungkan Akun Google...</h1>
            <p class="text-xs text-dc-fgMuted leading-relaxed">
              Mohon tunggu sebentar, kami sedang memverifikasi sesi Academate Anda.
            </p>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import { resolveGoogleOAuthError } from '~/composables/useGoogleOAuth'

definePageMeta({
  layout: 'public',
})

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()

const errorMessage = ref('')

onMounted(async () => {
  const googleError = Array.isArray(route.query.google_error)
    ? route.query.google_error[0]
    : route.query.google_error

  if (googleError) {
    errorMessage.value = resolveGoogleOAuthError(googleError)
    return
  }

  const rawCode = Array.isArray(route.query.code) ? route.query.code[0] : route.query.code
  const code = typeof rawCode === 'string' ? rawCode.trim() : ''

  if (!code) {
    errorMessage.value = 'Kode otorisasi Google tidak ditemukan. Silakan coba masuk kembali.'
    return
  }

  try {
    await auth.exchangeGoogleCode(code)

    if (!auth.isProfileCompleted) {
      toast.info('Akun Google terhubung! Lengkapi NIM dan program studi Anda untuk melanjutkan.')
      await navigateTo('/complete-profile', { replace: true })
      return
    }

    toast.success('Berhasil masuk ke Academate.')
    await navigateTo('/dashboard', { replace: true })
  } catch (err: unknown) {
    errorMessage.value = extractApiError(err, 'Gagal menyelesaikan login dengan Google. Silakan coba lagi.').message
  }
})
</script>
