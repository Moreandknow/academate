<template>
  <div class="w-full max-w-md">
    <!-- Mobile Auth Switcher (M1.1) -->
    <div class="lg:hidden mb-4 flex justify-center">
      <div class="dc-tab-track w-full grid grid-cols-2">
        <NuxtLink to="/login" class="dc-tab-item dc-tab-item-active text-center">Masuk</NuxtLink>
        <NuxtLink to="/register" class="dc-tab-item text-center">Daftar</NuxtLink>
      </div>
    </div>

    <div class="dc-glass rounded-2xl p-6 sm:p-8 space-y-5">
      <div class="hidden lg:inline-flex rounded-xl bg-white px-4 py-2 shadow-sm">
        <img src="/images/academate-logo-full.png" alt="Academate" class="h-8 w-auto object-contain" />
      </div>

      <div>
        <h2 class="text-xl font-bold text-white">Masuk ke Akun</h2>
        <p class="text-xs text-dc-fgMuted mt-1">Masukkan email dan kata sandi akun Academate Anda.</p>
      </div>

      <CommonErrorAlert :title="generalErrorTitle" :message="generalError" @dismiss="generalError = ''" />

      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body" for="login-email">Email *</label>
          <div class="relative">
            <Mail class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
            <input
              id="login-email"
              v-model.trim="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="nama@student.ac.id"
              :class="['dc-input pl-10', fieldErrors.email ? 'dc-input-error' : '']"
            />
          </div>
          <p v-if="fieldErrors.email" class="text-[11px] text-red-300">{{ fieldErrors.email }}</p>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body" for="login-password">Kata Sandi *</label>
          <div class="relative">
            <Lock class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
            <input
              id="login-password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              placeholder="••••••••"
              :class="['dc-input pl-10 pr-10', fieldErrors.password ? 'dc-input-error' : '']"
            />
            <button
              type="button"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-dc-fgMuted hover:text-white"
              @click="showPassword = !showPassword"
            >
              <EyeOff v-if="showPassword" class="h-4 w-4" />
              <Eye v-else class="h-4 w-4" />
            </button>
          </div>
          <p v-if="fieldErrors.password" class="text-[11px] text-red-300">{{ fieldErrors.password }}</p>
        </div>

        <div class="flex items-center justify-between text-xs">
          <label class="inline-flex items-center gap-2 cursor-pointer text-dc-body select-none">
            <input
              v-model="form.remember"
              type="checkbox"
              class="h-4 w-4 rounded accent-dc-mint bg-dc-canvas border-dc-border"
            />
            Ingat saya
          </label>
          <NuxtLink to="/forgot-password" class="font-semibold text-dc-cyan hover:underline">
            Lupa kata sandi?
          </NuxtLink>
        </div>

        <button type="submit" class="dc-btn-primary w-full py-3" :disabled="auth.loading">
          <Loader2 v-if="auth.loading" class="h-4 w-4 animate-spin" />
          <span>{{ auth.loading ? 'Memproses...' : 'Masuk' }}</span>
        </button>
      </form>

      <div class="relative flex items-center py-0.5">
        <div class="flex-grow border-t border-dc-border" />
        <span class="mx-3 shrink-0 text-[11px] font-medium text-dc-fgMuted">atau</span>
        <div class="flex-grow border-t border-dc-border" />
      </div>

      <AuthGoogleAuthButton source="login" :remember="form.remember" label="Masuk dengan Google" @error="onGoogleError" />

      <p class="text-center text-xs text-dc-fgMuted">
        Belum punya akun?
        <NuxtLink to="/register" class="font-semibold text-dc-cyan hover:underline">Daftar Sekarang</NuxtLink>
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Eye, EyeOff, Loader2, Lock, Mail } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import { useGoogleOAuthQueryError } from '~/composables/useGoogleOAuth'

definePageMeta({
  layout: 'auth',
  middleware: 'guest',
})

const auth = useAuthStore()
const toast = useToast()

const form = reactive({
  email: '',
  password: '',
  remember: true,
})

const showPassword = ref(false)
const generalError = ref('')
const generalErrorTitle = ref('Masuk Gagal')
const fieldErrors = ref<Record<string, string>>({})

useGoogleOAuthQueryError((message) => {
  generalErrorTitle.value = 'Masuk dengan Google Gagal'
  generalError.value = message
})

function onGoogleError(message: string) {
  if (!message) {
    generalError.value = ''
    return
  }
  generalErrorTitle.value = 'Masuk dengan Google Gagal'
  generalError.value = message
}

async function submit() {
  generalError.value = ''
  fieldErrors.value = {}
  try {
    await auth.login(form)
    toast.success('Berhasil masuk ke Academate.')
    await navigateTo('/dashboard')
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Email atau kata sandi tidak valid.')
    fieldErrors.value = parsed.fieldErrors
    generalErrorTitle.value = parsed.status === 422 ? 'Masuk Gagal' : parsed.title
    generalError.value = parsed.message
  }
}
</script>
