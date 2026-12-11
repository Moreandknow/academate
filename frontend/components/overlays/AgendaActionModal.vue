<template>
  <CommonBaseModal v-model="shell.agendaModalOpen" title="Tambah / Atur Agenda" size="lg">
    <div class="space-y-4">
      <!-- Primary Modal Tabs -->
      <div class="dc-tab-track w-full grid grid-cols-2">
        <button
          type="button"
          :class="['dc-tab-item text-center', shell.agendaModalTab === 'task' ? 'dc-tab-item-active' : '']"
          @click="shell.agendaModalTab = 'task'"
        >
          Tenggat Tugas
        </button>
        <button
          type="button"
          :class="['dc-tab-item text-center', shell.agendaModalTab === 'schedule' ? 'dc-tab-item-active' : '']"
          @click="shell.agendaModalTab = 'schedule'"
        >
          Jadwal Kuliah
        </button>
      </div>

      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <div v-if="classes.length === 0 && !loadingClasses" class="rounded-xl bg-dc-amber/15 border border-dc-amber/40 px-3.5 py-3 text-xs text-amber-200">
        Anda belum tergabung di ruang kelas mana pun. Gabung atau buat ruang kelas terlebih dahulu.
      </div>

      <!-- TAB 1: TENGGAT TUGAS -->
      <form v-if="shell.agendaModalTab === 'task'" class="space-y-3.5" @submit.prevent="submitTask">
        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Judul Tugas *</label>
            <input v-model.trim="taskForm.title" type="text" required placeholder="Laporan Akhir Analisis Kebutuhan" class="dc-input" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Ruang Kelas *</label>
            <CommonBaseSelect
              v-model="taskForm.class_id"
              :options="classSelectOptions"
              placeholder="Pilih ruang kelas..."
            />
          </div>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Tanggal Tenggat *</label>
            <CommonBaseDatePicker v-model="taskForm.date" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Jam Batas ({{ tzShortLabel }}) *</label>
            <CommonBaseTimePicker v-model="taskForm.time" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Deskripsi / Catatan Pengerjaan</label>
          <textarea v-model.trim="taskForm.description" rows="3" placeholder="Rincian instruksi pengumpulan tugas..." class="dc-input" />
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Lampiran Berkas (PPT/PDF maks. 25 MB)</label>
            <input type="file" accept=".ppt,.pptx,.pdf" class="dc-input text-xs py-2" @change="onTaskFileChange" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Tautan Pengumpulan (Opsional)</label>
            <input v-model.trim="taskForm.linkUrl" type="url" placeholder="https://drive.google.com/..." class="dc-input" />
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-dc-surface2 border border-dc-border px-3.5 py-2.5">
          <span class="text-xs font-semibold text-white">Pengingat Telegram</span>
          <div class="flex items-center gap-3 text-xs">
            <label class="inline-flex items-center gap-1.5 cursor-pointer text-dc-body">
              <input v-model="taskForm.remind_h24" type="checkbox" class="accent-dc-mint" />
              H-24j
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer text-dc-body">
              <input v-model="taskForm.remind_h3" type="checkbox" class="accent-dc-mint" />
              H-3j
            </label>
          </div>
        </div>

        <div class="flex justify-end gap-2.5 pt-1">
          <button type="button" class="dc-btn-secondary" @click="shell.agendaModalOpen = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="submitting || classes.length === 0">
            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
            <span>Simpan Tugas</span>
          </button>
        </div>
      </form>

      <!-- TAB 2: JADWAL KULIAH -->
      <div v-else class="space-y-4">
        <!-- Sub-switcher when user is owner of at least one class -->
        <div
          v-if="ownerClasses.length > 0"
          class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-dc-surface2/60 border border-dc-border p-2"
        >
          <div class="grid grid-cols-2 gap-1.5 w-full">
            <button
              type="button"
              :class="[
                'rounded-lg px-3 py-2 text-xs font-semibold transition-all text-center',
                scheduleAction === 'create'
                  ? 'bg-dc-primary text-white shadow-sm'
                  : 'text-dc-fgMuted hover:text-white hover:bg-white/5',
              ]"
              @click="scheduleAction = 'create'"
            >
              Jadwal Tambahan / Pengganti
            </button>
            <button
              type="button"
              :class="[
                'rounded-lg px-3 py-2 text-xs font-semibold transition-all text-center',
                scheduleAction === 'status'
                  ? 'bg-dc-primary text-white shadow-sm'
                  : 'text-dc-fgMuted hover:text-white hover:bg-white/5',
              ]"
              @click="scheduleAction = 'status'"
            >
              Ubah Status Mendatang
            </button>
          </div>
        </div>

        <!-- SUB-MODE A: TAMBAH JADWAL PENGGANTI / TAMBAHAN -->
        <form v-if="scheduleAction === 'create'" class="space-y-3.5" @submit.prevent="submitSchedule">
          <p class="text-[11px] text-dc-fgMuted">
            Untuk menambahkan kuliah pengganti atau sesi tambahan di luar jadwal tetap kelas.
          </p>

          <div class="grid gap-3.5 sm:grid-cols-2">
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Ruang Kelas *</label>
              <CommonBaseSelect
                v-model="schedForm.class_id"
                :options="classSelectOptions"
                placeholder="Pilih ruang kelas..."
              />
            </div>
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Kategori Sesi</label>
              <CommonBaseSelect v-model="schedForm.category" :options="SCHEDULE_CATEGORY_OPTIONS" />
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Status Pertemuan (Opsional)</label>
            <CommonDeliveryModePicker v-model="schedForm.delivery_mode" compact />
          </div>

          <div class="grid gap-3.5 sm:grid-cols-2">
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Tanggal *</label>
              <CommonBaseDatePicker v-model="schedForm.date" />
            </div>
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Topik Pertemuan (Opsional)</label>
              <input
                v-model.trim="schedForm.title"
                type="text"
                :placeholder="`Otomatis: ${getScheduleCategoryLabel(schedForm.category)}`"
                class="dc-input"
              />
            </div>
          </div>

          <CommonScheduleTimePicker
            v-model:start-time="schedForm.startTime"
            v-model:end-time="schedForm.endTime"
            v-model:time-slot-label="schedForm.time_slot_label"
            initial-mode="slot"
          />

          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <label class="block text-xs font-semibold text-dc-body">{{ locationFieldLabel }}</label>
              <button
                v-if="schedForm.delivery_mode === 'offline' && selectedSchedClassroom?.default_location"
                type="button"
                class="text-[11px] font-semibold text-dc-cyan hover:underline"
                @click="schedForm.location = selectedSchedClassroom.default_location || ''"
              >
                Gunakan {{ selectedSchedClassroom.default_location }}
              </button>
            </div>
            <input
              v-model.trim="schedForm.location"
              type="text"
              :placeholder="locationPlaceholder"
              class="dc-input"
            />
          </div>

          <div class="flex items-center justify-between gap-3 rounded-xl bg-dc-surface2 border border-dc-border px-3.5 py-2.5">
            <span class="text-xs font-semibold text-white">Pengingat Sebelum Kelas</span>
            <div class="!w-44 shrink-0">
              <CommonBaseSelect
                v-model="schedForm.remind_before_minutes"
                :options="REMINDER_OPTIONS"
                size="sm"
              />
            </div>
          </div>

          <div class="flex justify-end gap-2.5 pt-1">
            <button type="button" class="dc-btn-secondary" @click="shell.agendaModalOpen = false">Batal</button>
            <button type="submit" class="dc-btn-primary" :disabled="submitting || classes.length === 0">
              <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
              <span>Simpan Jadwal</span>
            </button>
          </div>
        </form>

        <!-- SUB-MODE B: UBAH STATUS JADWAL MENDATANG (KHUSUS KETUA KELAS) -->
        <form v-else class="space-y-3.5" @submit.prevent="submitStatusUpdate">
          <p class="text-[11px] text-dc-fgMuted">
            Tetapkan apakah pertemuan mendatang dilaksanakan secara Offline atau Online pada kelas yang Anda kelola.
          </p>

          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Ruang Kelas Dikelola *</label>
            <CommonBaseSelect
              v-model="statusForm.class_id"
              :options="ownerClassSelectOptions"
              placeholder="Pilih ruang kelas..."
            />
          </div>

          <div class="flex items-center justify-between gap-2">
            <label class="block text-xs font-semibold text-dc-body">Pilih Pertemuan Mendatang *</label>
            <label class="inline-flex items-center gap-1.5 text-[11px] text-dc-fgMuted cursor-pointer select-none">
              <input v-model="onlyTbdFilter" type="checkbox" class="accent-dc-amber" />
              Hanya yang belum ditentukan
            </label>
          </div>

          <div v-if="loadingUpcoming" class="dc-subcard rounded-xl p-4 flex items-center justify-center gap-2 text-xs text-dc-fgMuted">
            <Loader2 class="h-4 w-4 animate-spin text-dc-primary" />
            Memuat jadwal mendatang...
          </div>

          <div v-else-if="upcomingScheduleOptions.length === 0" class="dc-subcard rounded-xl p-4 text-center text-xs text-dc-fgMuted">
            {{ onlyTbdFilter ? 'Semua jadwal mendatang sudah memiliki status Offline / Online.' : 'Belum ada jadwal mendatang di kelas ini.' }}
          </div>

          <template v-else>
            <CommonBaseSelect
              v-model="statusForm.schedule_id"
              :options="upcomingScheduleOptions"
              placeholder="Pilih pertemuan..."
            />

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Status Pelaksanaan Baru</label>
              <CommonDeliveryModePicker v-model="statusForm.delivery_mode" />
            </div>

            <div class="space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-dc-body">
                  {{ statusForm.delivery_mode === 'online' ? 'Tautan Meeting / Platform' : 'Ruangan / Keterangan Lokasi' }}
                </label>
                <button
                  v-if="statusForm.delivery_mode === 'offline' && selectedStatusClassroom?.default_location"
                  type="button"
                  class="text-[11px] font-semibold text-dc-cyan hover:underline"
                  @click="statusForm.location = selectedStatusClassroom.default_location || ''"
                >
                  Isi {{ selectedStatusClassroom.default_location }}
                </button>
              </div>
              <input
                v-model.trim="statusForm.location"
                type="text"
                :placeholder="statusForm.delivery_mode === 'online' ? 'https://meet.google.com/... atau Zoom' : 'Ruang E422'"
                class="dc-input"
              />
            </div>
          </template>

          <div class="flex justify-end gap-2.5 pt-1">
            <button type="button" class="dc-btn-secondary" @click="shell.agendaModalOpen = false">Batal</button>
            <button
              type="submit"
              class="dc-btn-primary"
              :disabled="submitting || !statusForm.schedule_id"
            >
              <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
              <span>Simpan Status</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import {
  DELIVERY_MODE_META,
  REMINDER_OPTIONS,
  SCHEDULE_CATEGORY_OPTIONS,
  getScheduleCategoryLabel,
  isHttpUrl,
  normalizeDeliveryMode,
  slotToClockRange,
  useScheduleSlots,
} from '~/composables/useScheduleSlots'
import type { Classroom, Schedule, ScheduleCategory, ScheduleDeliveryMode } from '~/types/academate'

