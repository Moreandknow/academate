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
        clearable && parsedTime && !disabled ? (size === 'sm' ? 'pr-12' : 'pr-14') : '',
        open ? '!border-dc-primary ring-2 ring-dc-primary/20' : '',
        error ? 'dc-input-error' : '',
        disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-white/25',
      ]"
      @click="toggleOpen"
      @keydown="onTriggerKeydown"
    >
      <span class="flex items-center gap-2 min-w-0 flex-1">
        <Clock
          :class="[
            'shrink-0 transition-colors',
            size === 'sm' ? 'h-3.5 w-3.5' : 'h-4 w-4',
            open ? 'text-dc-primary' : 'text-dc-fgMuted',
          ]"
        />
        <span
          v-if="parsedTime"
          class="truncate font-mono font-semibold text-white tabular-nums"
        >
          {{ parsedTime.formatted }}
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
      v-if="clearable && parsedTime && !disabled"
      type="button"
      aria-label="Kosongkan jam"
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
          aria-label="Pemilih jam"
          :style="menuStyle"
          class="fixed z-[80] overflow-hidden rounded-xl border border-white/15 bg-dc-deep/95 backdrop-blur-2xl shadow-[0_18px_40px_rgba(0,0,0,0.65)]"
        >
          <!-- Direct HH:mm Input Bar -->
          <div class="p-2 border-b border-dc-border">
            <div class="relative">
              <Clock class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
              <input
                v-model="manualInput"
                type="text"
                inputmode="numeric"
                maxlength="5"
                placeholder="Ketik jam (cth: 08:30)"
                class="w-full rounded-lg bg-dc-canvas border border-dc-border pl-8 pr-2.5 py-1.5 font-mono text-xs text-white placeholder:font-sans placeholder:text-dc-fgLight outline-none focus:border-dc-primary"
                @input="onManualTyping"
                @keydown="onManualKeydown"
              />
            </div>
          </div>

          <!-- Dual Scroll Columns: Jam & Menit -->
          <div class="grid grid-cols-2 divide-x divide-dc-border">
            <div>
              <div class="px-2 py-1.5 text-center text-[10px] font-bold uppercase tracking-wider text-dc-fgMuted border-b border-dc-border bg-dc-canvas/35">
                Jam
              </div>
              <div ref="hourListRef" class="max-h-48 overflow-y-auto p-1 space-y-0.5">
                <button
                  v-for="h in HOURS"
                  :key="h"
                  :data-hour="h"
                  type="button"
                  :class="[
                    'w-full flex items-center justify-between rounded-lg px-2.5 py-1.5 font-mono text-xs transition-colors',
                    selectedHour === h
                      ? 'bg-dc-primary/20 text-white font-bold'
                      : 'text-dc-body hover:bg-white/[0.06] hover:text-white',
                  ]"
                  @click="pickHour(h)"
                >
                  <span>{{ h }}</span>
                  <Check v-if="selectedHour === h" class="h-3.5 w-3.5 text-dc-primary" />
                </button>
              </div>
            </div>

            <div>
              <div class="px-2 py-1.5 text-center text-[10px] font-bold uppercase tracking-wider text-dc-fgMuted border-b border-dc-border bg-dc-canvas/35">
                Menit
              </div>
              <div ref="minuteListRef" class="max-h-48 overflow-y-auto p-1 space-y-0.5">
                <button
                  v-for="m in MINUTES"
                  :key="m"
                  :data-minute="m"
                  type="button"
                  :class="[
                    'w-full flex items-center justify-between rounded-lg px-2.5 py-1.5 font-mono text-xs transition-colors',
                    selectedMinute === m
                      ? 'bg-dc-primary/20 text-white font-bold'
                      : 'text-dc-body hover:bg-white/[0.06] hover:text-white',
                  ]"
                  @click="pickMinute(m)"
                >
                  <span>{{ m }}</span>
                  <Check v-if="selectedMinute === m" class="h-3.5 w-3.5 text-dc-primary" />
                </button>
              </div>
            </div>
          </div>

          <!-- Quick Presets & Actions Footer -->
          <div class="p-2 border-t border-dc-border bg-dc-canvas/50 space-y-2">
            <div class="flex flex-wrap gap-1">
              <button
                v-for="preset in presets"
                :key="preset"
                type="button"
                :class="[
                  'rounded-md border px-1.5 py-0.5 font-mono text-[10px] transition',
                  parsedTime?.formatted === preset
                    ? 'border-dc-primary bg-dc-primary/20 text-white font-bold'
                    : 'border-dc-border bg-dc-surface2/80 text-dc-body hover:border-dc-primary hover:text-white',
                ]"
                @click="pickPreset(preset)"
              >
                {{ preset }}
              </button>
            </div>

            <div class="flex items-center justify-between gap-2">
              <button
                v-if="clearable && parsedTime"
                type="button"
                class="text-[11px] font-semibold text-dc-fgMuted hover:text-red-300 transition"
                @click="clearValue"
              >
                Kosongkan
              </button>
              <span v-else class="text-[10px] text-dc-fgLight font-mono">
                Format 24 jam
              </span>

              <button
                type="button"
                class="rounded-lg bg-dc-primary/20 border border-dc-primary/40 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-dc-primary/35 transition"
                @click="closeMenu"
              >
                Selesai
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { Check, ChevronDown, Clock, X } from 'lucide-vue-next'

