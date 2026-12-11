<template>
  <div class="space-y-3.5">
    <div class="grid gap-3 sm:grid-cols-3">
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Hari Rutin *</label>
        <CommonBaseSelect
          :model-value="modelValue.schedule_day_of_week"
          :options="WEEKDAY_OPTIONS"
          @update:model-value="(v) => patch({ schedule_day_of_week: Number(v) || 1 })"
        />
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Tanggal Pertemuan 1 *</label>
        <CommonBaseDatePicker
          :model-value="modelValue.semester_start_date"
          @update:model-value="onStartDateChange"
        />
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Total Pertemuan *</label>
        <input
          :value="modelValue.total_meetings"
          type="number"
          min="1"
          max="32"
          required
          class="dc-input font-mono"
          @input="(e) => patch({ total_meetings: Math.max(1, Math.min(32, Number((e.target as HTMLInputElement).value) || 1)) })"
        />
      </div>
    </div>

    <!-- Time Slot or Manual Clock Picker -->
    <CommonScheduleTimePicker
      :start-time="modelValue.schedule_start_clock"
      :end-time="modelValue.schedule_end_clock"
      :time-slot-label="modelValue.schedule_time_slot"
      :initial-mode="modelValue.schedule_time_slot ? 'slot' : 'manual'"
      @update:start-time="(v) => patch({ schedule_start_clock: v })"
      @update:end-time="(v) => patch({ schedule_end_clock: v })"
      @update:time-slot-label="(v) => patch({ schedule_time_slot: v })"
      @update:slot-config="(cfg) => patch({ slot_config_start: cfg.startClock, slot_config_minutes: cfg.slotMinutes })"
    />

    <!-- Initial Delivery Mode Pattern & Reminder -->
    <div :class="['grid gap-3', hidePattern ? 'sm:grid-cols-1' : 'sm:grid-cols-2']">
      <div v-if="!hidePattern" class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Pola Status Pertemuan</label>
        <CommonBaseSelect
          :model-value="modelValue.pattern"
          :options="patternOptions"
          @update:model-value="onPatternChange"
        />
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Pengingat Sebelum Kelas</label>
        <CommonBaseSelect
          :model-value="modelValue.remind_before_minutes"
          :options="REMINDER_OPTIONS"
          @update:model-value="onReminderChange"
        />
      </div>
    </div>

    <!-- Crisp Live Summary Preview -->
    <div class="rounded-xl border border-dc-primary/30 bg-dc-primary/10 px-3.5 py-2.5 text-[11px] text-dc-body leading-relaxed">
      <span class="font-bold text-white">Pratinjau Jadwal:</span>
      {{ previewText }}
    </div>
  </div>
</template>

<script setup lang="ts">
import {
  REMINDER_OPTIONS,
  WEEKDAY_OPTIONS,
} from '~/composables/useScheduleSlots'
import type { ClassroomType } from '~/types/academate'

export type BaseModePattern = 'hybrid_offline' | 'all_offline' | 'all_online' | 'all_tbd'

export interface BaseScheduleFormModel {
  schedule_day_of_week: number
  schedule_start_clock: string
  schedule_end_clock: string
  schedule_time_slot: string | null
  semester_start_date: string
  total_meetings: number
  pattern: BaseModePattern
  initial_mode_weeks: number
  remind_before_minutes: number
  slot_config_start: string
  slot_config_minutes: number
}

const props = withDefaults(
  defineProps<{
    modelValue: BaseScheduleFormModel
    classType?: ClassroomType
    hidePattern?: boolean
  }>(),
  {
    classType: 'kuliah',
    hidePattern: false,
  }
)

const emit = defineEmits<{
  'update:modelValue': [value: BaseScheduleFormModel]
}>()

const { tzShortLabel } = useDateTime()

