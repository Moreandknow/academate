<template>
  <Teleport to="body">
    <div class="fixed bottom-20 md:bottom-5 right-4 z-[70] flex flex-col gap-2 max-w-sm w-[calc(100%-2rem)] pointer-events-none">
      <TransitionGroup name="toast">
        <div
          v-for="t in toasts"
          :key="t.id"
          :class="[
            'pointer-events-auto flex items-start gap-2.5 rounded-xl px-4 py-3 text-xs font-medium shadow-dc-card border backdrop-blur-xl',
            t.type === 'success'
              ? 'bg-[#122620]/95 border-dc-mint/45 text-emerald-100'
              : t.type === 'error'
                ? 'bg-[#2a1518]/95 border-dc-danger/45 text-red-100'
                : 'bg-dc-surface/95 border-dc-primary/45 text-dc-body',
          ]"
        >
          <CheckCircle2 v-if="t.type === 'success'" class="h-4 w-4 shrink-0 text-dc-mint mt-0.5" />
          <AlertCircle v-else-if="t.type === 'error'" class="h-4 w-4 shrink-0 text-dc-danger mt-0.5" />
          <Info v-else class="h-4 w-4 shrink-0 text-dc-cyan mt-0.5" />
          <span class="flex-1 leading-relaxed">{{ t.text }}</span>
          <button type="button" class="text-white/60 hover:text-white" @click="dismiss(t.id)">
            <X class="h-3.5 w-3.5" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-vue-next'

const { toasts, dismiss } = useToast()
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.2s ease;
}
.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(10px);
}
</style>
