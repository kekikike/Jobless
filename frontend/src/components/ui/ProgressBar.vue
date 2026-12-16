<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { toneBar, type Tone } from '@/utils/tones'

interface Props {
  value: number
  tone?: Tone
  size?: 'xs' | 'sm' | 'md'
  delay?: number
  label?: string
}

const props = withDefaults(defineProps<Props>(), {
  tone: 'navy',
  size: 'sm',
  delay: 0,
  label: undefined,
})

const montado = ref(false)
const clamped = computed(() => Math.min(100, Math.max(0, props.value || 0)))

const sizeClasses: Record<'xs' | 'sm' | 'md', string> = {
  xs: 'h-1.5',
  sm: 'h-2.5',
  md: 'h-3.5',
}

onMounted(() => {
  requestAnimationFrame(() => {
    montado.value = true
  })
})
</script>

<template>
  <div
    class="w-full rounded-full bg-navy-100/80 overflow-hidden"
    :class="sizeClasses[size]"
    role="progressbar"
    :aria-label="label"
    :aria-valuenow="Math.round(clamped)"
    aria-valuemin="0"
    aria-valuemax="100"
  >
    <div
      class="h-full rounded-full transition-[width] duration-[900ms] ease-[var(--ease-standard)]"
      :class="toneBar[tone]"
      :style="{
        width: montado ? `${clamped}%` : '0%',
        transitionDelay: `${delay}ms`,
      }"
    />
  </div>
</template>