const HOURS = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'))
const MINUTES = Array.from({ length: 60 }, (_, i) => String(i).padStart(2, '0'))

const props = withDefaults(
  defineProps<{
    modelValue: string | null | undefined
    placeholder?: string
    disabled?: boolean
    clearable?: boolean
    size?: 'sm' | 'md'
    id?: string
    error?: boolean
    presets?: string[]
  }>(),
  {
    placeholder: 'Pilih jam...',
    disabled: false,
    clearable: false,
    size: 'md',
    id: undefined,
    error: false,
    presets: () => ['07:30', '08:00', '10:00', '13:00', '17:00', '23:59'],
  }
)

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: [value: string]
}>()

const hourListRef = ref<HTMLElement | null>(null)
const minuteListRef = ref<HTMLElement | null>(null)
const manualInput = ref('')

const { rootRef, triggerRef, menuRef, open, menuStyle, updatePosition, closeMenu } = useFloatingPopover({
  minWidth: 256,
  maxWidth: 290,
  estimatedHeight: 340,
})

function parseTimeString(raw: string | null | undefined): { hour: string; minute: string; formatted: string } | null {
  if (!raw) return null
  const trimmed = raw.trim()
  const colonMatch = /^([01]?\d|2[0-3]):([0-5]\d)$/.exec(trimmed)
  if (colonMatch) {
    const h = colonMatch[1].padStart(2, '0')
    const m = colonMatch[2]
    return { hour: h, minute: m, formatted: `${h}:${m}` }
  }
  const compactMatch = /^([01]\d|2[0-3])([0-5]\d)$/.exec(trimmed)
  if (compactMatch) {
    return { hour: compactMatch[1], minute: compactMatch[2], formatted: `${compactMatch[1]}:${compactMatch[2]}` }
  }
  return null
}

const parsedTime = computed(() => parseTimeString(props.modelValue))
const selectedHour = computed(() => parsedTime.value?.hour ?? null)
const selectedMinute = computed(() => parsedTime.value?.minute ?? null)

function scrollColumnToActive(container: HTMLElement | null, selector: string, behavior: ScrollBehavior) {
  if (!container) return
  const el = container.querySelector<HTMLElement>(selector)
  if (!el) return
  const top = el.offsetTop - container.clientHeight / 2 + el.offsetHeight / 2
  container.scrollTo({ top: Math.max(0, top), behavior })
}

function scrollSelectedIntoColumns(behavior: ScrollBehavior = 'auto') {
  if (selectedHour.value) {
    scrollColumnToActive(hourListRef.value, `[data-hour="${selectedHour.value}"]`, behavior)
  }
  if (selectedMinute.value) {
    scrollColumnToActive(minuteListRef.value, `[data-minute="${selectedMinute.value}"]`, behavior)
  }
}

async function openMenu() {
  if (props.disabled) return
  manualInput.value = parsedTime.value?.formatted || ''
  updatePosition()
  open.value = true
  await nextTick()
  updatePosition()
  scrollSelectedIntoColumns('auto')
}

function toggleOpen() {
  if (open.value) {
    closeMenu()
  } else {
    openMenu()
  }
}

function commitTime(val: string) {
  manualInput.value = val
  emit('update:modelValue', val)
  emit('change', val)
}

function pickHour(h: string) {
  const m = selectedMinute.value || '00'
  commitTime(`${h}:${m}`)
}

function pickMinute(m: string) {
  const h = selectedHour.value || '00'
  commitTime(`${h}:${m}`)
}

function pickPreset(preset: string) {
  const parsed = parseTimeString(preset)
  if (!parsed) return
  commitTime(parsed.formatted)
  closeMenu()
}

function clearValue() {
  manualInput.value = ''
  emit('update:modelValue', '')
  emit('change', '')
  closeMenu()
}

function onManualTyping() {
  const parsed = parseTimeString(manualInput.value)
  if (!parsed) return
  emit('update:modelValue', parsed.formatted)
  emit('change', parsed.formatted)
  nextTick(() => scrollSelectedIntoColumns('smooth'))
}

function onManualKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    e.preventDefault()
    closeMenu()
    triggerRef.value?.focus()
  } else if (e.key === 'Enter') {
    e.preventDefault()
    const parsed = parseTimeString(manualInput.value)
    if (parsed) {
      commitTime(parsed.formatted)
    }
    closeMenu()
  }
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
