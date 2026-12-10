<template>
  <div ref="rootRef" class="relative w-full">
    <button
      :id="id"
      ref="triggerRef"
      type="button"
      role="combobox"
      :aria-expanded="open"
      aria-haspopup="listbox"
      :disabled="disabled"
      :class="[
        'dc-input flex items-center justify-between gap-2 text-left transition-all',
        size === 'sm' ? 'py-1.5 px-3 text-xs rounded-xl' : 'py-2.5 px-3.5 text-sm',
        open ? '!border-dc-primary ring-2 ring-dc-primary/20' : '',
        error ? 'dc-input-error' : '',
        disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-white/25',
      ]"
      @click="toggleOpen"
      @keydown="onTriggerKeydown"
    >
      <span class="flex items-center gap-2 min-w-0 flex-1">
        <span
          v-if="selectedOption?.dotClass"
          :class="['h-2 w-2 rounded-full shrink-0', selectedOption.dotClass]"
        />
        <span
          v-if="selectedOption"
          class="truncate font-medium text-white"
        >
          {{ selectedOption.label }}
        </span>
        <span v-else class="truncate text-dc-fgLight">
          {{ placeholder }}
        </span>
        <CommonStatusBadge
          v-if="selectedOption?.badge"
          :variant="selectedOption.badgeVariant || 'neutral'"
          class="shrink-0"
        >
          {{ selectedOption.badge }}
        </CommonStatusBadge>
      </span>

      <ChevronDown
        :class="[
          'h-4 w-4 shrink-0 text-dc-fgMuted transition-transform duration-150',
          open ? 'rotate-180 text-dc-primary' : '',
        ]"
      />
    </button>

    <Teleport to="body">
      <Transition name="select-pop">
        <div
          v-if="open"
          ref="menuRef"
          role="listbox"
          :style="menuStyle"
          class="fixed z-[80] overflow-hidden rounded-xl border border-white/15 bg-dc-deep/95 backdrop-blur-2xl shadow-[0_18px_40px_rgba(0,0,0,0.65)]"
        >
          <div v-if="showSearch" class="p-2 border-b border-dc-border">
            <div class="relative">
              <Search class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
              <input
                ref="searchInputRef"
                v-model.trim="searchQuery"
                type="text"
                :placeholder="searchPlaceholder"
                class="w-full rounded-lg bg-dc-canvas border border-dc-border pl-8 pr-2.5 py-1.5 text-xs text-white placeholder:text-dc-fgLight outline-none focus:border-dc-primary"
                @keydown="onSearchKeydown"
              />
            </div>
          </div>

          <div class="max-h-64 overflow-y-auto p-1.5 space-y-0.5">
            <div v-if="filteredOptions.length === 0" class="px-3 py-4 text-center text-xs text-dc-fgMuted">
              {{ emptyText }}
            </div>

            <button
              v-for="(opt, idx) in filteredOptions"
              :key="`${String(opt.value)}-${idx}`"
              type="button"
              role="option"
              :aria-selected="isSelected(opt)"
              :disabled="opt.disabled"
              :class="[
                'w-full flex items-center justify-between gap-2.5 rounded-lg px-2.5 py-2 text-left transition-colors',
                opt.disabled
                  ? 'opacity-45 cursor-not-allowed'
                  : 'cursor-pointer',
                isSelected(opt)
                  ? 'bg-dc-primary/15 text-white'
                  : highlightedIndex === idx
                    ? 'bg-white/10 text-white'
                    : 'text-dc-body hover:bg-white/[0.06] hover:text-white',
              ]"
              @mouseenter="highlightedIndex = idx"
              @click="selectOption(opt)"
            >
              <div class="flex items-start gap-2.5 min-w-0 flex-1">
                <span
                  v-if="opt.dotClass"
                  :class="['h-2 w-2 rounded-full shrink-0 mt-1.5', opt.dotClass]"
                />
                <div class="min-w-0 flex-1">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xs font-semibold truncate">{{ opt.label }}</span>
                    <CommonStatusBadge
                      v-if="opt.badge"
                      :variant="opt.badgeVariant || 'neutral'"
                      class="shrink-0"
                    >
                      {{ opt.badge }}
                    </CommonStatusBadge>
                  </div>
                  <p v-if="opt.description" class="text-[11px] text-dc-fgMuted truncate mt-0.5">
                    {{ opt.description }}
                  </p>
                </div>
              </div>

              <Check v-if="isSelected(opt)" class="h-3.5 w-3.5 shrink-0 text-dc-primary" />
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { Check, ChevronDown, Search } from 'lucide-vue-next'

export interface BaseSelectOption {
  value: string | number | null
  label: string
  description?: string
  badge?: string
  badgeVariant?: 'primary' | 'mint' | 'cyan' | 'violet' | 'amber' | 'danger' | 'neutral'
  dotClass?: string
  disabled?: boolean
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number | null | undefined
    options: BaseSelectOption[]
    placeholder?: string
    disabled?: boolean
    searchable?: boolean
    searchPlaceholder?: string
    size?: 'sm' | 'md'
    id?: string
    error?: boolean
    emptyText?: string
  }>(),
  {
    placeholder: 'Pilih opsi...',
    disabled: false,
    searchable: undefined,
    searchPlaceholder: 'Cari opsi...',
    size: 'md',
    id: undefined,
    error: false,
    emptyText: 'Tidak ada opsi yang cocok.',
  }
)

