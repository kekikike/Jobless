<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  variant?: 'neutral' | 'navy' | 'success' | 'danger' | 'warning'
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'neutral',
})

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'navy':
      return 'bg-navy-50 text-navy-900 border-navy-100'
    case 'success':
      return 'bg-success-bg text-success-text border-success-border'
    case 'danger':
      return 'bg-danger-bg text-danger-text border-danger-border'
    case 'warning':
      return 'bg-warning-bg text-warning-text border-warning-border'
    case 'neutral':
    default:
      return 'bg-surface-muted text-ink-700 border-border'
  }
})
</script>

<template>
  <span
    :class="[
      'inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-[var(--radius-sm)] border',
      variantClasses,
    ]"
  >
    <slot />
  </span>
</template>
