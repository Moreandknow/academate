<template>
  <Transition name="err-fade">
    <div
      v-if="message"
      role="alert"
      class="flex items-start gap-3 rounded-xl border border-dc-danger/45 bg-dc-danger/10 p-3.5 text-xs shadow-sm"
    >
      <div
        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-dc-danger/20 border border-dc-danger/35 text-dc-danger mt-0.5"
      >
        <AlertCircle class="h-4 w-4" />
      </div>

      <div class="min-w-0 flex-1 space-y-0.5">
        <div v-if="title" class="font-bold text-red-200 leading-snug">{{ title }}</div>
        <p class="text-red-100/90 leading-relaxed break-words">{{ message }}</p>
      </div>

      <button
        v-if="dismissible"
        type="button"
        aria-label="Tutup pesan kesalahan"
        class="shrink-0 rounded-lg p-1 text-red-200/70 hover:bg-dc-danger/20 hover:text-white transition"
        @click="$emit('dismiss')"
      >
        <X class="h-3.5 w-3.5" />
      </button>
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { AlertCircle, X } from 'lucide-vue-next'

withDefaults(
  defineProps<{
    message?: string | null
    title?: string
    dismissible?: boolean
  }>(),
  {
    message: null,
    title: 'Terjadi Kesalahan',
    dismissible: true,
  }
)

defineEmits<{
  dismiss: []
}>()
</script>

<style scoped>
.err-fade-enter-active,
.err-fade-leave-active {
  transition: opacity 0.16s ease, transform 0.16s ease;
}
.err-fade-enter-from,
.err-fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