const emit = defineEmits<{
  'update:modelValue': [value: string | number | null]
  change: [value: string | number | null]
}>()

const rootRef = ref<HTMLElement | null>(null)
const triggerRef = ref<HTMLElement | null>(null)
const menuRef = ref<HTMLElement | null>(null)
const searchInputRef = ref<HTMLInputElement | null>(null)

const open = ref(false)
const searchQuery = ref('')
const highlightedIndex = ref(0)
const menuStyle = ref<Record<string, string>>({})

const showSearch = computed(() => {
  if (props.searchable !== undefined) return props.searchable
  return props.options.length >= 8
})

const selectedOption = computed(() =>
  props.options.find((opt) => opt.value === props.modelValue) || null
)

const filteredOptions = computed(() => {
  if (!searchQuery.value) return props.options
  const q = searchQuery.value.toLowerCase()
  return props.options.filter(
    (opt) =>
      opt.label.toLowerCase().includes(q) ||
      (opt.description && opt.description.toLowerCase().includes(q)) ||
      (opt.badge && opt.badge.toLowerCase().includes(q))
  )
})

function isSelected(opt: BaseSelectOption): boolean {
  return opt.value === props.modelValue
}

function updatePosition() {
  if (!triggerRef.value || !import.meta.client) return
  const rect = triggerRef.value.getBoundingClientRect()
  const vw = window.innerWidth
  const vh = window.innerHeight

  const minWidth = props.size === 'sm' ? Math.max(rect.width, 210) : rect.width
  const width = Math.min(minWidth, vw - 16)
  let left = rect.left
  if (left + width > vw - 8) {
    left = Math.max(8, vw - width - 8)
  }

  const spaceBelow = vh - rect.bottom
  const spaceAbove = rect.top
  const flipUp = spaceBelow < 250 && spaceAbove > spaceBelow

  if (flipUp) {
    menuStyle.value = {
      left: `${Math.round(left)}px`,
      bottom: `${Math.round(vh - rect.top + 6)}px`,
      width: `${Math.round(width)}px`,
      transformOrigin: 'bottom center',
    }
  } else {
    menuStyle.value = {
      left: `${Math.round(left)}px`,
      top: `${Math.round(rect.bottom + 6)}px`,
      width: `${Math.round(width)}px`,
      transformOrigin: 'top center',
    }
  }
}

async function openMenu() {
  if (props.disabled) return
  searchQuery.value = ''
  const selectedIdx = props.options.findIndex((o) => isSelected(o))
  highlightedIndex.value = selectedIdx >= 0 ? selectedIdx : 0
  updatePosition()
  open.value = true
  await nextTick()
  updatePosition()
  if (showSearch.value) {
    searchInputRef.value?.focus()
  }
}

function closeMenu() {
  open.value = false
  searchQuery.value = ''
}

function toggleOpen() {
  if (open.value) {
    closeMenu()
  } else {
    openMenu()
  }
}

function selectOption(opt: BaseSelectOption) {
  if (opt.disabled) return
  emit('update:modelValue', opt.value)
  emit('change', opt.value)
  closeMenu()
}

function moveHighlight(step: number) {
  const list = filteredOptions.value
  if (list.length === 0) return
  let next = highlightedIndex.value + step
  if (next < 0) next = list.length - 1
  if (next >= list.length) next = 0
  highlightedIndex.value = next
}

function onTriggerKeydown(e: KeyboardEvent) {
  if (props.disabled) return
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
    if (!open.value) {
      e.preventDefault()
      openMenu()
      return
    }
  }
  if (!open.value) return

  if (e.key === 'Escape') {
    e.preventDefault()
    closeMenu()
  } else if (e.key === 'ArrowDown') {
    e.preventDefault()
    moveHighlight(1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    moveHighlight(-1)
  } else if (e.key === 'Enter') {
    e.preventDefault()
    const target = filteredOptions.value[highlightedIndex.value]
    if (target) selectOption(target)
  }
}

function onSearchKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    e.preventDefault()
    closeMenu()
    triggerRef.value?.focus()
  } else if (e.key === 'ArrowDown') {
    e.preventDefault()
    moveHighlight(1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    moveHighlight(-1)
  } else if (e.key === 'Enter') {
    e.preventDefault()
    const target = filteredOptions.value[highlightedIndex.value]
    if (target) selectOption(target)
  }
}

function onDocumentMouseDown(e: MouseEvent) {
  if (!open.value) return
  const target = e.target as Node | null
  if (!target) return
  if (rootRef.value?.contains(target) || menuRef.value?.contains(target)) {
    return
  }
  closeMenu()
}

function onViewportChange() {
  if (open.value) {
    updatePosition()
  }
}

watch(filteredOptions, () => {
  if (highlightedIndex.value >= filteredOptions.value.length) {
    highlightedIndex.value = 0
  }
})

onMounted(() => {
  document.addEventListener('mousedown', onDocumentMouseDown)
  window.addEventListener('resize', onViewportChange)
  window.addEventListener('scroll', onViewportChange, true)
})

onBeforeUnmount(() => {
  document.removeEventListener('mousedown', onDocumentMouseDown)
  window.removeEventListener('resize', onViewportChange)
  window.removeEventListener('scroll', onViewportChange, true)
})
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
