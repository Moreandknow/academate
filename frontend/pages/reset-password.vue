<template>
  <div class="min-h-screen bg-dc-bg relative overflow-hidden flex items-center justify-center p-4">
    <div class="dc-orb w-80 h-80 -top-24 left-1/3 opacity-40" />
    <div class="dc-orb w-72 h-72 -bottom-24 -left-20 opacity-35" />

    <div class="relative z-10 w-full max-w-4xl grid gap-6 md:grid-cols-2 items-start">
      <!-- Left Card: Periksa Email Anda (1.4) -->
      <div class="dc-glass rounded-2xl p-6 sm:p-8 space-y-5">
        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-dc-primary/15 border border-dc-primary/40 text-dc-primary">
          <Send class="h-5 w-5" />
        </div>

        <div>
          <h2 class="text-xl font-bold text-white">Periksa Email Anda</h2>
          <p class="text-xs text-dc-fgMuted mt-1.5 leading-relaxed">
            Jika email terdaftar, kami telah mengirimkan tautan dan token pemulihan kata sandi ke
            <span class="font-semibold text-dc-body">{{ form.email || 'email Anda' }}</span>.
          </p>
        </div>

        <div class="flex items-center justify-between gap-2 rounded-xl bg-dc-surface2 border border-dc-border px-4 py-3 text-xs">
          <span class="text-dc-fgMuted">Belum menerima email?</span>
          <button
            type="button"
            class="rounded-lg bg-dc-canvas px-3 py-1.5 font-mono text-[11px] font-semibold border border-dc-border transition"
            :class="cooldown > 0 ? 'text-dc-fgMuted cursor-not-allowed' : 'text-dc-cyan hover:border-dc-cyan'"
            :disabled="cooldown > 0 || resending"
            @click="resend"
          >
            {{ cooldown > 0 ? `Kirim Ulang (${formattedCooldown})` : resending ? 'Mengirim...' : 'Kirim Ulang' }}
          </button>
        </div>

        <NuxtLink to="/login" class="dc-btn-secondary w-full py-2.5">
          Kembali ke Masuk
        </NuxtLink>
      </div>

      <!-- Right Card: Buat Kata Sandi Baru (1.4) -->
      <div class="dc-glass rounded-2xl p-6 sm:p-8 space-y-5">
        <div>
          <h1 class="text-xl font-bold text-white">Buat Kata Sandi Baru</h1>
          <p class="text-xs text-dc-fgMuted mt-1">Gunakan kombinasi huruf dan angka minimal 8 karakter.</p>
        </div>

        <CommonErrorAlert :title="errorTitle" :message="errorMsg" @dismiss="errorMsg = ''" />

        <form class="space-y-4" @submit.prevent="submit">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reset-email">Email *</label>
            <input
              id="reset-email"
              v-model.trim="form.email"
              type="email"
              required
              placeholder="nama@student.ac.id"
              class="dc-input"
            />
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reset-token">Token Pemulihan *</label>
            <input
              id="reset-token"
              v-model.trim="form.token"
              type="text"
              required
              placeholder="Tempel token pemulihan dari email"
              :class="['dc-input font-mono text-xs', fieldErrors.token ? 'dc-input-error' : '']"
            />
            <p v-if="fieldErrors.token" class="text-[11px] text-red-300">{{ fieldErrors.token }}</p>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reset-pass">Kata Sandi Baru *</label>
            <div class="relative">
              <Lock class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
              <input
                id="reset-pass"
                v-model="form.password"
                :type="showPass ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="Minimal 8 karakter"
                :class="['dc-input pl-10 pr-10', fieldErrors.password ? 'dc-input-error' : '']"
              />
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-dc-fgMuted hover:text-white"
                @click="showPass = !showPass"
              >
                <EyeOff v-if="showPass" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
              </button>
            </div>
            <div class="space-y-1 pt-0.5">
              <p class="text-[11px] text-dc-fgMuted">
                Kekuatan kata sandi: <span class="font-semibold text-white">{{ strength.label }}</span>
              </p>
              <div class="h-1.5 w-full rounded-full bg-dc-surface2 overflow-hidden">
                <div class="h-full rounded-full transition-all" :class="strength.barClass" :style="{ width: strength.width }" />
              </div>
            </div>
            <p v-if="fieldErrors.password" class="text-[11px] text-red-300">{{ fieldErrors.password }}</p>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reset-pass2">Konfirmasi Kata Sandi Baru *</label>
            <div class="relative">
              <Lock class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
              <input
                id="reset-pass2"
                v-model="form.password_confirmation"
                :type="showPass2 ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="Ulangi kata sandi baru"
                class="dc-input pl-10 pr-10"
              />
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-dc-fgMuted hover:text-white"
                @click="showPass2 = !showPass2"
              >
                <EyeOff v-if="showPass2" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
              </button>
            </div>
          </div>

          <button type="submit" class="dc-btn-primary w-full py-3" :disabled="loading">
            <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
            <span>{{ loading ? 'Menyimpan...' : 'Simpan Kata Sandi' }}</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Eye, EyeOff, Loader2, Lock, Send } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

