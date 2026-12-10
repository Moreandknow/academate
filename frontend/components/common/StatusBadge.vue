<template>
  <span
    :class="[
      'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold border whitespace-nowrap',
      variantClass,
    ]"
  >
    <slot />
  </span>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    variant?: 'primary' | 'mint' | 'cyan' | 'violet' | 'amber' | 'danger' | 'neutral'
  }>(),
  { variant: 'neutral' }
)

const variantClass = computed(() => {
  switch (props.variant) {
    case 'primary':
      return 'bg-dc-primary/15 text-dc-primary border-dc-primary/40'
    case 'mint':
      return 'bg-dc-mint/10 text-dc-mint border-dc-mint/35'
    case 'cyan':
      return 'bg-dc-cyan/15 text-dc-cyan border-dc-cyan/40'
    case 'violet':
      return 'bg-dc-violet/15 text-purple-300 border-dc-violet/45'
    case 'amber':
      return 'bg-dc-amber/15 text-dc-amber border-dc-amber/40'
    case 'danger':
      return 'bg-dc-danger/15 text-red-300 border-dc-danger/45'
    default:
      return 'bg-dc-surface2 text-dc-fgMuted border-dc-border'
  }
})
</script>
