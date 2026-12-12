<template>
  <div class="w-full max-w-lg">
    <!-- Mobile Auth Switcher (M1.1B) -->
    <div class="lg:hidden mb-4 flex justify-center">
      <div class="dc-tab-track w-full grid grid-cols-2">
        <NuxtLink to="/login" class="dc-tab-item text-center">Masuk</NuxtLink>
        <NuxtLink to="/register" class="dc-tab-item dc-tab-item-active text-center">Daftar</NuxtLink>
      </div>
    </div>

    <div class="dc-glass rounded-2xl p-6 sm:p-8 space-y-5">
      <div>
        <h2 class="text-xl font-bold text-white">Buat Akun Baru</h2>
        <p class="text-xs text-dc-fgMuted mt-1">Lengkapi data singkat berikut untuk mulai menggunakan Academate.</p>
      </div>

      <CommonErrorAlert :title="generalErrorTitle" :message="generalError" @dismiss="generalError = ''" />

      <div class="space-y-3">
        <AuthGoogleAuthButton source="register" label="Daftar dengan Google" @error="onGoogleError" />
        <p class="text-center text-[11px] text-dc-fgMuted">
          Cukup 1 klik untuk membuat akun, lalu lengkapi NIM &amp; program studi Anda.
        </p>
      </div>

      <div class="relative flex items-center">
        <div class="flex-grow border-t border-dc-border" />
        <span class="mx-3 shrink-0 text-[11px] font-medium text-dc-fgMuted">atau daftar dengan email</span>
        <div class="flex-grow border-t border-dc-border" />
      </div>

      <form class="space-y-4" @submit.prevent="submit">
        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reg-name">Nama Lengkap *</label>
            <input
              id="reg-name"
              v-model.trim="form.name"
              type="text"
              required
              placeholder="Jennifer Laurent"
              :class="['dc-input', fieldErrors.name ? 'dc-input-error' : '']"
            />
            <p v-if="fieldErrors.name" class="text-[11px] text-red-300">{{ fieldErrors.name }}</p>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reg-nim">NIM / NPM *</label>
            <input
              id="reg-nim"
              v-model.trim="form.nim"
              type="text"
              required
              placeholder="50423612"
              :class="['dc-input font-mono', fieldErrors.nim ? 'dc-input-error' : '']"
            />
            <p v-if="fieldErrors.nim" class="text-[11px] text-red-300">{{ fieldErrors.nim }}</p>
          </div>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reg-prodi">Program Studi *</label>
            <input
              id="reg-prodi"
              v-model.trim="form.study_program"
              type="text"
              required
              placeholder="Sistem Informasi"
              :class="['dc-input', fieldErrors.study_program ? 'dc-input-error' : '']"
            />
            <p v-if="fieldErrors.study_program" class="text-[11px] text-red-300">{{ fieldErrors.study_program }}</p>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reg-tz">Zona Waktu *</label>
            <CommonBaseSelect id="reg-tz" v-model="form.timezone" :options="timezoneOptions" />
            <p v-if="fieldErrors.timezone" class="text-[11px] text-red-300">{{ fieldErrors.timezone }}</p>
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body" for="reg-email">Email *</label>
          <input
            id="reg-email"
            v-model.trim="form.email"
            type="email"
            required
            placeholder="nama@student.ac.id"
            :class="['dc-input', fieldErrors.email ? 'dc-input-error' : '']"
          />
          <p v-if="fieldErrors.email" class="text-[11px] text-red-300">{{ fieldErrors.email }}</p>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reg-pass">Kata Sandi *</label>
            <div class="relative">
              <input
                id="reg-pass"
                v-model="form.password"
                :type="showPass ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="Min. 8 karakter"
                :class="['dc-input pr-9', fieldErrors.password ? 'dc-input-error' : '']"
              />
              <button
                type="button"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-dc-fgMuted hover:text-white"
                @click="showPass = !showPass"
              >
                <EyeOff v-if="showPass" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
              </button>
            </div>
            <p v-if="fieldErrors.password" class="text-[11px] text-red-300">{{ fieldErrors.password }}</p>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="reg-pass2">Konfirmasi Kata Sandi *</label>
            <div class="relative">
              <input
                id="reg-pass2"
                v-model="form.password_confirmation"
                :type="showPass2 ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="Ulangi kata sandi"
                class="dc-input pr-9"
              />
              <button
                type="button"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-dc-fgMuted hover:text-white"
                @click="showPass2 = !showPass2"
              >
                <EyeOff v-if="showPass2" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>

        <label class="inline-flex items-start gap-2.5 text-xs text-dc-body cursor-pointer select-none">
          <input v-model="agreed" type="checkbox" required class="mt-0.5 h-4 w-4 rounded accent-dc-mint" />
          <span>
            Saya menyetujui
            <NuxtLink to="/terms" target="_blank" class="font-semibold text-dc-cyan hover:underline" @click.stop>
              Ketentuan Layanan
            </NuxtLink>
            &amp;
            <NuxtLink to="/privacy" target="_blank" class="font-semibold text-dc-cyan hover:underline" @click.stop>
              Kebijakan Privasi
            </NuxtLink>
            Academate.
          </span>
        </label>

        <button type="submit" class="dc-btn-primary w-full py-3" :disabled="auth.loading || !agreed">
          <Loader2 v-if="auth.loading" class="h-4 w-4 animate-spin" />
          <span>{{ auth.loading ? 'Mendaftarkan Akun...' : 'Daftar Akun' }}</span>
        </button>
      </form>

      <p class="text-center text-xs text-dc-fgMuted">
        Sudah punya akun?
        <NuxtLink to="/login" class="font-semibold text-dc-cyan hover:underline">Masuk</NuxtLink>
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Eye, EyeOff, Loader2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import { useGoogleOAuthQueryError } from '~/composables/useGoogleOAuth'