definePageMeta({
  layout: 'public',
  middleware: 'guest',
})

const route = useRoute()
const { apiFetch } = useApi()
const toast = useToast()

const form = reactive({
  email: typeof route.query.email === 'string' ? route.query.email : '',
  token: typeof route.query.token === 'string' ? route.query.token : '',
  password: '',
  password_confirmation: '',
})

const showPass = ref(false)
const showPass2 = ref(false)
const loading = ref(false)
const resending = ref(false)
const cooldown = ref(48)
const errorMsg = ref('')
const errorTitle = ref('Reset Kata Sandi Gagal')
const fieldErrors = ref<Record<string, string>>({})

let timer: ReturnType<typeof setInterval> | null = null

onMounted(() => {
  timer = setInterval(() => {
    if (cooldown.value > 0) cooldown.value--
  }, 1000)
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})

const formattedCooldown = computed(() => `00:${String(cooldown.value).padStart(2, '0')}`)

const strength = computed(() => {
  const p = form.password
  if (!p) return { label: '—', width: '0%', barClass: 'bg-dc-muted' }
  let score = 0
  if (p.length >= 8) score++
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) score++
  if (/\d/.test(p)) score++
  if (/[^A-Za-z0-9]/.test(p)) score++
  if (score <= 1) return { label: 'Lemah', width: '30%', barClass: 'bg-dc-danger' }
  if (score === 2) return { label: 'Sedang', width: '60%', barClass: 'bg-dc-amber' }
  return { label: 'Kuat', width: '100%', barClass: 'bg-dc-mint' }
})

async function resend() {
  if (!form.email || cooldown.value > 0) return
  resending.value = true
  try {
    await apiFetch('/auth/forgot-password', {
      method: 'POST',
      body: { email: form.email },
      skipAuthRedirect: true,
    })
    cooldown.value = 60
    toast.success('Permintaan kirim ulang diproses.')
  } catch (err: unknown) {
    toast.error(extractApiError(err).message)
  } finally {
    resending.value = false
  }
}

async function submit() {
  errorMsg.value = ''
  fieldErrors.value = {}
  if (form.password !== form.password_confirmation) {
    fieldErrors.value.password = 'Konfirmasi kata sandi tidak cocok.'
    errorTitle.value = 'Periksa Kembali Isian'
    errorMsg.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }
  loading.value = true
  try {
    await apiFetch('/auth/reset-password', {
      method: 'POST',
      body: form,
      skipAuthRedirect: true,
    })
    toast.success('Kata sandi berhasil diperbarui. Silakan masuk kembali.')
    await navigateTo('/login')
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal mengatur ulang kata sandi.')
    fieldErrors.value = parsed.fieldErrors
    errorTitle.value = parsed.status === 422 ? 'Reset Kata Sandi Gagal' : parsed.title
    errorMsg.value = parsed.message
  } finally {
    loading.value = false
  }
}
</script>
