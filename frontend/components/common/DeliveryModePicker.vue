<template>
  <div class="grid gap-2 grid-cols-1 sm:grid-cols-3">
    <button
      v-for="item in modeOptions"
      :key="item.value"
      type="button"
      :disabled="disabled"
      :class="[
        'flex items-center sm:flex-col sm:items-start gap-2.5 sm:gap-1 rounded-xl border px-3 py-2.5 text-left transition-all',
        disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer',
        activeClass(item.value),
      ]"
      @click="$emit('update:modelValue', item.value)"
    >
      <div class="flex items-center gap-2 w-full">
        <span
          :class="[
            'flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border',
            iconWrapClass(item.value),
          ]"
        >
          <MapPin v-if="item.value === 'offline'" class="h-3.5 w-3.5" />
          <Video v-else-if="item.value === 'online'" class="h-3.5 w-3.5" />
          <HelpCircle v-else class="h-3.5 w-3.5" />
        </span>
        <span class="text-xs font-bold text-white">{{ item.label }}</span>
      </div>
      <span v-if="!compact" class="text-[11px] text-dc-fgMuted leading-tight">
        {{ item.description }}
      </span>
    </button>
  </div>
</template>

<script setup lang="ts">
import { HelpCircle, MapPin, Video } from 'lucide-vue-next'
import { DELIVERY_MODE_META, normalizeDeliveryMode } from '~/composables/useScheduleSlots'
import type { ScheduleDeliveryMode } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    modelValue?: ScheduleDeliveryMode | string | null
    disabled?: boolean
    compact?: boolean
  }>(),
  {
    modelValue: 'tbd',
    disabled: false,
    compact: false,
  }
)

defineEmits<{
  'update:modelValue': [mode: ScheduleDeliveryMode]
}>()

const modeOptions = [
  DELIVERY_MODE_META.offline,
  DELIVERY_MODE_META.online,
  DELIVERY_MODE_META.tbd,
]

const current = computed(() => normalizeDeliveryMode(props.modelValue))

function activeClass(val: ScheduleDeliveryMode): string {
  if (current.value !== val) {
    return 'border-dc-border bg-dc-canvas/70 hover:border-white/25'
  }
  switch (val) {
    case 'offline':
      return 'border-dc-mint bg-dc-mint/10 shadow-[0_0_0_1px_rgba(0,255,170,0.28)]'
    case 'online':
      return 'border-dc-cyan bg-dc-cyan/10 shadow-[0_0_0_1px_rgba(0,187,255,0.28)]'
    default:
      return 'border-dc-amber border-dashed bg-dc-amber/10 shadow-[0_0_0_1px_rgba(245,152,66,0.25)]'
  }
}

function iconWrapClass(val: ScheduleDeliveryMode): string {
  switch (val) {
    case 'offline':
      return 'bg-dc-mint/15 border-dc-mint/40 text-dc-mint'
    case 'online':
      return 'bg-dc-cyan/15 border-dc-cyan/40 text-dc-cyan'
    default:
      return 'bg-dc-amber/15 border-dc-amber/40 text-amber-300'
  }
}
</script>
