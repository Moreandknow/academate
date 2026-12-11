<template>
  <form class="space-y-3.5" @submit.prevent="submitSchedule">
    <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

    <div
      v-if="classes.length === 0 && !loadingClasses"
      class="rounded-xl bg-dc-amber/15 border border-dc-amber/40 px-3.5 py-3 text-xs text-amber-200"
    >
      Anda belum tergabung di ruang kelas mana pun. Gabung atau buat ruang kelas terlebih dahulu.
    </div>

    <p v-if="showIntro" class="text-[11px] text-dc-fgMuted">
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
        <button
          v-else-if="schedForm.delivery_mode === 'online' && selectedSchedClassroom?.virtual_class_url"
          type="button"
          class="text-[11px] font-semibold text-dc-cyan hover:underline"
          @click="schedForm.location = selectedSchedClassroom.virtual_class_url || ''"
        >
          Gunakan Virtual Class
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
      <div class="!w-48 shrink-0">
        <CommonBaseSelect
          v-model="schedForm.remind_before_minutes"
          :options="REMINDER_OPTIONS"
          size="sm"
          @update:model-value="reminderTouched = true"
        />
      </div>
    </div>

    <div class="flex justify-end gap-2.5 pt-1">
      <button type="button" class="dc-btn-secondary" @click="$emit('cancel')">Batal</button>
      <button type="submit" class="dc-btn-primary" :disabled="submitting || classes.length === 0">
        <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
        <span>Simpan Jadwal</span>
      </button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import {
  REMINDER_OPTIONS,
  SCHEDULE_CATEGORY_OPTIONS,
  getDefaultReminderMinutes,
  getScheduleCategoryLabel,
  isHttpUrl,
  slotToClockRange,
  useScheduleSlots,
} from '~/composables/useScheduleSlots'
import type { Classroom, ScheduleCategory, ScheduleDeliveryMode } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    classes: Classroom[]
    loadingClasses?: boolean
    defaultDate?: string
    defaultClassId?: number | null
    showIntro?: boolean
  }>(),
  {
    loadingClasses: false,
    defaultDate: '',
    defaultClassId: null,
    showIntro: true,
  }
)

const emit = defineEmits<{
  cancel: []
  saved: []
}>()

const shell = useAppShellStore()
const { apiFetch } = useApi()
const { getTodayKey, combineDateAndTime } = useDateTime()
const { slotConfig } = useScheduleSlots()
const toast = useToast()

const submitting = ref(false)
const errorMsg = ref('')
const lastAutoClassId = ref<number | null>(null)
const reminderTouched = ref(false)

const defaultRange = slotToClockRange(1, 2, slotConfig.value)
const schedForm = reactive({
  title: '',
  class_id: props.defaultClassId ?? props.classes[0]?.id ?? null as number | null,
  date: props.defaultDate || getTodayKey(),
  startTime: defaultRange.startTime,
  endTime: defaultRange.endTime,
  time_slot_label: '1/2' as string | null,
  category: 'kuliah' as ScheduleCategory,
  delivery_mode: 'tbd' as ScheduleDeliveryMode,
  location: '',
  remind_before_minutes: 60,
})

const classSelectOptions = computed<BaseSelectOption[]>(() =>
  props.classes.map((c) => ({
    value: c.id,
    label: c.name,
    description: [c.lecturer_name || (c.class_type === 'praktikum' ? 'Praktikum' : ''), c.default_location].filter(Boolean).join(' · '),
    badge: c.my_role === 'owner' ? 'Ketua' : undefined,
    badgeVariant: 'mint',
  }))
)

const selectedSchedClassroom = computed(() =>
  props.classes.find((c) => c.id === schedForm.class_id) || null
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

watch(
  () => props.classes,
  (list) => {
    if (!schedForm.class_id && list.length > 0) {
      schedForm.class_id = props.defaultClassId ?? list[0].id
    }
  },
  { immediate: true }
)

watch(
  () => [schedForm.class_id, props.classes] as const,
  ([classId, list]) => {
    const cls = list.find((c) => c.id === classId)
    if (!cls || lastAutoClassId.value === cls.id) return
    lastAutoClassId.value = cls.id
    if (cls.class_type === 'praktikum') {
      schedForm.category = 'praktikum'
    } else if ((cls.schedules_count || 0) > 0 || cls.schedule_day_of_week) {
      schedForm.category = 'pengganti'
    } else {
      schedForm.category = 'kuliah'
    }
    if (schedForm.delivery_mode === 'offline' && !schedForm.location && cls.default_location) {
      schedForm.location = cls.default_location
    } else if (schedForm.delivery_mode === 'online' && !schedForm.location && cls.virtual_class_url) {
      schedForm.location = cls.virtual_class_url
    }
  },
  { immediate: true }
)

watch(
  () => schedForm.delivery_mode,
  (nextMode) => {
    const defaultLoc = selectedSchedClassroom.value?.default_location || ''
    const virtualUrl = selectedSchedClassroom.value?.virtual_class_url || ''
    if (nextMode === 'offline') {
      if (!schedForm.location || isHttpUrl(schedForm.location)) {
        schedForm.location = defaultLoc
      }
    } else if (nextMode === 'online') {
      if (!schedForm.location || (defaultLoc && schedForm.location === defaultLoc)) {
        schedForm.location = virtualUrl
      }
    } else if ((defaultLoc && schedForm.location === defaultLoc) || (virtualUrl && schedForm.location === virtualUrl)) {
      schedForm.location = ''
    }
  }
)

watch(
  () => [schedForm.delivery_mode, schedForm.category] as const,
  ([nextMode, nextCat]) => {
    if (reminderTouched.value) return
    schedForm.remind_before_minutes = getDefaultReminderMinutes(nextMode, nextCat)
  }
)

async function submitSchedule() {
  if (!schedForm.class_id) {
    errorMsg.value = 'Ruang kelas wajib dipilih.'
    return
  }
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
    shell.triggerRefresh()
    emit('saved')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal menyimpan jadwal.').message
  } finally {
    submitting.value = false
  }
}
</script>
