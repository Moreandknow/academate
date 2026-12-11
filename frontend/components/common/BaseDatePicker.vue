<template>
  <div ref="rootRef" class="relative w-full">
    <button
      :id="id"
      ref="triggerRef"
      type="button"
      role="combobox"
      :aria-expanded="open"
      aria-haspopup="dialog"
      :disabled="disabled"
      :class="[
        'dc-input flex items-center justify-between gap-2 text-left transition-all',
        size === 'sm' ? 'py-1.5 px-3 text-xs rounded-xl' : 'py-2.5 px-3.5 text-sm',
        clearable && displayLabel && !disabled ? (size === 'sm' ? 'pr-12' : 'pr-14') : '',
        open ? '!border-dc-primary ring-2 ring-dc-primary/20' : '',
        error ? 'dc-input-error' : '',
        disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-white/25',
      ]"
      @click="toggleOpen"
      @keydown="onTriggerKeydown"
    >
      <span class="flex items-center gap-2 min-w-0 flex-1">
        <CalendarDays
          :class="[
            'shrink-0 transition-colors',
            size === 'sm' ? 'h-3.5 w-3.5' : 'h-4 w-4',
            open ? 'text-dc-primary' : 'text-dc-fgMuted',
          ]"
        />
        <span
          v-if="displayLabel"
          class="truncate font-medium text-white tabular-nums"
        >
          {{ displayLabel }}
        </span>
        <span v-else class="truncate text-dc-fgLight">
          {{ placeholder }}
        </span>
      </span>

      <ChevronDown
        :class="[
          'h-4 w-4 shrink-0 text-dc-fgMuted transition-transform duration-150',
          open ? 'rotate-180 text-dc-primary' : '',
        ]"
      />
    </button>

    <button
      v-if="clearable && displayLabel && !disabled"
      type="button"
      aria-label="Kosongkan tanggal"
      class="absolute right-8 top-1/2 -translate-y-1/2 rounded-md p-1 text-dc-fgMuted hover:bg-white/10 hover:text-white transition"
      @click="clearValue"
    >
      <X class="h-3.5 w-3.5" />
    </button>

    <Teleport to="body">
      <Transition name="select-pop">
        <div
          v-if="open"
          ref="menuRef"
          role="dialog"
          aria-label="Pemilih tanggal"
          :style="menuStyle"
          class="fixed z-[80] overflow-hidden rounded-xl border border-white/15 bg-dc-deep/95 backdrop-blur-2xl shadow-[0_18px_40px_rgba(0,0,0,0.65)]"
        >
          <!-- Month / Year Header -->
          <div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-dc-border">
            <button
              type="button"
              class="flex h-7 w-7 items-center justify-center rounded-lg bg-dc-canvas/80 border border-dc-border text-dc-body hover:border-white/25 hover:text-white transition"
              :aria-label="panelMode === 'days' ? 'Bulan sebelumnya' : 'Tahun sebelumnya'"
              @click="shiftHeader(-1)"
            >
              <ChevronLeft class="h-3.5 w-3.5" />
            </button>

            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold text-white hover:bg-white/10 transition"
              @click="togglePanelMode"
            >
              <span>{{ panelMode === 'days' ? `${MONTH_NAMES_LONG[viewMonth]} ${viewYear}` : viewYear }}</span>
              <ChevronDown
                :class="[
                  'h-3.5 w-3.5 text-dc-fgMuted transition-transform',
                  panelMode === 'months' ? 'rotate-180 text-dc-primary' : '',
                ]"
              />
            </button>

            <button
              type="button"
              class="flex h-7 w-7 items-center justify-center rounded-lg bg-dc-canvas/80 border border-dc-border text-dc-body hover:border-white/25 hover:text-white transition"
              :aria-label="panelMode === 'days' ? 'Bulan berikutnya' : 'Tahun berikutnya'"
              @click="shiftHeader(1)"
            >
              <ChevronRight class="h-3.5 w-3.5" />
            </button>
          </div>

          <!-- Month Grid Sub-View -->
          <div v-if="panelMode === 'months'" class="p-3 grid grid-cols-3 gap-1.5">
            <button
              v-for="(mName, idx) in MONTH_NAMES_SHORT"
              :key="mName"
              type="button"
              :class="[
                'rounded-lg px-2 py-2 text-xs font-semibold transition-colors',
                idx === viewMonth
                  ? 'bg-dc-primary text-white shadow-[0_4px_12px_rgba(69,121,245,0.3)]'
                  : 'text-dc-body hover:bg-white/10 hover:text-white',
              ]"
              @click="selectMonth(idx)"
            >
              {{ mName }}
            </button>
          </div>

          <!-- Days Grid View -->
          <div v-else class="p-2.5 space-y-1.5">
            <div class="grid grid-cols-7 gap-1">
              <div
                v-for="day in WEEKDAY_SHORT"
                :key="day"
                class="py-1 text-center text-[10px] font-bold uppercase tracking-wider text-dc-fgMuted"
              >
                {{ day }}
              </div>
            </div>

            <div class="grid grid-cols-7 gap-1">
              <button
                v-for="cell in calendarCells"
                :key="cell.dateKey"
                type="button"
                :disabled="cell.disabled"
                :class="[
                  'h-8 w-full rounded-lg font-mono text-xs flex items-center justify-center transition-all',
                  cell.disabled
                    ? 'opacity-30 cursor-not-allowed text-dc-fgLight'
                    : 'cursor-pointer',
                  cell.isSelected
                    ? 'bg-dc-primary text-white font-bold shadow-[0_4px_12px_rgba(69,121,245,0.35)]'
                    : cell.isToday
                      ? 'border border-dc-mint/50 bg-dc-mint/10 text-dc-mint font-bold hover:bg-dc-mint/20'
                      : cell.inMonth
                        ? 'text-dc-body hover:bg-white/10 hover:text-white'
                        : 'text-dc-fgLight/55 hover:bg-white/[0.06] hover:text-dc-fgMuted',
                ]"
                @click="selectDate(cell.dateKey, cell.disabled)"
              >
                {{ cell.dayNum }}
              </button>
            </div>
          </div>

          <!-- Quick Footer -->
          <div class="flex items-center justify-between gap-2 px-3 py-2 border-t border-dc-border bg-dc-canvas/50">
            <div class="flex items-center gap-1.5">
              <button
                type="button"
                class="rounded-md border border-dc-border bg-dc-surface2/80 px-2 py-1 text-[11px] font-semibold text-dc-mint hover:border-dc-mint/60 transition"
                @click="pickQuickOffset(0)"
              >
                Hari Ini
              </button>
              <button
                type="button"
                class="rounded-md border border-dc-border bg-dc-surface2/80 px-2 py-1 text-[11px] font-semibold text-dc-body hover:border-white/30 hover:text-white transition"
                @click="pickQuickOffset(1)"
              >
                Besok
              </button>
            </div>

            <button
              v-if="clearable && modelValue"
              type="button"
              class="text-[11px] font-semibold text-dc-fgMuted hover:text-red-300 transition"
              @click="clearValue"
            >
              Kosongkan
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { CalendarDays, ChevronDown, ChevronLeft, ChevronRight, X } from 'lucide-vue-next'