const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatShortDate, formatTimeRange, getTodayKey, combineDateAndTime, tzShortLabel } = useDateTime()
const { slotConfig } = useScheduleSlots()
const toast = useToast()

const classes = ref<Classroom[]>([])
const loadingClasses = ref(false)
const submitting = ref(false)
const errorMsg = ref('')

const scheduleAction = ref<'create' | 'status'>('create')
const loadingUpcoming = ref(false)
const upcomingSchedules = ref<Schedule[]>([])
const onlyTbdFilter = ref(false)

const taskForm = reactive({
  title: '',
  class_id: null as number | null,
  date: '',
  time: '23:59',
  description: '',
  remind_h24: true,
  remind_h3: true,
  file: null as File | null,
  linkUrl: '',
})

const defaultRange = slotToClockRange(1, 2, slotConfig.value)
const schedForm = reactive({
  title: '',
  class_id: null as number | null,
  date: '',
  startTime: defaultRange.startTime,
  endTime: defaultRange.endTime,
  time_slot_label: '1/2' as string | null,
  category: 'kuliah' as ScheduleCategory,
  delivery_mode: 'tbd' as ScheduleDeliveryMode,
  location: '',
  remind_before_minutes: 30,
})

const statusForm = reactive({
  class_id: null as number | null,
  schedule_id: null as number | null,
  delivery_mode: 'offline' as ScheduleDeliveryMode,
  location: '',
})

