<template>
  <form class="space-y-3.5" @submit.prevent="submitStatusUpdate">
    <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

    <p class="text-[11px] text-dc-fgMuted">
      Tetapkan apakah pertemuan mendatang dilaksanakan secara Offline atau Online pada kelas yang Anda kelola.
    </p>

    <div
      v-if="ownerClasses.length === 0 && !loadingClasses"
      class="dc-subcard rounded-xl p-4 text-center text-xs text-dc-fgMuted"
    >
      Anda tidak memiliki ruang kelas yang dikelola sebagai Ketua Kelas.
    </div>

    <template v-else>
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
            <button
              v-else-if="statusForm.delivery_mode === 'online' && selectedStatusClassroom?.virtual_class_url"
              type="button"
              class="text-[11px] font-semibold text-dc-cyan hover:underline"
              @click="statusForm.location = selectedStatusClassroom.virtual_class_url || ''"
            >
              Isi Virtual Class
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
    </template>

    <div class="flex justify-end gap-2.5 pt-1">
      <button type="button" class="dc-btn-secondary" @click="$emit('cancel')">Batal</button>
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
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import {
  DELIVERY_MODE_META,
  isHttpUrl,
  normalizeDeliveryMode,
} from '~/composables/useScheduleSlots'
import type { Classroom, Schedule, ScheduleDeliveryMode } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    classes: Classroom[]
    loadingClasses?: boolean
    defaultClassId?: number | null
  }>(),
  {
    loadingClasses: false,
    defaultClassId: null,
  }
)

const emit = defineEmits<{
  cancel: []
  saved: []
}>()

const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatShortDate, formatTimeRange } = useDateTime()
const toast = useToast()

const submitting = ref(false)
const loadingUpcoming = ref(false)
const errorMsg = ref('')
const upcomingSchedules = ref<Schedule[]>([])
const onlyTbdFilter = ref(false)

const ownerClasses = computed(() => props.classes.filter((c) => c.my_role === 'owner'))

function resolveInitialOwnerClassId(list: Classroom[]): number | null {
  const owners = list.filter((c) => c.my_role === 'owner')
  if (props.defaultClassId && owners.some((c) => c.id === props.defaultClassId)) {
    return props.defaultClassId
  }
  return owners[0]?.id ?? null
}

const statusForm = reactive({
  class_id: resolveInitialOwnerClassId(props.classes),
  schedule_id: null as number | null,
  delivery_mode: 'offline' as ScheduleDeliveryMode,
  location: '',
})

const ownerClassSelectOptions = computed<BaseSelectOption[]>(() =>
  ownerClasses.value.map((c) => ({
    value: c.id,
    label: c.name,
    description: [c.lecturer_name || (c.class_type === 'praktikum' ? 'Praktikum' : ''), c.default_location].filter(Boolean).join(' · '),
  }))
)

const selectedStatusClassroom = computed(() =>
  ownerClasses.value.find((c) => c.id === statusForm.class_id) || null
)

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
  () => props.classes,
  (list) => {
    if (!statusForm.class_id) {
      statusForm.class_id = resolveInitialOwnerClassId(list)
    }
  },
  { immediate: true }
)

watch(
  () => statusForm.class_id,
  (classId) => {
    if (classId) {
      loadUpcomingForStatus()
    } else {
      upcomingSchedules.value = []
      statusForm.schedule_id = null
    }
  },
  { immediate: true }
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
    const virtualUrl = selectedStatusClassroom.value?.virtual_class_url || ''
    if (nextMode === 'offline') {
      if (!statusForm.location || isHttpUrl(statusForm.location)) {
        statusForm.location = defaultLoc
      }
    } else if (nextMode === 'online') {
      if (!statusForm.location || (defaultLoc && statusForm.location === defaultLoc)) {
        statusForm.location = virtualUrl
      }
    } else if ((defaultLoc && statusForm.location === defaultLoc) || (virtualUrl && statusForm.location === virtualUrl)) {
      statusForm.location = ''
    }
  }
)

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
    shell.triggerRefresh()
    emit('saved')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal memperbarui status pertemuan.').message
  } finally {
    submitting.value = false
  }
}
</script>
