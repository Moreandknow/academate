<template>
  <div class="space-y-6">
    <!-- Header (6.3 / M2.2) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-white">Pengaturan</h1>
        <p class="text-xs text-dc-fgMuted mt-1">Kelola profil mahasiswa, zona waktu, keamanan, dan integrasi Telegram</p>
      </div>
      <button type="button" class="dc-btn-primary text-xs self-start sm:self-auto" :disabled="savingProfile" @click="saveProfile">
        <Loader2 v-if="savingProfile" class="h-4 w-4 animate-spin" />
        <Check v-else class="h-4 w-4" />
        <span>Simpan Perubahan</span>
      </button>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 items-start">
      <!-- Left 7 cols: Profil + Zona Waktu & Keamanan -->
      <div class="min-w-0 lg:col-span-7 space-y-6">
        <section class="dc-card rounded-2xl p-5 sm:p-6 space-y-4">
          <h2 class="text-base font-bold text-white">Profil Saya</h2>

          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body" for="set-name">Nama Lengkap *</label>
              <input id="set-name" v-model.trim="profile.name" type="text" required class="dc-input" />
              <p v-if="fieldErrors.name" class="text-[11px] text-red-300">{{ fieldErrors.name }}</p>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body" for="set-nim">NIM / NPM *</label>
              <input id="set-nim" v-model.trim="profile.nim" type="text" required class="dc-input font-mono" />
              <p v-if="fieldErrors.nim" class="text-[11px] text-red-300">{{ fieldErrors.nim }}</p>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body" for="set-email">Email *</label>
              <input id="set-email" v-model.trim="profile.email" type="email" required class="dc-input" />
              <p v-if="fieldErrors.email" class="text-[11px] text-red-300">{{ fieldErrors.email }}</p>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body" for="set-prodi">Program Studi *</label>
              <input id="set-prodi" v-model.trim="profile.study_program" type="text" required class="dc-input" />
              <p v-if="fieldErrors.study_program" class="text-[11px] text-red-300">{{ fieldErrors.study_program }}</p>
            </div>
          </div>
        </section>

        <section class="dc-card rounded-2xl p-5 sm:p-6 space-y-4">
          <div>
            <h2 class="text-base font-bold text-white">Zona Waktu &amp; Keamanan</h2>
            <p class="text-xs text-dc-fgMuted mt-1">
              Pilih zona waktu acuan untuk jadwal perkuliahan dan pengiriman pengingat.
            </p>
          </div>

          <div class="dc-tab-track w-full grid grid-cols-3">
            <button
              v-for="tz in timezones"
              :key="tz.value"
              type="button"
              :class="['dc-tab-item text-center font-mono', profile.timezone === tz.value ? 'dc-tab-item-active' : '']"
              @click="profile.timezone = tz.value"
            >
              {{ tz.label }}
            </button>
          </div>

          <div class="dc-subcard rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
              <div class="text-xs font-bold text-white">Koneksi Akun Google</div>
              <div class="text-[11px] text-dc-fgMuted mt-0.5 truncate">
                {{
                  auth.user?.has_google
                    ? `Terhubung dengan Google (${auth.user?.email})`
                    : 'Akun ini saat ini menggunakan login email dan kata sandi'
                }}
              </div>
            </div>
            <CommonStatusBadge :variant="auth.user?.has_google ? 'mint' : 'neutral'" class="self-start sm:self-auto shrink-0">
              {{ auth.user?.has_google ? 'Terhubung' : 'Belum Terhubung' }}
            </CommonStatusBadge>
          </div>

          <div class="dc-subcard rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="text-xs font-bold text-white">Kata Sandi Akun</div>
              <div class="text-[11px] text-dc-fgMuted mt-0.5">
                {{
                  hasPassword
                    ? `Terakhir diperbarui ${formatRelativeTime(auth.user?.password_changed_at)}`
                    : 'Belum diatur (saat ini login melalui Google)'
                }}
              </div>
            </div>
            <button type="button" class="dc-btn-secondary py-2 px-3.5 text-xs shrink-0" @click="passwordModalOpen = true">
              {{ hasPassword ? 'Ubah Kata Sandi' : 'Buat Kata Sandi' }}
            </button>
          </div>
        </section>
      </div>

      <!-- Right 5 cols: Pengingat Telegram -->
      <section id="telegram" class="min-w-0 lg:col-span-5 dc-card rounded-2xl p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <h2 class="text-base font-bold text-white">Pengingat Telegram</h2>
          <CommonStatusBadge :variant="telegram.is_connected ? 'cyan' : 'neutral'">
            <Send class="h-3 w-3" />
            {{ telegram.is_connected ? 'Terhubung' : 'Belum Terhubung' }}
          </CommonStatusBadge>
        </div>

        <div v-if="loadingTelegram" class="py-8 flex items-center justify-center gap-2 text-xs text-dc-fgMuted">
          <Loader2 class="h-4 w-4 animate-spin text-dc-cyan" />
          Memuat status Telegram...
        </div>

        <template v-else-if="telegram.is_connected && telegram.connection">
          <!-- Connected Header Box -->
          <div class="rounded-2xl bg-dc-cyan/10 border border-dc-cyan/40 p-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <div class="font-mono text-sm font-bold text-dc-cyan truncate">
                {{ telegram.connection.telegram_username || 'Akun Telegram Terhubung' }}
              </div>
              <div class="text-[11px] text-dc-fgMuted mt-0.5">
                Menerima notifikasi jadwal dan tenggat otomatis
              </div>
            </div>
            <button
              type="button"
              class="dc-btn-secondary py-2 px-3 text-xs shrink-0"
              :disabled="testingTelegram"
              @click="sendTest"
            >
              <Loader2 v-if="testingTelegram" class="h-3.5 w-3.5 animate-spin" />
              <span>Uji Notifikasi</span>
            </button>
          </div>

          <!-- Re-link / Command Box -->
          <div class="dc-subcard rounded-xl p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <div class="text-xs font-bold text-white">Hubungkan Ulang atau Ganti Akun</div>
              <button
                type="button"
                class="text-[11px] font-semibold text-dc-cyan hover:underline"
                :disabled="creatingToken"
                @click="createLinkToken"
              >
                {{ creatingToken ? 'Membuat...' : 'Buat Kode Baru' }}
              </button>
            </div>
            <p class="text-[11px] text-dc-fgMuted">
              Kirim perintah berikut ke <span class="font-mono text-white">@{{ telegram.bot_username }}</span> di Telegram:
            </p>
            <div v-if="telegram.pending_token" class="flex items-center justify-between gap-2 rounded-xl bg-dc-canvas border border-dc-cyan/35 px-3 py-2">
              <code class="font-mono text-xs text-dc-cyan">{{ telegram.pending_token.command }}</code>
              <button
                type="button"
                class="dc-btn-secondary py-1 px-2.5 text-[11px]"
                @click="copyCommand(telegram.pending_token.command)"
              >
                <Copy class="h-3 w-3" />
                Salin
              </button>
            </div>
            <div v-else class="text-[11px] text-dc-fgLight">
              Klik "Buat Kode Baru" jika Anda ingin menautkan akun Telegram lain.
            </div>
          </div>

          <!-- Telegram Notification Preferences -->
          <div class="space-y-2.5 pt-1">
            <div class="flex items-center justify-between">
              <div class="text-xs font-bold text-white">Preferensi Pengingat</div>
              <span v-if="savingTelegramPrefs" class="text-[11px] text-dc-cyan">Menyimpan...</span>
            </div>

            <div class="dc-subcard rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
              <span class="text-dc-body">Pengingat Tugas H-24 jam</span>
              <input
                type="checkbox"
                :checked="telegram.connection.remind_task_h24"
                :disabled="savingTelegramPrefs"
                class="h-4 w-4 accent-dc-mint cursor-pointer"
                @change="updateTelegramPref({ remind_task_h24: ($event.target as HTMLInputElement).checked })"
              />
            </div>

            <div class="dc-subcard rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
              <span class="text-dc-body">Pengingat Tugas H-3 jam</span>
              <input
                type="checkbox"
                :checked="telegram.connection.remind_task_h3"
                :disabled="savingTelegramPrefs"
                class="h-4 w-4 accent-dc-mint cursor-pointer"
                @change="updateTelegramPref({ remind_task_h3: ($event.target as HTMLInputElement).checked })"
              />
            </div>

            <div class="dc-subcard rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
              <span class="text-dc-body">Hentikan Saat Tugas Selesai</span>
              <input
                type="checkbox"
                :checked="telegram.connection.stop_on_task_done"
                :disabled="savingTelegramPrefs"
                class="h-4 w-4 accent-dc-mint cursor-pointer"
                @change="updateTelegramPref({ stop_on_task_done: ($event.target as HTMLInputElement).checked })"
              />
            </div>

            <div class="dc-subcard rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
              <div>
                <div class="text-dc-body">Pengingat Jadwal Kuliah</div>
                <div class="text-[10px] text-dc-fgMuted mt-0.5">
                  {{ telegram.connection.remind_schedule_mins === 0 ? 'Notifikasi jadwal dimatikan' : 'Mengikuti waktu pengingat per jadwal' }}
                </div>
              </div>
              <input
                type="checkbox"
                :checked="telegram.connection.remind_schedule_mins > 0"
                :disabled="savingTelegramPrefs"
                class="h-4 w-4 accent-dc-mint cursor-pointer"
                @change="updateTelegramPref({ remind_schedule_mins: ($event.target as HTMLInputElement).checked ? 60 : 0 })"
              />
            </div>
          </div>

          <div class="pt-2 border-t border-dc-border">
            <button
              type="button"
              class="dc-btn-danger w-full py-2 text-xs"
              :disabled="disconnecting"
              @click="disconnectTelegram"
            >
              Putuskan Koneksi Telegram
            </button>
          </div>
        </template>

        <!-- Disconnected State -->
        <template v-else>
          <div class="dc-subcard rounded-xl p-4 space-y-2.5 text-xs text-dc-body leading-relaxed">
            <div class="font-bold text-white">Cara Menghubungkan Telegram</div>
            <ol class="list-decimal list-inside space-y-1 text-dc-fgMuted">
              <li>Klik tombol <span class="text-white font-semibold">Buat Kode Pairing</span> di bawah.</li>
              <li>Buka bot <span class="font-mono text-dc-cyan">@{{ telegram.bot_username }}</span> di Telegram.</li>
              <li>Kirim perintah <code class="font-mono text-white">/link ACA-XXXXXX</code> lalu cek status koneksi.</li>
            </ol>
          </div>

          <div v-if="telegram.pending_token" class="rounded-xl bg-dc-canvas border border-dc-cyan/40 p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <code class="font-mono text-sm font-bold text-dc-cyan">{{ telegram.pending_token.command }}</code>
              <button
                type="button"
                class="dc-btn-secondary py-1 px-2.5 text-[11px]"
                @click="copyCommand(telegram.pending_token.command)"
              >
                <Copy class="h-3 w-3" />
                Salin
              </button>
            </div>
            <div class="text-[11px] text-dc-fgMuted">
              Berlaku hingga {{ formatDueReadable(telegram.pending_token.expires_at) }}
            </div>
          </div>

          <div class="flex flex-wrap gap-2.5">
            <button
              type="button"
              class="dc-btn-primary flex-1 py-2.5 text-xs"
              :disabled="creatingToken"
              @click="createLinkToken"
            >
              <Loader2 v-if="creatingToken" class="h-3.5 w-3.5 animate-spin" />
              <span>{{ telegram.pending_token ? 'Buat Kode Baru' : 'Buat Kode Pairing' }}</span>
            </button>
            <button
              type="button"
              class="dc-btn-secondary py-2.5 px-3.5 text-xs"
              @click="fetchTelegramStatus"
            >
              Periksa Status Koneksi
            </button>
          </div>
        </template>
      </section>
    </div>

    <!-- Modal Ubah / Buat Kata Sandi -->
    <CommonBaseModal v-model="passwordModalOpen" :title="hasPassword ? 'Ubah Kata Sandi' : 'Buat Kata Sandi'" size="sm">
      <form class="space-y-4" @submit.prevent="submitPassword">
        <CommonErrorAlert :title="passErrorTitle" :message="passError" @dismiss="passError = ''" />

        <div v-if="hasPassword" class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Kata Sandi Saat Ini *</label>
          <input v-model="passForm.current_password" type="password" required :class="['dc-input', passFieldErrors.current_password ? 'dc-input-error' : '']" />
          <p v-if="passFieldErrors.current_password" class="text-[11px] text-red-300">
            {{ passFieldErrors.current_password }}
          </p>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Kata Sandi Baru *</label>
          <input v-model="passForm.password" type="password" required minlength="8" :class="['dc-input', passFieldErrors.password ? 'dc-input-error' : '']" />
          <p v-if="passFieldErrors.password" class="text-[11px] text-red-300">{{ passFieldErrors.password }}</p>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Konfirmasi Kata Sandi Baru *</label>
          <input v-model="passForm.password_confirmation" type="password" required minlength="8" class="dc-input" />
        </div>

        <div class="flex justify-end gap-2 pt-1">
          <button type="button" class="dc-btn-secondary" @click="passwordModalOpen = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="savingPass">
            <Loader2 v-if="savingPass" class="h-4 w-4 animate-spin" />
            <span>{{ hasPassword ? 'Perbarui Kata Sandi' : 'Simpan Kata Sandi' }}</span>
          </button>
        </div>
      </form>
    </CommonBaseModal>
  </div>