const ownerClasses = computed(() => classes.value.filter((c) => c.my_role === 'owner'))

const classSelectOptions = computed<BaseSelectOption[]>(() =>
  classes.value.map((c) => ({
    value: c.id,
    label: c.name,
    description: `${c.lecturer_name}${c.default_location ? ` · ${c.default_location}` : ''}`,
    badge: c.my_role === 'owner' ? 'Ketua' : undefined,
    badgeVariant: 'mint',
  }))
)

const ownerClassSelectOptions = computed<BaseSelectOption[]>(() =>
  ownerClasses.value.map((c) => ({
    value: c.id,
    label: c.name,
    description: `${c.lecturer_name}${c.default_location ? ` · ${c.default_location}` : ''}`,
  }))
)

const selectedSchedClassroom = computed(() =>
  classes.value.find((c) => c.id === schedForm.class_id) || null
)

const selectedStatusClassroom = computed(() =>
  ownerClasses.value.find((c) => c.id === statusForm.class_id) || null
)

const locationFieldLabel = computed(() => {
  if (schedForm.delivery_mode === 'online') return 'Tautan Meeting / Platform'
  if (schedForm.delivery_mode === 'offline') return 'Ruangan / Lokasi Tatap Muka'
  return 'Ruangan / Tautan (Opsional)'
})