const kuliahPatternOptions = [
  {
    value: 'hybrid_offline',
    label: '5 Minggu Pertama Offline, sisanya TBD',
    description: 'Pertemuan 1–5 Offline, pertemuan 6 dan seterusnya Belum Ditentukan',
    dotClass: 'bg-dc-mint',
  },
  {
    value: 'all_offline',
    label: 'Offline',
    description: 'Seluruh pertemuan otomatis bertanda tatap muka',
    dotClass: 'bg-dc-mint',
  },
  {
    value: 'all_online',
    label: 'Online',
    description: 'Seluruh pertemuan otomatis bertanda daring',
    dotClass: 'bg-dc-cyan',
  },
  {
    value: 'all_tbd',
    label: 'Belum Ditentukan (Opsional)',
    description: 'Status pelaksanaan diatur menyusul per pertemuan',
    dotClass: 'bg-dc-amber',
  },
]

const praktikumPatternOptions = [
  {
    value: 'all_offline',
    label: 'Offline',
    description: 'Seluruh pertemuan praktikum dilaksanakan tatap muka',
    dotClass: 'bg-dc-mint',
  },
  {
    value: 'all_online',
    label: 'Online',
    description: 'Seluruh pertemuan praktikum dilaksanakan secara daring',
    dotClass: 'bg-dc-cyan',
  },
]

const patternOptions = computed(() =>
  props.classType === 'praktikum' ? praktikumPatternOptions : kuliahPatternOptions
)

let latestModel: BaseScheduleFormModel = { ...props.modelValue }
const reminderTouched = ref(false)

watch(
  () => props.modelValue,
  (val) => {
    latestModel = { ...val }
  },
  { deep: true }
)

watch(
  () => props.modelValue.pattern,
  (nextPattern) => {
    if (reminderTouched.value) return
    const nextMins = nextPattern === 'all_online' ? 30 : 60
    if (latestModel.remind_before_minutes !== nextMins) {
      patch({ remind_before_minutes: nextMins })
    }
  }
)

function patch(partial: Partial<BaseScheduleFormModel>) {
  latestModel = {
    ...latestModel,
    ...partial,
  }
  emit('update:modelValue', { ...latestModel })
}

function onReminderChange(val: string | number | null) {
  reminderTouched.value = true
  patch({ remind_before_minutes: Number(val) ?? 60 })
}

function onStartDateChange(val: string) {
  if (!val) return
  const parsedDate = new Date(`${val}T12:00:00`)
  const jsDay = parsedDate.getDay()
  const isoDay = jsDay === 0 ? 7 : jsDay
  patch({
    semester_start_date: val,
    schedule_day_of_week: isoDay,
  })
}

function onPatternChange(val: string | number | null) {
  const next = (val || (props.classType === 'praktikum' ? 'all_offline' : 'hybrid_offline')) as BaseModePattern
  const partial: Partial<BaseScheduleFormModel> = {
    pattern: next,
    initial_mode_weeks: next === 'hybrid_offline' ? 5 : latestModel.initial_mode_weeks,
  }
  if (!reminderTouched.value) {
    partial.remind_before_minutes = next === 'all_online' ? 30 : 60
  }
  patch(partial)
}

const previewText = computed(() => {
  const m = props.modelValue
  const dayLabel = WEEKDAY_OPTIONS.find((d) => d.value === m.schedule_day_of_week)?.label || 'Senin'
  const slotText = m.schedule_time_slot ? `Sesi ${m.schedule_time_slot} · ` : ''
  const timeText = `${slotText}${m.schedule_start_clock || '--:--'}–${m.schedule_end_clock || '--:--'} ${tzShortLabel.value}`

  let modeSummary = 'semua pertemuan Belum Ditentukan'
  if (props.classType === 'praktikum') {
    modeSummary = m.pattern === 'all_online' ? 'semua pertemuan Online' : 'semua pertemuan Offline'
  } else if (m.pattern === 'hybrid_offline') {
    const k = Math.min(m.total_meetings, 5)
    modeSummary =
      k >= m.total_meetings
        ? `Pertemuan 1–${m.total_meetings} Offline`
        : `Pertemuan 1–5 Offline, Pertemuan 6–${m.total_meetings} Belum Ditentukan`
  } else if (m.pattern === 'all_offline') {
    modeSummary = 'semua pertemuan Offline'
  } else if (m.pattern === 'all_online') {
    modeSummary = 'semua pertemuan Online'
  }

  return `Otomatis membuat ${m.total_meetings} pertemuan (${dayLabel}, ${timeText}): ${modeSummary}.`
})
</script>