</template>

<script setup lang="ts">
import { Check, Copy, Loader2, Send } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type { TelegramConnection, User } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

interface TelegramStatusPayload {
  is_connected: boolean
  connection: TelegramConnection | null
  bot_username: string
  pending_token: {
    token: string
    command: string
    expires_at: string
  } | null
}

const auth = useAuthStore()
const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatRelativeTime, formatDueReadable } = useDateTime()
const confirm = useConfirm()
const toast = useToast()

const timezones = [
  { value: 'Asia/Jakarta', label: 'WIB (UTC+7)' },
  { value: 'Asia/Makassar', label: 'WITA (UTC+8)' },
  { value: 'Asia/Jayapura', label: 'WIT (UTC+9)' },
]

const profile = reactive({
  name: auth.user?.name || '',
  nim: auth.user?.nim || '',
  email: auth.user?.email || '',
  study_program: auth.user?.study_program || '',
  timezone: auth.user?.timezone || 'Asia/Jakarta',
})

const savingProfile = ref(false)
const fieldErrors = ref<Record<string, string>>({})
const hasPassword = computed(() => auth.user?.has_password !== false)

const passwordModalOpen = ref(false)
const savingPass = ref(false)
const passError = ref('')
const passErrorTitle = ref('Gagal Mengubah Kata Sandi')
const passFieldErrors = ref<Record<string, string>>({})
const passForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const loadingTelegram = ref(false)
const creatingToken = ref(false)
const testingTelegram = ref(false)
const disconnecting = ref(false)
const savingTelegramPrefs = ref(false)
const telegram = ref<TelegramStatusPayload>({
  is_connected: false,
  connection: null,
  bot_username: 'AcademateBot',
  pending_token: null,
})

