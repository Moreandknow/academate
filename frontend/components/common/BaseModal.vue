<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="modelValue"
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/70 backdrop-blur-sm md:p-4"
        @click.self="close"
      >
        <div
          :class="[
            'dc-glass w-full max-h-[90vh] overflow-y-auto rounded-t-3xl md:rounded-2xl p-5 md:p-6 transition-all',
            sizeClass,
          ]"
        >
          <!-- Mobile sheet drag indicator -->
          <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-white/20 md:hidden" />

          <div class="flex items-start justify-between gap-4 mb-4">
            <div>
              <h3 class="text-lg font-bold text-white">{{ title }}</h3>
              <p v-if="subtitle" class="text-xs text-dc-fgMuted mt-0.5">{{ subtitle }}</p>
            </div>
            <button
              type="button"
              class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-dc-surface2 border border-dc-border text-dc-fgMuted hover:text-white transition"
              aria-label="Tutup modal"
              @click="close"
            >
              <X class="h-4 w-4" />
            </button>
          </div>

          <slot />
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { X } from 'lucide-vue-next'

const props = withDefaults(
  defineProps<{
    modelValue: boolean
    title: string
    subtitle?: string
    size?: 'sm' | 'md' | 'lg' | 'xl'
  }>(),
  {
    subtitle: '',
    size: 'md',
  }
)

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const sizeClass = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'md:max-w-md'
    case 'lg':
      return 'md:max-w-2xl'
    case 'xl':
      return 'md:max-w-4xl'
    default:
      return 'md:max-w-xl'
  }
})

function close() {
  emit('update:modelValue', false)
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.18s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
