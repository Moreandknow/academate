<template>
  <div class="rounded-xl border border-dc-border bg-dc-surface2/55 p-3.5 space-y-3">
    <!-- Top Header & Mode Switch -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="text-xs font-semibold text-white">Waktu Kuliah ({{ tzShortLabel }}) *</div>
      <div class="dc-tab-track">
        <button
          type="button"
          :class="['dc-tab-item !py-1 !px-3', pickerTab === 'slot' ? 'dc-tab-item-active' : '']"
          @click="switchTab('slot')"
        >
          Jam Ke-
        </button>
        <button
          type="button"
          :class="['dc-tab-item !py-1 !px-3', pickerTab === 'manual' ? 'dc-tab-item-active' : '']"
          @click="switchTab('manual')"
        >
          Jam Manual
        </button>
      </div>
    </div>

    <!-- MODE 1: JAM KE- -->
    <div v-if="pickerTab === 'slot'" class="space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <label :for="slotInputId" class="text-[11px] text-dc-fgMuted whitespace-nowrap">
            Format sesi:
          </label>
          <input
            :id="slotInputId"
            v-model="slotTextInput"
            type="text"
            placeholder="cth: 1/2 atau 4/5/6"
            class="dc-input !w-36 py-1.5 px-2.5 font-mono text-xs"
            @input="onSlotTextInput"
          />
          <span class="text-[10px] text-dc-fgLight whitespace-nowrap">Maks. 3 sesi</span>
        </div>

        <button
          type="button"
          class="inline-flex items-center gap-1 text-[11px] font-semibold text-dc-cyan hover:underline"
          @click="showConfig = !showConfig"
        >
          <SlidersHorizontal class="h-3 w-3" />
          {{ showConfig ? 'Tutup aturan sesi' : 'Atur jam sesi' }}
        </button>
      </div>

      <!-- Optional Slot Duration Config -->
      <div
        v-if="showConfig"
        class="grid gap-2.5 sm:grid-cols-2 rounded-xl border border-dc-border bg-dc-canvas/75 p-3"
      >
        <div class="space-y-1">
          <label class="block text-[11px] font-semibold text-dc-body">Mulai Sesi 1</label>
          <CommonBaseTimePicker
            :model-value="slotConfig.startClock"
            size="sm"
            @update:model-value="onConfigStartChange"
          />
        </div>
        <div class="space-y-1">
          <label class="block text-[11px] font-semibold text-dc-body">Durasi per Sesi</label>
          <CommonBaseSelect
            :model-value="slotConfig.slotMinutes"
            :options="durationConfigOptions"
            size="sm"
            @update:model-value="onConfigMinutesChange"
          />
        </div>
      </div>

      <!-- 14-Slot Selectable Grid -->
      <div class="grid grid-cols-4 sm:grid-cols-7 gap-1.5">
        <button
          v-for="item in slotList"
          :key="item.slot"
          type="button"
          :class="[
            'rounded-lg border px-1.5 py-1.5 text-center transition-all flex flex-col items-center justify-center',
            isSlotInSelectedRange(item.slot)
              ? 'border-dc-primary bg-dc-primary/25 text-white shadow-[0_0_0_1px_rgba(69,121,245,0.4)]'
              : 'border-dc-border bg-dc-canvas/70 text-dc-body hover:border-white/30 hover:text-white',
          ]"
          @click="handleSlotClick(item.slot)"
        >
          <span class="font-mono text-xs font-bold leading-none">{{ item.slot }}</span>
          <span class="font-mono text-[9px] text-dc-fgMuted mt-1 leading-none">{{ item.start }}</span>
        </button>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-dc-canvas/70 border border-dc-border px-3 py-2 text-xs">
        <span class="text-dc-fgMuted">
          <template v-if="activeRange">
            Sesi <span class="font-mono font-bold text-white">{{ formatSlotLabel(activeRange.startSlot, activeRange.endSlot) }}</span>
          </template>
          <template v-else>
            Klik slot awal lalu slot akhir (maks. 3 sesi)
          </template>
        </span>
        <span class="font-mono font-semibold text-dc-cyan">
          {{ startTime || '--:--' }} – {{ endTime || '--:--' }} {{ tzShortLabel }}
        </span>
      </div>
    </div>

    <!-- MODE 2: JAM MANUAL -->
    <div v-else class="space-y-3">
      <div class="grid gap-3 sm:grid-cols-2">
        <div class="space-y-1">
          <label class="block text-[11px] font-semibold text-dc-body">Jam Mulai ({{ tzShortLabel }}) *</label>
          <CommonBaseTimePicker
            :model-value="startTime"
            size="sm"
            @update:model-value="onManualStartChange"
          />
        </div>
        <div class="space-y-1">
          <label class="block text-[11px] font-semibold text-dc-body">Jam Selesai ({{ tzShortLabel }})</label>
          <CommonBaseTimePicker
            :model-value="endTime"
            size="sm"
            clearable
            placeholder="Opsional"
            @update:model-value="onManualEndChange"
          />
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-[11px] text-dc-fgMuted mr-1">Durasi cepat:</span>
        <button
          v-for="preset in manualDurationPresets"
          :key="preset.minutes"
          type="button"
          class="rounded-lg border border-dc-border bg-dc-canvas/80 px-2 py-1 text-[11px] font-mono text-dc-body hover:border-dc-primary hover:text-white transition"
          @click="applyManualDuration(preset.minutes)"
        >
          {{ preset.label }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { SlidersHorizontal } from 'lucide-vue-next'
import {
  MAX_SLOTS_PER_SESSION,
  addMinutesToClock,
  formatSlotLabel,
  getSlotTimesList,
  parseSlotLabel,
  slotToClockRange,
  useScheduleSlots,
} from '~/composables/useScheduleSlots'

const props = withDefaults(
  defineProps<{
    startTime: string
    endTime: string
    timeSlotLabel: string | null
    initialMode?: 'slot' | 'manual'
  }>(),
  {
    initialMode: 'slot',
  }
)

const emit = defineEmits<{
  'update:startTime': [val: string]
  'update:endTime': [val: string]
  'update:timeSlotLabel': [val: string | null]
  'update:slotConfig': [val: { startClock: string; slotMinutes: number }]
}>()

const { tzShortLabel } = useDateTime()
const { slotConfig, updateSlotConfig } = useScheduleSlots()
const slotInputId = `slot-input-${useId()}`

const pickerTab = ref<'slot' | 'manual'>(
  props.timeSlotLabel || props.initialMode === 'slot' ? 'slot' : 'manual'
)
const showConfig = ref(false)

const parsedInitial = parseSlotLabel(props.timeSlotLabel, slotConfig.value.totalSlots)
const activeRange = ref<{ startSlot: number; endSlot: number } | null>(parsedInitial)
const slotTextInput = ref(
  parsedInitial ? formatSlotLabel(parsedInitial.startSlot, parsedInitial.endSlot) : ''
)

const durationConfigOptions = [
  { value: 45, label: '45 menit / sesi' },
  { value: 50, label: '50 menit / sesi' },
  { value: 55, label: '55 menit / sesi' },
  { value: 60, label: '60 menit / sesi' },
  { value: 90, label: '90 menit / sesi' },
]

const manualDurationPresets = [
  { minutes: 50, label: '+50 mnt' },
  { minutes: 60, label: '+60 mnt' },
  { minutes: 100, label: '+100 mnt' },
  { minutes: 120, label: '+120 mnt' },
  { minutes: 150, label: '+150 mnt' },
  { minutes: 180, label: '+180 mnt' },
]

const slotList = computed(() => getSlotTimesList(slotConfig.value))

watch(
  () => props.timeSlotLabel,
  (val) => {
    const parsed = parseSlotLabel(val, slotConfig.value.totalSlots)
    if (parsed) {
      activeRange.value = parsed
      slotTextInput.value = formatSlotLabel(parsed.startSlot, parsed.endSlot)
    } else if (!val && pickerTab.value === 'manual') {
      activeRange.value = null
      slotTextInput.value = ''
    }
  }
)

function applyRange(startSlot: number, endSlot: number) {
  const s = Math.max(1, Math.min(startSlot, endSlot))
  const e = Math.max(s, endSlot)
  activeRange.value = { startSlot: s, endSlot: e }
  const label = formatSlotLabel(s, e)
  slotTextInput.value = label
  const clocks = slotToClockRange(s, e, slotConfig.value)
  emit('update:timeSlotLabel', label)
  emit('update:startTime', clocks.startTime)
  emit('update:endTime', clocks.endTime)
}

function handleSlotClick(slot: number) {
  const cur = activeRange.value
  if (!cur) {
    applyRange(slot, slot)
    return
  }
  if (cur.startSlot === cur.endSlot && slot > cur.startSlot && slot - cur.startSlot + 1 <= MAX_SLOTS_PER_SESSION) {
    applyRange(cur.startSlot, slot)
    return
  }
  applyRange(slot, slot)
}

function isSlotInSelectedRange(slot: number): boolean {
  if (!activeRange.value) return false
  return slot >= activeRange.value.startSlot && slot <= activeRange.value.endSlot
}

function onSlotTextInput() {
  const parsed = parseSlotLabel(slotTextInput.value, slotConfig.value.totalSlots, MAX_SLOTS_PER_SESSION)
  if (!parsed) {
    activeRange.value = null
    emit('update:timeSlotLabel', null)
    return
  }
  activeRange.value = parsed
  const label = formatSlotLabel(parsed.startSlot, parsed.endSlot)
  const rawNums = slotTextInput.value.trim().split(/[\/,\-]+/).filter(Boolean)
  if (rawNums.length > MAX_SLOTS_PER_SESSION) {
    slotTextInput.value = label
  }
  const clocks = slotToClockRange(parsed.startSlot, parsed.endSlot, slotConfig.value)
  emit('update:timeSlotLabel', label)
  emit('update:startTime', clocks.startTime)
  emit('update:endTime', clocks.endTime)
}

function onConfigStartChange(val: string) {
  if (!val) return
  updateSlotConfig({ startClock: val })
  emit('update:slotConfig', { startClock: val, slotMinutes: slotConfig.value.slotMinutes })
  if (activeRange.value) {
    const clocks = slotToClockRange(activeRange.value.startSlot, activeRange.value.endSlot, slotConfig.value)
    emit('update:startTime', clocks.startTime)
    emit('update:endTime', clocks.endTime)
  }
}

function onConfigMinutesChange(val: string | number | null) {
  const mins = Number(val)
  if (!Number.isFinite(mins)) return
  updateSlotConfig({ slotMinutes: mins })
  emit('update:slotConfig', { startClock: slotConfig.value.startClock, slotMinutes: mins })
  if (activeRange.value) {
    const clocks = slotToClockRange(activeRange.value.startSlot, activeRange.value.endSlot, slotConfig.value)
    emit('update:startTime', clocks.startTime)
    emit('update:endTime', clocks.endTime)
  }
}

function switchTab(next: 'slot' | 'manual') {
  pickerTab.value = next
  if (next === 'manual') {
    emit('update:timeSlotLabel', null)
  } else if (activeRange.value) {
    applyRange(activeRange.value.startSlot, activeRange.value.endSlot)
  } else {
    applyRange(1, 2)
  }
}

function onManualStartChange(val: string) {
  emit('update:timeSlotLabel', null)
  emit('update:startTime', val)
}

function onManualEndChange(val: string) {
  emit('update:timeSlotLabel', null)
  emit('update:endTime', val)
}

function applyManualDuration(minutes: number) {
  const base = props.startTime || '08:00'
  emit('update:timeSlotLabel', null)
  emit('update:endTime', addMinutesToClock(base, minutes))
}
</script>