async function fetchProfile() {
  try {
    const res = await apiFetch<{ data: User }>('/user/profile')
    auth.updateStoredUser(res.data)
    profile.name = res.data.name
    profile.nim = res.data.nim || ''
    profile.email = res.data.email
    profile.study_program = res.data.study_program || ''
    profile.timezone = res.data.timezone || 'Asia/Jakarta'
  } catch {
    // fallback to cached user
  }
}

async function saveProfile() {
  savingProfile.value = true
  fieldErrors.value = {}
  try {
    const res = await apiFetch<{ data: User }>('/user/profile', {
      method: 'PUT',
      body: profile,
    })
    auth.updateStoredUser(res.data)
    toast.success('Profil & preferensi zona waktu berhasil diperbarui.')
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal menyimpan profil.')
    fieldErrors.value = parsed.fieldErrors
    toast.error(parsed.message)
  } finally {
    savingProfile.value = false
  }
}

async function submitPassword() {
  passError.value = ''
  passFieldErrors.value = {}
  if (passForm.password !== passForm.password_confirmation) {
    passFieldErrors.value.password = 'Konfirmasi kata sandi tidak cocok.'
    passErrorTitle.value = 'Periksa Kembali Isian'
    passError.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }
  savingPass.value = true
  try {
    const body = hasPassword.value
      ? passForm
      : {
          password: passForm.password,
          password_confirmation: passForm.password_confirmation,
        }
    const res = await apiFetch<{ message?: string; data: { password_changed_at: string; has_password?: boolean } }>('/user/password', {
      method: 'PUT',
      body,
    })
    if (auth.user) {
      auth.updateStoredUser({
        ...auth.user,
        has_password: res.data.has_password ?? true,
        password_changed_at: res.data.password_changed_at,
      })
    }
    toast.success(res.message || 'Kata sandi berhasil diperbarui.')
    passwordModalOpen.value = false
    passForm.current_password = ''
    passForm.password = ''
    passForm.password_confirmation = ''
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal memperbarui kata sandi.')
    passFieldErrors.value = parsed.fieldErrors
    passErrorTitle.value = parsed.title
    passError.value = parsed.message
  } finally {
    savingPass.value = false
  }
}