definePageMeta({
  layout: 'auth',
  middleware: 'guest',
})

const auth = useAuthStore()
const toast = useToast()

const form = reactive({
  name: '',
  nim: '',
  study_program: '',
  timezone: 'Asia/Jakarta',
  email: '',
  password: '',
  password_confirmation: '',
})

const agreed = ref(true)
const timezoneOptions = [
  { value: 'Asia/Jakarta', label: 'WIB (UTC+7)', description: 'Waktu Indonesia Barat' },
  { value: 'Asia/Makassar', label: 'WITA (UTC+8)', description: 'Waktu Indonesia Tengah' },
  { value: 'Asia/Jayapura', label: 'WIT (UTC+9)', description: 'Waktu Indonesia Timur' },
]
const showPass = ref(false)
const showPass2 = ref(false)
const generalError = ref('')
const generalErrorTitle = ref('Registrasi Gagal')
const fieldErrors = ref<Record<string, string>>({})

useGoogleOAuthQueryError((message) => {
  generalErrorTitle.value = 'Daftar dengan Google Gagal'
  generalError.value = message
})

function onGoogleError(message: string) {
  if (!message) {
    generalError.value = ''
    return
  }
  generalErrorTitle.value = 'Daftar dengan Google Gagal'
  generalError.value = message
}

async function submit() {
  generalError.value = ''
  fieldErrors.value = {}
  if (form.password !== form.password_confirmation) {
    fieldErrors.value.password = 'Konfirmasi kata sandi tidak cocok.'
    generalErrorTitle.value = 'Periksa Kembali Isian'
    generalError.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }
  try {
    await auth.register(form)
    toast.success('Akun berhasil dibuat. Selamat datang di Academate!')
    await navigateTo('/dashboard')
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Registrasi gagal. Periksa kembali data Anda.')
    fieldErrors.value = parsed.fieldErrors
    generalErrorTitle.value = parsed.status === 422 ? 'Registrasi Gagal' : parsed.title
    generalError.value = parsed.message
  }
}
</script>