const MONTH_NAMES_LONG = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
]

const MONTH_NAMES_SHORT = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'Mei',
  'Jun',
  'Jul',
  'Agu',
  'Sep',
  'Okt',
  'Nov',
  'Des',
]

const WEEKDAY_SHORT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']

const props = withDefaults(
  defineProps<{
    modelValue: string | null | undefined
    placeholder?: string
    disabled?: boolean
    clearable?: boolean
    size?: 'sm' | 'md'
    id?: string
    error?: boolean
    min?: string
    max?: string
  }>(),
  {
    placeholder: 'Pilih tanggal...',
    disabled: false,
    clearable: false,
    size: 'md',
    id: undefined,
    error: false,
    min: undefined,
    max: undefined,
  }
)

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: [value: string]
}>()

const { getTodayKey } = useDateTime()

const panelMode = ref<'days' | 'months'>('days')
const viewYear = ref(2026)
const viewMonth = ref(0)

const { rootRef, triggerRef, menuRef, open, menuStyle, updatePosition, closeMenu } = useFloatingPopover({
  minWidth: 296,
  maxWidth: 320,
  estimatedHeight: 340,
  onClose: () => {
    panelMode.value = 'days'
  },
})

function parseDateKey(val: string | null | undefined): { year: number; month: number; day: number } | null {
  if (!val) return null
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(val.trim())
  if (!match) return null
  const year = Number(match[1])
  const month = Number(match[2])
  const day = Number(match[3])
  if (month < 1 || month > 12 || day < 1 || day > 31) return null
  const check = new Date(Date.UTC(year, month - 1, day))
  if (
    check.getUTCFullYear() !== year ||
    check.getUTCMonth() !== month - 1 ||
    check.getUTCDate() !== day
  ) {
    return null
  }
  return { year, month: month - 1, day }
}

