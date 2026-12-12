<template>
  <div class="min-h-screen bg-dc-bg relative overflow-hidden flex items-center justify-center p-4">
    <div class="dc-orb w-80 h-80 -top-24 left-1/4 opacity-40" />
    <div class="dc-orb w-72 h-72 -bottom-24 -left-20 opacity-35" />

    <div class="relative z-10 w-full max-w-lg dc-glass rounded-2xl p-6 sm:p-8 space-y-5">
      <div class="flex items-center justify-between gap-3">
        <div class="rounded-xl bg-white px-3.5 py-1.5 shadow-sm">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-7 w-auto object-contain" />
        </div>
        <CommonStatusBadge variant="cyan">Langkah Terakhir</CommonStatusBadge>
      </div>

      <div>
        <h1 class="text-xl font-bold text-white">Lengkapi Profil Mahasiswa</h1>
        <p class="text-xs text-dc-fgMuted mt-1 leading-relaxed">
          Akun Google Anda sudah terhubung. Lengkapi NIM dan program studi sebelum masuk ke ruang kerja Academate.
        </p>
      </div>

      <div class="dc-subcard rounded-xl p-3.5 flex items-center gap-3">
        <img
          v-if="auth.user?.avatar_url && !avatarLoadError"
          :src="auth.user.avatar_url"
          :alt="auth.user?.name || 'Avatar Google'"
          referrerpolicy="no-referrer"
          class="h-10 w-10 rounded-full object-cover border border-dc-border shrink-0"
          @error="avatarLoadError = true"
        />
        <span
          v-else
          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-dc-primary text-xs font-bold text-white"
        >
          {{ auth.initials }}
        </span>
        <div class="min-w-0 flex-1">
          <div class="text-xs font-bold text-white truncate">{{ auth.user?.name }}</div>
          <div class="text-[11px] text-dc-fgMuted truncate">{{ auth.user?.email }}</div>
        </div>
        <CommonStatusBadge variant="mint">Google</CommonStatusBadge>
      </div>

      <CommonErrorAlert :title="generalErrorTitle" :message="generalError" @dismiss="generalError = ''" />

      <form class="space-y-4" @submit.prevent="submit">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body" for="cp-name">Nama Lengkap *</label>
          <input
            id="cp-name"
            v-model.trim="form.name"
            type="text"
            required
            placeholder="Jennifer Laurent"
            :class="['dc-input', fieldErrors.name ? 'dc-input-error' : '']"
          />
          <p v-if="fieldErrors.name" class="text-[11px] text-red-300">{{ fieldErrors.name }}</p>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="cp-nim">NIM / NPM *</label>
            <input
              id="cp-nim"
              v-model.trim="form.nim"
              type="text"
              required
              placeholder="50423612"
              :class="['dc-input font-mono', fieldErrors.nim ? 'dc-input-error' : '']"
            />
            <p v-if="fieldErrors.nim" class="text-[11px] text-red-300">{{ fieldErrors.nim }}</p>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body" for="cp-prodi">Program Studi *</label>
            <input
              id="cp-prodi"
              v-model.trim="form.study_program"
              type="text"
              required
              placeholder="Sistem Informasi"
              :class="['dc-input', fieldErrors.study_program ? 'dc-input-error' : '']"
            />
            <p v-if="fieldErrors.study_program" class="text-[11px] text-red-300">{{ fieldErrors.study_program }}</p>
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body" for="cp-tz">Zona Waktu *</label>
          <CommonBaseSelect id="cp-tz" v-model="form.timezone" :options="timezoneOptions" />
          <p v-if="fieldErrors.timezone" class="text-[11px] text-red-300">{{ fieldErrors.timezone }}</p>
        </div>

        <button type="submit" class="dc-btn-aurora w-full py-3" :disabled="auth.loading || loggingOut">
          <Loader2 v-if="auth.loading" class="h-4 w-4 animate-spin" />
          <ArrowRight v-else class="h-4 w-4" />
          <span>{{ auth.loading ? 'Menyimpan Profil...' : 'Simpan & Masuk ke Dashboard' }}</span>
        </button>
      </form>

      <div class="pt-1 border-t border-dc-border flex items-center justify-between gap-2 text-xs text-dc-fgMuted">
        <span>Ingin ganti akun Google?</span>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 font-semibold text-red-300 hover:text-white transition"
          :disabled="loggingOut"
          @click="switchAccount"
        >
          <LogOut class="h-3.5 w-3.5" />
          <span>{{ loggingOut ? 'Keluar...' : 'Keluar & Ganti Akun' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ArrowRight, Loader2, LogOut } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

definePageMeta({
  layout: 'public',
  middleware: 'complete-profile',
})

const auth = useAuthStore()
const toast = useToast()

const timezoneOptions = [
  { value: 'Asia/Jakarta', label: 'WIB (UTC+7)', description: 'Waktu Indonesia Barat' },
  { value: 'Asia/Makassar', label: 'WITA (UTC+8)', description: 'Waktu Indonesia Tengah' },
  { value: 'Asia/Jayapura', label: 'WIT (UTC+9)', description: 'Waktu Indonesia Timur' },
]

const form = reactive({
  name: auth.user?.name || '',
  nim: auth.user?.nim || '',
  study_program: auth.user?.study_program || '',
  timezone: auth.user?.timezone || 'Asia/Jakarta',
})

const avatarLoadError = ref(false)
const loggingOut = ref(false)
const generalError = ref('')
const generalErrorTitle = ref('Gagal Menyimpan Profil')
const fieldErrors = ref<Record<string, string>>({})

watch(
  () => auth.user,
  (user) => {
    if (!user) return
    if (!form.name && user.name) form.name = user.name
    if (!form.nim && user.nim) form.nim = user.nim
    if (!form.study_program && user.study_program) form.study_program = user.study_program
    if (user.timezone) form.timezone = user.timezone
  },
  { immediate: true }
)

async function submit() {
  generalError.value = ''
  fieldErrors.value = {}
  try {
    await auth.completeProfile(form)
    toast.success('Profil lengkap! Selamat datang di Academate.')
    await navigateTo('/dashboard', { replace: true })
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal melengkapi profil. Periksa kembali isian Anda.')
    fieldErrors.value = parsed.fieldErrors
    generalErrorTitle.value = parsed.status === 422 ? 'Periksa Kembali Isian' : parsed.title
    generalError.value = parsed.message
  }
}

async function switchAccount() {
  loggingOut.value = true
  try {
    await auth.logout()
    await navigateTo('/login', { replace: true })
  } finally {
    loggingOut.value = false
  }
}
</script>
