<script setup lang="ts">
import { computed } from 'vue'
import { toneBadge, type Tone } from '@/utils/tones'

interface Props {
  variant?: Tone
  dot?: boolean
  pulse?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'neutral',
  dot: false,
  pulse: false,
})

const variantClasses = computed(() => toneBadge[props.variant] ?? toneBadge.neutral)
</script>

<template>
  <span
    :class="[
      'inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-semibold leading-5 rounded-full border whitespace-nowrap',
      variantClasses,
    ]"
  >
    <span
      v-if="dot"
      :class="['w-1.5 h-1.5 rounded-full bg-current shrink-0', pulse ? 'pulse-dot' : '']"
      aria-hidden="true"
    />
    <slot />
  </span>
</template>