function formatDateKeyUTC(dt: Date): string {
  const y = dt.getUTCFullYear()
  const m = String(dt.getUTCMonth() + 1).padStart(2, '0')
  const d = String(dt.getUTCDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

function addDaysToKey(dateKey: string, deltaDays: number): string {
  const parsed = parseDateKey(dateKey)
  if (!parsed) return dateKey
  const dt = new Date(Date.UTC(parsed.year, parsed.month, parsed.day + deltaDays))
  return formatDateKeyUTC(dt)
}

function isDateDisabled(key: string): boolean {
  return (Boolean(props.min) && key < props.min!) || (Boolean(props.max) && key > props.max!)
}

const todayKey = computed(() => getTodayKey())

const displayLabel = computed(() => {
  const parsed = parseDateKey(props.modelValue)
  if (!parsed) return ''
  return `${parsed.day} ${MONTH_NAMES_SHORT[parsed.month]} ${parsed.year}`
})

const calendarCells = computed(() => {
  const firstDay = new Date(Date.UTC(viewYear.value, viewMonth.value, 1))
  const jsWeekday = firstDay.getUTCDay()
  const offset = jsWeekday === 0 ? 6 : jsWeekday - 1
  const startDate = new Date(Date.UTC(viewYear.value, viewMonth.value, 1 - offset))

  const selectedKey = parseDateKey(props.modelValue) ? props.modelValue!.trim() : ''
  const today = todayKey.value

  return Array.from({ length: 42 }, (_, idx) => {
    const dt = new Date(Date.UTC(
      startDate.getUTCFullYear(),
      startDate.getUTCMonth(),
      startDate.getUTCDate() + idx
    ))
    const key = formatDateKeyUTC(dt)
    const inMonth = dt.getUTCMonth() === viewMonth.value && dt.getUTCFullYear() === viewYear.value

    return {
      dateKey: key,
      dayNum: dt.getUTCDate(),
      inMonth,
      isToday: key === today,
      isSelected: key === selectedKey,
      disabled: isDateDisabled(key),
    }
  })
})

async function openMenu() {
  if (props.disabled) return
  panelMode.value = 'days'
  const seed = parseDateKey(props.modelValue) || parseDateKey(todayKey.value)
  if (seed) {
    viewYear.value = seed.year
    viewMonth.value = seed.month
  }
  updatePosition()
  open.value = true
  await nextTick()
  updatePosition()
}

function toggleOpen() {
  if (open.value) {
    closeMenu()
  } else {
    openMenu()
  }
}

function togglePanelMode() {
  panelMode.value = panelMode.value === 'days' ? 'months' : 'days'
}

function shiftHeader(delta: number) {
  if (panelMode.value === 'months') {
    viewYear.value += delta
    return
  }
  const dt = new Date(Date.UTC(viewYear.value, viewMonth.value + delta, 1))
  viewYear.value = dt.getUTCFullYear()
  viewMonth.value = dt.getUTCMonth()
}

function selectMonth(monthIdx: number) {
  viewMonth.value = monthIdx
  panelMode.value = 'days'
}

function selectDate(dateKey: string, isDisabled = false) {
  if (isDisabled) return
  emit('update:modelValue', dateKey)
  emit('change', dateKey)
  closeMenu()
}

function pickQuickOffset(deltaDays: number) {
  const key = deltaDays === 0 ? todayKey.value : addDaysToKey(todayKey.value, deltaDays)
  selectDate(key, isDateDisabled(key))
}

function clearValue() {
  emit('update:modelValue', '')
  emit('change', '')
  closeMenu()
}

function onTriggerKeydown(e: KeyboardEvent) {
  if (props.disabled) return
  if ((e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') && !open.value) {
    e.preventDefault()
    openMenu()
  } else if (e.key === 'Escape' && open.value) {
    e.preventDefault()
    closeMenu()
  }
}
</script>

<style scoped>
.select-pop-enter-active,
.select-pop-leave-active {
  transition: opacity 0.14s ease, transform 0.14s ease;
}
.select-pop-enter-from,
.select-pop-leave-to {
  opacity: 0;
  transform: scale(0.97) translateY(-4px);
}
</style>