const locationPlaceholder = computed(() => {
  if (schedForm.delivery_mode === 'online') return 'https://meet.google.com/... atau Zoom'
  if (schedForm.delivery_mode === 'offline') return selectedSchedClassroom.value?.default_location || 'Ruang E422 Gedung FTI'
  return 'Ruang E422 atau tautan meeting'
})

const upcomingScheduleOptions = computed<BaseSelectOption[]>(() => {
  const list = onlyTbdFilter.value
    ? upcomingSchedules.value.filter((s) => normalizeDeliveryMode(s.delivery_mode) === 'tbd')
    : upcomingSchedules.value

  return list.map((s) => {
    const mode = normalizeDeliveryMode(s.delivery_mode)
    const meta = DELIVERY_MODE_META[mode]
    const slotPrefix = s.time_slot_label ? `Sesi ${s.time_slot_label} · ` : ''
    return {
      value: s.id,
      label: s.title,
      description: `${formatShortDate(s.start_time)} · ${slotPrefix}${formatTimeRange(s.start_time, s.end_time)}`,
      badge: meta.shortLabel,
      badgeVariant: mode === 'offline' ? 'mint' : mode === 'online' ? 'cyan' : 'amber',
      dotClass: meta.dotClass,
    }
  })
})

async function loadClasses() {
  loadingClasses.value = true
  try {
    const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
    classes.value = res.data
    const defaultId = shell.agendaDefaultClassId || res.data[0]?.id || null
    if (!taskForm.class_id) taskForm.class_id = defaultId
    if (!schedForm.class_id) schedForm.class_id = defaultId

    const defaultOwnerId =
      res.data.find((c) => c.id === shell.agendaDefaultClassId && c.my_role === 'owner')?.id ||
      res.data.find((c) => c.my_role === 'owner')?.id ||
      null
    if (!statusForm.class_id) statusForm.class_id = defaultOwnerId
  } catch {
    classes.value = []
  } finally {
    loadingClasses.value = false
  }
}

