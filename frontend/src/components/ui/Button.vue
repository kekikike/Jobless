<script setup lang="ts">
import { computed } from 'vue'
import { Loader2 } from 'lucide-vue-next'

interface Props {
  variant?: 'primary' | 'secondary' | 'ghost' | 'danger'
  size?: 'sm' | 'md'
  type?: 'button' | 'submit' | 'reset'
  loading?: boolean
  disabled?: boolean
  block?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  size: 'md',
  type: 'button',
  loading: false,
  disabled: false,
  block: false,
})

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'secondary':
      return 'bg-surface text-ink-900 border border-border-strong hover:bg-surface-muted active:bg-border/60'
    case 'ghost':
      return 'bg-transparent text-ink-700 border border-transparent hover:bg-surface-muted hover:text-ink-900'
    case 'danger':
      return 'bg-danger-text text-white border border-danger-text hover:opacity-90 active:opacity-85'
    case 'primary':
    default:
      return 'bg-navy-900 text-white border border-navy-900 hover:bg-navy-800 active:bg-navy-950'
  }
})

const sizeClasses = computed(() => {
  return props.size === 'sm' ? 'h-8 px-3 text-xs gap-1.5' : 'h-10 px-4 text-sm gap-2'
})
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :aria-busy="loading"
    :class="[
      'inline-flex items-center justify-center font-medium rounded-[var(--radius-md)] transition-all duration-[var(--duration-fast)] ease-[var(--ease-standard)] cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed select-none',
      variantClasses,
      sizeClasses,
      block ? 'w-full' : '',
    ]"
  >
    <Loader2 v-if="loading" class="w-4 h-4 animate-spin shrink-0" aria-hidden="true" />
    <slot />
  </button>
</template>
