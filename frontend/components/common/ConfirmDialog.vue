<template>
  <Teleport to="body">
    <div
      v-if="state.open"
      class="fixed inset-0 z-[65] flex items-center justify-center bg-black/70 backdrop-blur-sm p-4"
      @click.self="respond(false)"
    >
      <div class="dc-glass w-full max-w-sm rounded-2xl p-6">
        <div class="flex items-start justify-between gap-3 mb-2">
          <h3 class="text-base font-bold text-white">{{ state.title }}</h3>
          <button
            type="button"
            class="flex h-7 w-7 items-center justify-center rounded-lg bg-dc-surface2 text-dc-fgMuted hover:text-white"
            @click="respond(false)"
          >
            <X class="h-4 w-4" />
          </button>
        </div>
        <p class="text-xs text-dc-fgMuted leading-relaxed mb-5">{{ state.message }}</p>
        <div class="grid grid-cols-2 gap-3">
          <button type="button" class="dc-btn-secondary w-full" @click="respond(false)">
            {{ state.cancelText }}
          </button>
          <button
            type="button"
            :class="state.danger ? 'dc-btn-danger w-full' : 'dc-btn-primary w-full'"
            @click="respond(true)"
          >
            {{ state.confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { X } from 'lucide-vue-next'

const { state, respond } = useConfirm()
</script>
