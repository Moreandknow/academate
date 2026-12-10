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
        <input
          :value="modelValue.semester_start_date"
          type="date"
          required
          class="dc-input font-mono text-xs"
          @input="onStartDateChange"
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
          class="dc-input font-mono text-xs"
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

    <!-- Initial Delivery Mode Pattern & Weeks -->
    <div class="grid gap-3 sm:grid-cols-2">
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Pola Status Pertemuan</label>
        <CommonBaseSelect
          :model-value="modelValue.pattern"
          :options="patternOptions"
          @update:model-value="onPatternChange"
        />
      </div>

      <div v-if="modelValue.pattern === 'hybrid_offline'" class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Jumlah Minggu Awal Offline</label>
        <input
          :value="modelValue.initial_mode_weeks"
          type="number"
          min="1"
          :max="modelValue.total_meetings"
          class="dc-input font-mono text-xs"
          @input="(e) => patch({ initial_mode_weeks: Math.max(1, Math.min(modelValue.total_meetings, Number((e.target as HTMLInputElement).value) || 1)) })"
        />
      </div>

      <div v-else class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Pengingat Sebelum Kelas</label>
        <CommonBaseSelect
          :model-value="modelValue.remind_before_minutes"
          :options="REMINDER_OPTIONS"
          @update:model-value="(v) => patch({ remind_before_minutes: Number(v) ?? 30 })"
        />
      </div>
    </div>

    <div v-if="modelValue.pattern === 'hybrid_offline'" class="space-y-1.5">
      <label class="block text-xs font-semibold text-dc-body">Pengingat Sebelum Kelas</label>
      <CommonBaseSelect
        :model-value="modelValue.remind_before_minutes"
        :options="REMINDER_OPTIONS"
        @update:model-value="(v) => patch({ remind_before_minutes: Number(v) ?? 30 })"
      />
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
import type { ScheduleDeliveryMode } from '~/types/academate'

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

const props = defineProps<{
  modelValue: BaseScheduleFormModel
}>()

const emit = defineEmits<{
  'update:modelValue': [value: BaseScheduleFormModel]
}>()

const { tzShortLabel } = useDateTime()

const patternOptions = [
  {
    value: 'hybrid_offline',
    label: 'Awal Offline, sisanya fleksibel',
    description: 'Pertemuan awal tatap muka, minggu berikutnya diatur menyusul',
    dotClass: 'bg-dc-mint',
  },
  {
    value: 'all_offline',
    label: 'Semua Offline',
    description: 'Seluruh pertemuan otomatis bertanda tatap muka',
    dotClass: 'bg-dc-mint',
  },
  {
    value: 'all_online',
    label: 'Semua Online',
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

let latestModel: BaseScheduleFormModel = { ...props.modelValue }

watch(
  () => props.modelValue,
  (val) => {
    latestModel = { ...val }
  },
  { deep: true }
)

function patch(partial: Partial<BaseScheduleFormModel>) {
  latestModel = {
    ...latestModel,
    ...partial,
  }
  emit('update:modelValue', { ...latestModel })
}

function onStartDateChange(e: Event) {
  const val = (e.target as HTMLInputElement).value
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
  const next = (val || 'hybrid_offline') as BaseModePattern
  patch({ pattern: next })
}

const previewText = computed(() => {
  const m = props.modelValue
  const dayLabel = WEEKDAY_OPTIONS.find((d) => d.value === m.schedule_day_of_week)?.label || 'Senin'
  const slotText = m.schedule_time_slot ? `Sesi ${m.schedule_time_slot} · ` : ''
  const timeText = `${slotText}${m.schedule_start_clock || '--:--'}–${m.schedule_end_clock || '--:--'} ${tzShortLabel.value}`

  let modeSummary = 'semua pertemuan Belum Ditentukan'
  if (m.pattern === 'hybrid_offline') {
    const k = Math.max(1, Math.min(m.total_meetings, m.initial_mode_weeks || 6))
    modeSummary =
      k >= m.total_meetings
        ? `Pertemuan 1–${m.total_meetings} Offline`
        : `Pertemuan 1–${k} Offline, Pertemuan ${k + 1}–${m.total_meetings} Belum Ditentukan`
  } else if (m.pattern === 'all_offline') {
    modeSummary = 'semua pertemuan Offline'
  } else if (m.pattern === 'all_online') {
    modeSummary = 'semua pertemuan Online'
  }

  return `Otomatis membuat ${m.total_meetings} pertemuan (${dayLabel}, ${timeText}): ${modeSummary}.`
})
</script>
