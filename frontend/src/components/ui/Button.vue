<script setup lang="ts">
import { computed } from 'vue'
import { Loader2 } from 'lucide-vue-next'

interface Props {
  variant?: 'primary' | 'accent' | 'secondary' | 'ghost' | 'danger'
  size?: 'xs' | 'sm' | 'md' | 'lg'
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
    case 'accent':
      return 'bg-acid-300 text-navy-950 border border-acid-400 shadow-[var(--shadow-glow)] hover:bg-acid-200 hover:-translate-y-0.5'
    case 'secondary':
      return 'bg-surface text-ink-900 border border-border-strong shadow-[var(--shadow-subtle)] hover:bg-navy-50 hover:border-navy-300 hover:text-navy-900 hover:-translate-y-0.5'
    case 'ghost':
      return 'bg-transparent text-ink-700 border border-transparent hover:bg-surface-muted hover:text-navy-900'
    case 'danger':
      return 'bg-danger-text text-white border border-danger-text shadow-[0_10px_22px_-14px_rgb(179_38_58/0.9)] hover:bg-[#9a1f31] hover:-translate-y-0.5'
    case 'primary':
    default:
      return 'bg-navy-900 text-white border border-navy-900 shadow-[0_12px_24px_-14px_rgb(23_29_74/0.9)] hover:bg-navy-800 hover:border-navy-800 hover:-translate-y-0.5'
  }
})

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'xs':
      return 'h-7 px-2.5 text-[11px] gap-1 rounded-[var(--radius-sm)]'
    case 'sm':
      return 'h-9 px-3.5 text-xs gap-1.5'
    case 'lg':
      return 'h-12 px-6 text-[15px] gap-2'
    case 'md':
    default:
      return 'h-11 px-5 text-sm gap-2'
  }
})

const tieneBrillo = computed(
  () => props.variant === 'primary' || props.variant === 'accent' || props.variant === 'danger',
)
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :aria-busy="loading"
    :class="[
      'group relative inline-flex items-center justify-center overflow-hidden font-semibold rounded-[var(--radius-md)] transition-all duration-200 ease-[var(--ease-standard)] cursor-pointer select-none active:scale-[0.97] disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100 disabled:hover:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy-500 focus-visible:ring-offset-2',
      variantClasses,
      sizeClasses,
      block ? 'w-full' : '',
    ]"
  >
    <span
      v-if="tieneBrillo && !loading"
      class="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full"
      aria-hidden="true"
    />
    <Loader2 v-if="loading" class="relative w-4 h-4 animate-spin shrink-0" aria-hidden="true" />
    <slot />
  </button>
</template>