async function fetchTelegramStatus() {
  loadingTelegram.value = true
  try {
    const res = await apiFetch<{ data: TelegramStatusPayload }>('/telegram/status')
    telegram.value = res.data
    shell.telegramStatus = {
      is_connected: res.data.is_connected,
      is_active: Boolean(res.data.connection?.is_active),
      telegram_username: res.data.connection?.telegram_username || null,
    }
  } catch {
    // ignore
  } finally {
    loadingTelegram.value = false
  }
}

async function createLinkToken() {
  creatingToken.value = true
  try {
    const res = await apiFetch<{ data: { token: string; command: string; bot_username: string; expires_at: string } }>(
      '/telegram/link-token',
      { method: 'POST' }
    )
    telegram.value.pending_token = {
      token: res.data.token,
      command: res.data.command,
      expires_at: res.data.expires_at,
    }
    toast.success('Kode tautan Telegram berhasil dibuat.')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal membuat kode tautan Telegram.').message)
  } finally {
    creatingToken.value = false
  }
}

async function copyCommand(cmd: string) {
  try {
    await navigator.clipboard.writeText(cmd)
    toast.success(`Perintah "${cmd}" disalin.`)
  } catch {
    toast.info(cmd)
  }
}

async function updateTelegramPref(partial: Partial<Pick<TelegramConnection, 'remind_task_h24' | 'remind_task_h3' | 'stop_on_task_done' | 'remind_schedule_mins'>>) {
  if (!telegram.value.connection) return
  savingTelegramPrefs.value = true
  try {
    const res = await apiFetch<{ data: TelegramConnection }>('/telegram/preferences', {
      method: 'PUT',
      body: partial,
    })
    telegram.value.connection = res.data
    toast.success('Preferensi pengingat Telegram disimpan.')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menyimpan preferensi Telegram.').message)
    await fetchTelegramStatus()
  } finally {
    savingTelegramPrefs.value = false
  }
}

async function sendTest() {
  testingTelegram.value = true
  try {
    const res = await apiFetch<{ message: string; data: { sent: boolean } }>('/telegram/test', {
      method: 'POST',
    })
    if (res.data.sent) toast.success(res.message)
    else toast.info(res.message)
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengirim uji notifikasi.').message)
  } finally {
    testingTelegram.value = false
  }
}

async function disconnectTelegram() {
  const ok = await confirm.ask({
    title: 'Putuskan Koneksi Telegram?',
    message: 'Pengingat otomatis jadwal dan tenggat tidak akan dikirim ke Telegram sampai Anda menautkannya kembali.',
    confirmText: 'Putuskan Koneksi',
    danger: true,
  })
  if (!ok) return
  disconnecting.value = true
  try {
    await apiFetch('/telegram/disconnect', { method: 'DELETE' })
    toast.success('Koneksi Telegram diputuskan.')
    await fetchTelegramStatus()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memutuskan koneksi Telegram.').message)
  } finally {
    disconnecting.value = false
  }
}

onMounted(async () => {
  await Promise.all([fetchProfile(), fetchTelegramStatus()])
})
</script>
