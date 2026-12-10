<template>
  <span
    :class="[
      'inline-flex items-center gap-1 rounded-full border font-bold tracking-wide uppercase whitespace-nowrap',
      size === 'xs' ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-0.5 text-[11px]',
      meta.badgeClass,
    ]"
  >
    <MapPin v-if="resolvedMode === 'offline'" :class="size === 'xs' ? 'h-2.5 w-2.5 shrink-0' : 'h-3 w-3 shrink-0'" />
    <Video v-else-if="resolvedMode === 'online'" :class="size === 'xs' ? 'h-2.5 w-2.5 shrink-0' : 'h-3 w-3 shrink-0'" />
    <HelpCircle v-else :class="size === 'xs' ? 'h-2.5 w-2.5 shrink-0' : 'h-3 w-3 shrink-0'" />
    <span>{{ compact && resolvedMode === 'tbd' ? meta.shortLabel : meta.label }}</span>
  </span>
</template>

<script setup lang="ts">
import { HelpCircle, MapPin, Video } from 'lucide-vue-next'
import { DELIVERY_MODE_META, normalizeDeliveryMode } from '~/composables/useScheduleSlots'
import type { ScheduleDeliveryMode } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    mode?: ScheduleDeliveryMode | string | null
    size?: 'xs' | 'sm'
    compact?: boolean
  }>(),
  {
    mode: 'tbd',
    size: 'sm',
    compact: false,
  }
)

const resolvedMode = computed(() => normalizeDeliveryMode(props.mode))
const meta = computed(() => DELIVERY_MODE_META[resolvedMode.value])
</script>