async function loadUpcomingForStatus() {
  if (!statusForm.class_id) {
    upcomingSchedules.value = []
    statusForm.schedule_id = null
    return
  }
  loadingUpcoming.value = true
  try {
    const res = await apiFetch<{ data: Schedule[] }>(`/classrooms/${statusForm.class_id}/schedules`, {
      query: { scope: 'upcoming' },
    })
    upcomingSchedules.value = res.data
    const first =
      (onlyTbdFilter.value
        ? res.data.find((s) => normalizeDeliveryMode(s.delivery_mode) === 'tbd')
        : res.data[0]) || null
    statusForm.schedule_id = first?.id || null
  } catch {
    upcomingSchedules.value = []
    statusForm.schedule_id = null
  } finally {
    loadingUpcoming.value = false
  }
}

watch(
  () => schedForm.delivery_mode,
  (nextMode) => {
    const defaultLoc = selectedSchedClassroom.value?.default_location || ''
    if (nextMode === 'offline') {
      if (!schedForm.location || isHttpUrl(schedForm.location)) {
        schedForm.location = defaultLoc
      }
    } else if (nextMode === 'online' || nextMode === 'tbd') {
      if (defaultLoc && schedForm.location === defaultLoc) {
        schedForm.location = ''
      }
    }
  }
)

watch(
  () => schedForm.class_id,
  (classId) => {
    const cls = classes.value.find((c) => c.id === classId)
    if (!cls) return
    if ((cls.schedules_count || 0) > 0 || cls.schedule_day_of_week) {
      schedForm.category = 'pengganti'
    } else {
      schedForm.category = 'kuliah'
    }
    if (schedForm.delivery_mode === 'offline' && !schedForm.location && cls.default_location) {
      schedForm.location = cls.default_location
    }
  }
)

watch(
  () => [statusForm.class_id, scheduleAction.value, shell.agendaModalOpen] as const,
  ([classId, action, isOpen]) => {
    if (isOpen && shell.agendaModalTab === 'schedule' && action === 'status' && classId) {
      loadUpcomingForStatus()
    }
  }
)

watch(onlyTbdFilter, () => {
  const opts = upcomingScheduleOptions.value
  if (opts.length > 0 && !opts.some((o) => o.value === statusForm.schedule_id)) {
    statusForm.schedule_id = Number(opts[0].value)
  } else if (opts.length === 0) {
    statusForm.schedule_id = null
  }
})

watch(
  () => statusForm.schedule_id,
  (schedId) => {
    const found = upcomingSchedules.value.find((s) => s.id === schedId)
    if (!found) return
    const curMode = normalizeDeliveryMode(found.delivery_mode)
    statusForm.delivery_mode = curMode === 'tbd' ? 'offline' : curMode
    statusForm.location = found.location || (statusForm.delivery_mode === 'offline' ? selectedStatusClassroom.value?.default_location || '' : '')
  }
)

watch(
  () => statusForm.delivery_mode,
  (nextMode) => {
    const defaultLoc = selectedStatusClassroom.value?.default_location || ''
    if (nextMode === 'offline') {
      if (!statusForm.location || isHttpUrl(statusForm.location)) {
        statusForm.location = defaultLoc
      }
    } else if (defaultLoc && statusForm.location === defaultLoc) {
      statusForm.location = ''
    }
  }
)

