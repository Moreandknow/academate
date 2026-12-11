<template>
  <CommonBaseModal
    v-model="open"
    :title="editing ? 'Edit Jadwal' : (schedule?.title || 'Detail Jadwal')"
    :subtitle="schedule?.classroom?.name || ''"
    size="lg"
  >
    <div v-if="loading" class="py-10 flex items-center justify-center gap-2 text-xs text-dc-fgMuted">
      <Loader2 class="h-4 w-4 animate-spin text-dc-primary" />
      Memuat detail jadwal...
    </div>

    <!-- VIEW MODE -->
    <div v-else-if="schedule && !editing" class="space-y-4">
      <div class="flex flex-wrap items-center gap-2">
        <CommonDeliveryModeBadge :mode="schedule.delivery_mode" />
        <CommonStatusBadge :variant="categoryVariant(schedule.category)">
          {{ getScheduleCategoryLabel(schedule.category) }}
        </CommonStatusBadge>
        <CommonStatusBadge v-if="schedule.time_slot_label" variant="primary">
          Sesi {{ schedule.time_slot_label }}
        </CommonStatusBadge>
        <CommonStatusBadge variant="neutral">
          {{ schedule.remind_before_minutes > 0 ? `Pengingat ${formatReminderLabel(schedule.remind_before_minutes)}` : 'Pengingat Nonaktif' }}
        </CommonStatusBadge>
      </div>

      <div class="grid gap-3 sm:grid-cols-2 text-xs">
        <div class="dc-subcard rounded-xl p-3 space-y-1">
          <div class="text-dc-fgMuted">Waktu Pelaksanaan</div>
          <div class="font-bold text-white">{{ formatShortDate(schedule.start_time) }}</div>
          <div class="font-mono text-dc-cyan">
            {{ formatTimeRange(schedule.start_time, schedule.end_time) }}
            <span v-if="schedule.time_slot_label" class="text-dc-fgMuted ml-1">(Sesi {{ schedule.time_slot_label }})</span>
          </div>
        </div>

        <div class="dc-subcard rounded-xl p-3 space-y-1">
          <div class="text-dc-fgMuted">
            {{ schedule.delivery_mode === 'online' ? 'Tautan / Platform' : 'Lokasi & Pembuat' }}
          </div>
          <div v-if="schedule.delivery_mode === 'online' && isHttpUrl(schedule.location)" class="flex items-center gap-2">
            <a
              :href="schedule.location || '#'"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 font-bold text-dc-cyan hover:underline truncate"
            >
              <ExternalLink class="h-3.5 w-3.5 shrink-0" />
              Buka Tautan Meeting
            </a>
          </div>
          <div v-else class="font-bold text-white truncate">
            {{ schedule.location || 'Belum ditentukan' }}
          </div>
          <div class="text-dc-fgMuted">Dibuat oleh {{ schedule.creator?.name || 'Anggota Kelas' }}</div>
        </div>
      </div>

      <!-- Quick Status Control (Owner for recurring, or Creator/Owner for extra) -->
      <div v-if="canEdit" class="rounded-xl border border-dc-border bg-dc-surface2/55 p-3.5 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-bold text-white">Status Pelaksanaan Pertemuan</span>
          <span v-if="schedule.is_recurring" class="text-[11px] text-dc-fgMuted">Jadwal Tetap Kelas</span>
        </div>

        <CommonDeliveryModePicker v-model="quickMode.delivery_mode" compact />

        <div class="flex flex-col sm:flex-row gap-2">
          <input
            v-model.trim="quickMode.location"
            type="text"
            :placeholder="quickMode.delivery_mode === 'online' ? 'https://meet.google.com/... atau Zoom' : 'Ruangan / lokasi kuliah'"
            class="dc-input text-xs py-2 flex-1"
          />
          <button
            v-if="quickMode.delivery_mode === 'offline' && schedule.classroom?.default_location && quickMode.location !== schedule.classroom.default_location"
            type="button"
            class="dc-btn-secondary py-2 px-3 text-xs shrink-0"
            @click="quickMode.location = schedule.classroom?.default_location || ''"
          >
            Default Kelas
          </button>
          <button
            v-else-if="quickMode.delivery_mode === 'online' && schedule.classroom?.virtual_class_url && quickMode.location !== schedule.classroom.virtual_class_url"
            type="button"
            class="dc-btn-secondary py-2 px-3 text-xs shrink-0"
            @click="quickMode.location = schedule.classroom?.virtual_class_url || ''"
          >
            Virtual Class
          </button>
          <button
            type="button"
            class="dc-btn-primary py-2 px-3.5 text-xs shrink-0"
            :disabled="savingMode || !quickModeDirty"
            @click="saveQuickMode"
          >
            <Loader2 v-if="savingMode" class="h-3.5 w-3.5 animate-spin" />
            <span>Simpan Status</span>
          </button>
        </div>
      </div>
      <div
        v-else-if="schedule.is_recurring"
        class="rounded-xl bg-dc-surface2/45 border border-dc-border px-3.5 py-2.5 text-[11px] text-dc-fgMuted"
      >
        Status pelaksanaan jadwal rutin diatur oleh Ketua Kelas.
      </div>

      <div v-if="schedule.description" class="dc-subcard rounded-xl p-3.5 text-xs text-dc-body leading-relaxed whitespace-pre-line">
        {{ schedule.description }}
      </div>

      <div class="space-y-2">
        <div class="text-xs font-bold text-white">Lampiran Materi</div>
        <CommonAttachmentManager
          attachable-type="Schedule"
          :attachable-id="schedule.id"
          :attachments="schedule.attachments || []"
          :can-manage="canEdit"
          @added="onAttachmentAdded"
          @removed="onAttachmentRemoved"
        />
      </div>

      <div v-if="canEdit" class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-dc-border">
        <button type="button" class="dc-btn-danger text-xs" :disabled="deleting" @click="deleteSchedule">
          <Loader2 v-if="deleting" class="h-3.5 w-3.5 animate-spin" />
          <Trash2 v-else class="h-3.5 w-3.5" />
          Hapus Jadwal
        </button>
        <div class="flex gap-2">
          <button type="button" class="dc-btn-secondary text-xs" @click="open = false">Tutup</button>
          <button type="button" class="dc-btn-primary text-xs" @click="startEdit">
            <Pencil class="h-3.5 w-3.5" />
            Edit Jadwal
          </button>
        </div>
      </div>
      <div v-else class="flex justify-end pt-2 border-t border-dc-border">
        <button type="button" class="dc-btn-secondary text-xs" @click="open = false">Tutup</button>
      </div>
    </div>

    <!-- INLINE EDIT FORM -->
    <form v-else-if="schedule && editing" class="space-y-3.5" @submit.prevent="saveEdit">
      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Kategori Sesi</label>
          <CommonBaseSelect v-model="form.category" :options="SCHEDULE_CATEGORY_OPTIONS" />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Topik Pertemuan (Opsional)</label>
          <input
            v-model.trim="form.title"
            type="text"
            :placeholder="schedule.is_recurring && schedule.meeting_number ? `Otomatis: Pertemuan ${schedule.meeting_number}` : `Otomatis: ${getScheduleCategoryLabel(form.category)}`"
            class="dc-input"
          />
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Status Pertemuan</label>
        <CommonDeliveryModePicker v-model="form.delivery_mode" compact />
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Tanggal *</label>
        <CommonBaseDatePicker v-model="form.date" />
      </div>

      <CommonScheduleTimePicker
        v-model:start-time="form.startTime"
        v-model:end-time="form.endTime"
        v-model:time-slot-label="form.time_slot_label"
        :initial-mode="form.time_slot_label ? 'slot' : 'manual'"
      />

      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">
            {{ form.delivery_mode === 'online' ? 'Tautan Meeting / Platform' : 'Lokasi / Ruangan' }}
          </label>
          <input v-model.trim="form.location" type="text" class="dc-input" />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Pengingat Sebelum Kelas</label>
          <CommonBaseSelect v-model="form.remind_before_minutes" :options="REMINDER_OPTIONS" />
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Deskripsi</label>
        <textarea v-model.trim="form.description" rows="2" class="dc-input" />
      </div>

      <div class="flex justify-end gap-2.5 pt-2">
        <button type="button" class="dc-btn-secondary" @click="editing = false">Batal</button>
        <button type="submit" class="dc-btn-primary" :disabled="saving">
          <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
          <span>Simpan Perubahan</span>
        </button>
      </div>
    </form>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { ExternalLink, Loader2, Pencil, Trash2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import {
  REMINDER_OPTIONS,
  SCHEDULE_CATEGORY_OPTIONS,
  formatReminderLabel,
  getScheduleCategoryLabel,
  isHttpUrl,
  normalizeDeliveryMode,
} from '~/composables/useScheduleSlots'
import type { Attachment, Schedule, ScheduleCategory, ScheduleDeliveryMode } from '~/types/academate'

const props = defineProps<{
  modelValue: boolean
  scheduleId: number | null
  ownerClassIds: number[]
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  changed: []
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const auth = useAuthStore()
const { apiFetch } = useApi()
const { formatShortDate, formatTimeRange, getLocalParts, combineDateAndTime } = useDateTime()
const confirm = useConfirm()
const toast = useToast()

const schedule = ref<Schedule | null>(null)
const loading = ref(false)
const editing = ref(false)
const saving = ref(false)
const savingMode = ref(false)
const deleting = ref(false)
const errorMsg = ref('')

const quickMode = reactive({
  delivery_mode: 'tbd' as ScheduleDeliveryMode,
  location: '',
})

const form = reactive({
  title: '',
  category: 'kuliah' as ScheduleCategory,
  delivery_mode: 'tbd' as ScheduleDeliveryMode,
  location: '',
  description: '',
  date: '',
  startTime: '',
  endTime: '',
  time_slot_label: null as string | null,
  remind_before_minutes: 30,
})

const canEdit = computed(() => {
  if (!schedule.value || !auth.user) return false
  if (typeof schedule.value.can_edit === 'boolean') return schedule.value.can_edit
  const isOwner =
    props.ownerClassIds.includes(schedule.value.class_id) ||
    schedule.value.classroom?.owner_id === auth.user.id
  if (schedule.value.is_recurring) return isOwner
  return schedule.value.created_by === auth.user.id || isOwner
})

const quickModeDirty = computed(() => {
  if (!schedule.value) return false
  const origMode = normalizeDeliveryMode(schedule.value.delivery_mode)
  const origLoc = schedule.value.location || ''
  return quickMode.delivery_mode !== origMode || quickMode.location !== origLoc
})

function syncQuickModeFromSchedule(s: Schedule) {
  quickMode.delivery_mode = normalizeDeliveryMode(s.delivery_mode)
  quickMode.location = s.location || ''
}

watch(
  () => quickMode.delivery_mode,
  (nextMode) => {
    const defaultLoc = schedule.value?.classroom?.default_location || ''
    const virtualUrl = schedule.value?.classroom?.virtual_class_url || ''
    if (nextMode === 'offline') {
      if (!quickMode.location || isHttpUrl(quickMode.location)) {
        quickMode.location = defaultLoc
      }
    } else if (nextMode === 'online') {
      if (!quickMode.location || (defaultLoc && quickMode.location === defaultLoc)) {
        quickMode.location = virtualUrl
      }
    } else if ((defaultLoc && quickMode.location === defaultLoc) || (virtualUrl && quickMode.location === virtualUrl)) {
      quickMode.location = ''
    }
  }
)

function categoryVariant(cat: ScheduleCategory): 'primary' | 'cyan' | 'danger' | 'violet' | 'neutral' {
  switch (cat) {
    case 'ujian':
      return 'danger'
    case 'praktikum':
      return 'cyan'
    case 'pengganti':
    case 'diskusi':
      return 'violet'
    case 'kuliah':
      return 'primary'
    default:
      return 'neutral'
  }
}

async function fetchDetail() {
  if (!props.scheduleId) return
  loading.value = true
  editing.value = false
  errorMsg.value = ''
  try {
    const res = await apiFetch<{ data: Schedule }>(`/schedules/${props.scheduleId}`)
    schedule.value = res.data
    syncQuickModeFromSchedule(res.data)
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat detail jadwal.').message)
    open.value = false
  } finally {
    loading.value = false
  }
}

watch(
  () => [props.modelValue, props.scheduleId] as const,
  ([isOpen, id]) => {
    if (isOpen && id) {
      fetchDetail()
    } else if (!isOpen) {
      editing.value = false
      schedule.value = null
    }
  }
)

async function saveQuickMode() {
  if (!schedule.value) return
  savingMode.value = true
  try {
    const res = await apiFetch<{ data: Schedule }>(`/schedules/${schedule.value.id}/mode`, {
      method: 'PATCH',
      body: {
        delivery_mode: quickMode.delivery_mode,
        location: quickMode.location || null,
      },
    })
    schedule.value = { ...schedule.value, ...res.data }
    syncQuickModeFromSchedule(schedule.value)
    toast.success('Status pertemuan berhasil diperbarui.')
    emit('changed')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui status pertemuan.').message)
  } finally {
    savingMode.value = false
  }
}

function startEdit() {
  if (!schedule.value) return
  const start = getLocalParts(schedule.value.start_time)
  const end = schedule.value.end_time ? getLocalParts(schedule.value.end_time) : { date: start.date, time: '' }
  form.title = schedule.value.title
  form.category = schedule.value.category
  form.delivery_mode = normalizeDeliveryMode(schedule.value.delivery_mode)
  form.location = schedule.value.location || ''
  form.description = schedule.value.description || ''
  form.date = start.date
  form.startTime = start.time
  form.endTime = end.time
  form.time_slot_label = schedule.value.time_slot_label || null
  form.remind_before_minutes = schedule.value.remind_before_minutes
  errorMsg.value = ''
  editing.value = true
}

async function saveEdit() {
  if (!schedule.value) return
  if (!form.date || !form.startTime) {
    errorMsg.value = 'Tanggal dan jam mulai wajib diisi.'
    return
  }
  saving.value = true
  errorMsg.value = ''
  try {
    const startIso = combineDateAndTime(form.date, form.startTime)
    const endIso = form.endTime ? combineDateAndTime(form.date, form.endTime) : null
    const res = await apiFetch<{ data: Schedule }>(`/schedules/${schedule.value.id}`, {
      method: 'PUT',
      body: {
        title: form.title.trim() || null,
        category: form.category,
        delivery_mode: form.delivery_mode,
        location: form.location || null,
        description: form.description || null,
        start_time: startIso,
        end_time: endIso,
        time_slot_label: form.time_slot_label || null,
        remind_before_minutes: form.remind_before_minutes,
      },
    })
    schedule.value = { ...schedule.value, ...res.data }
    syncQuickModeFromSchedule(schedule.value)
    editing.value = false
    toast.success('Jadwal berhasil diperbarui.')
    emit('changed')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal memperbarui jadwal.').message
  } finally {
    saving.value = false
  }
}

async function deleteSchedule() {
  if (!schedule.value) return
  const ok = await confirm.ask({
    title: 'Hapus Jadwal?',
    message: `Jadwal "${schedule.value.title}" beserta lampiran dan pengingatnya akan dihapus.`,
    confirmText: 'Ya, Hapus',
    danger: true,
  })
  if (!ok) return
  deleting.value = true
  try {
    await apiFetch(`/schedules/${schedule.value.id}`, { method: 'DELETE' })
    toast.success('Jadwal berhasil dihapus.')
    open.value = false
    emit('changed')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus jadwal.').message)
  } finally {
    deleting.value = false
  }
}

function onAttachmentAdded(att: Attachment) {
  if (!schedule.value) return
  schedule.value.attachments = [...(schedule.value.attachments || []), att]
  emit('changed')
}

function onAttachmentRemoved(id: number) {
  if (!schedule.value) return
  schedule.value.attachments = (schedule.value.attachments || []).filter((a) => a.id !== id)
  emit('changed')
}
</script>
