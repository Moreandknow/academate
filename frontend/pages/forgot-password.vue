<template>
  <div class="min-h-screen bg-dc-bg relative overflow-hidden flex items-center justify-center p-4">
    <div class="dc-orb w-80 h-80 -top-24 left-1/4 opacity-40" />
    <div class="dc-orb w-72 h-72 -bottom-24 -left-20 opacity-35" />

    <div class="relative z-10 w-full max-w-md dc-glass rounded-2xl p-6 sm:p-8 space-y-5">
      <div class="flex justify-center">
        <div class="rounded-xl bg-white px-4 py-2 shadow-sm">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-8 w-auto object-contain" />
        </div>
      </div>

      <div>
        <h1 class="text-xl font-bold text-white">Lupa Kata Sandi?</h1>
        <p class="text-xs text-dc-fgMuted mt-1 leading-relaxed">
          Masukkan email akun Anda dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
      </div>

      <CommonErrorAlert :title="errorTitle" :message="errorMsg" @dismiss="errorMsg = ''" />

      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body" for="forgot-email">Email Terdaftar *</label>
          <div class="relative">
            <Mail class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
            <input
              id="forgot-email"
              v-model.trim="email"
              type="email"
              required
              placeholder="nama@student.ac.id"
              class="dc-input pl-10"
            />
          </div>
        </div>

        <button type="submit" class="dc-btn-primary w-full py-3" :disabled="loading">
          <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
          <Send v-else class="h-4 w-4" />
          <span>{{ loading ? 'Mengirim...' : 'Kirim Tautan Pemulihan' }}</span>
        </button>

        <NuxtLink to="/login" class="dc-btn-secondary w-full py-2.5">
          <ChevronLeft class="h-4 w-4" />
          Kembali ke Masuk
        </NuxtLink>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ChevronLeft, Loader2, Mail, Send } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

definePageMeta({
  layout: 'public',
  middleware: 'guest',
})

const { apiFetch } = useApi()
const toast = useToast()

const email = ref('')
const loading = ref(false)
const errorMsg = ref('')
const errorTitle = ref('Permintaan Gagal')

async function submit() {
  errorMsg.value = ''
  loading.value = true
  try {
    await apiFetch('/auth/forgot-password', {
      method: 'POST',
      body: { email: email.value },
      skipAuthRedirect: true,
    })
    toast.success('Permintaan pemulihan kata sandi telah diproses.')
    await navigateTo({ path: '/reset-password', query: { email: email.value } })
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal memproses permintaan pemulihan.')
    errorTitle.value = parsed.title
    errorMsg.value = parsed.message
  } finally {
    loading.value = false
  }
}
</script>