watch(
  () => shell.agendaModalOpen,
  (open) => {
    if (open) {
      errorMsg.value = ''
      const dateStr = shell.agendaDefaultDate || getTodayKey()
      taskForm.date = dateStr
      schedForm.date = dateStr
      taskForm.class_id = shell.agendaDefaultClassId
      schedForm.class_id = shell.agendaDefaultClassId
      statusForm.class_id = shell.agendaDefaultClassId
      scheduleAction.value = shell.agendaScheduleAction || 'create'
      const range = slotToClockRange(1, 2, slotConfig.value)
      schedForm.startTime = range.startTime
      schedForm.endTime = range.endTime
      schedForm.time_slot_label = '1/2'
      loadClasses()
    } else {
      taskForm.title = ''
      taskForm.description = ''
      taskForm.file = null
      taskForm.linkUrl = ''
      schedForm.title = ''
      schedForm.location = ''
      schedForm.delivery_mode = 'tbd'
      onlyTbdFilter.value = false
    }
  }
)

function onTaskFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  taskForm.file = input.files?.[0] || null
}

async function submitTask() {
  if (!taskForm.class_id) return
  if (!taskForm.date || !taskForm.time) {
    errorMsg.value = 'Tanggal dan jam batas wajib diisi.'
    return
  }
  errorMsg.value = ''
  submitting.value = true
  try {
    const dueIso = combineDateAndTime(taskForm.date, taskForm.time)
    const fd = new FormData()
    fd.append('class_id', String(taskForm.class_id))
    fd.append('title', taskForm.title)
    if (taskForm.description) fd.append('description', taskForm.description)
    fd.append('due_date', dueIso)
    fd.append('remind_h24', taskForm.remind_h24 ? '1' : '0')
    fd.append('remind_h3', taskForm.remind_h3 ? '1' : '0')
    if (taskForm.file) {
      fd.append('files[0]', taskForm.file)
    }
    if (taskForm.linkUrl) {
      fd.append('links[0][title]', 'Tautan Pengumpulan')
      fd.append('links[0][external_url]', taskForm.linkUrl)
    }

    await apiFetch('/assignments', {
      method: 'POST',
      body: fd,
    })

    toast.success('Tugas kelas berhasil ditambahkan.')
    shell.agendaModalOpen = false
    shell.triggerRefresh()
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal menyimpan tugas kelas.').message
  } finally {
    submitting.value = false
  }
}

async function submitSchedule() {
  if (!schedForm.class_id) return
  if (!schedForm.date || !schedForm.startTime) {
    errorMsg.value = 'Tanggal dan jam mulai jadwal wajib diisi.'
    return
  }
  errorMsg.value = ''
  submitting.value = true
  try {
    const startIso = combineDateAndTime(schedForm.date, schedForm.startTime)
    const endIso = schedForm.endTime ? combineDateAndTime(schedForm.date, schedForm.endTime) : null

    await apiFetch('/schedules', {
      method: 'POST',
      body: {
        class_id: schedForm.class_id,
        title: schedForm.title.trim() || null,
        category: schedForm.category,
        delivery_mode: schedForm.delivery_mode,
        location: schedForm.location || null,
        start_time: startIso,
        end_time: endIso,
        time_slot_label: schedForm.time_slot_label || null,
        remind_before_minutes: schedForm.remind_before_minutes,
      },
    })

    toast.success('Jadwal kuliah berhasil ditambahkan.')
    shell.agendaModalOpen = false
    shell.triggerRefresh()
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal menyimpan jadwal.').message
  } finally {
    submitting.value = false
  }
}

async function submitStatusUpdate() {
  if (!statusForm.schedule_id) return
  errorMsg.value = ''
  submitting.value = true
  try {
    await apiFetch(`/schedules/${statusForm.schedule_id}/mode`, {
      method: 'PATCH',
      body: {
        delivery_mode: statusForm.delivery_mode,
        location: statusForm.location || null,
      },
    })
    toast.success('Status pertemuan berhasil diperbarui.')
    shell.agendaModalOpen = false
    shell.triggerRefresh()
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal memperbarui status pertemuan.').message
  } finally {
    submitting.value = false
  }
}
</script>
