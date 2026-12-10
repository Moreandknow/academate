<template>
  <div class="dc-card rounded-2xl p-8 text-center flex flex-col items-center justify-center gap-3">
    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-dc-surface2 border border-dc-border text-dc-primary">
      <slot name="icon">
        <Inbox class="h-6 w-6" />
      </slot>
    </div>
    <div>
      <h4 class="text-sm font-bold text-white">{{ title }}</h4>
      <p v-if="description" class="text-xs text-dc-fgMuted mt-1 max-w-md mx-auto">{{ description }}</p>
    </div>
    <slot name="action" />
  </div>
</template>

<script setup lang="ts">
import { Inbox } from 'lucide-vue-next'

defineProps<{
  title: string
  description?: string
}>()
</script>
