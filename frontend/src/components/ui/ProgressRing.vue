<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { toneStroke, type Tone } from '@/utils/tones'

interface Props {
  value: number
  size?: number
  stroke?: number
  tone?: Tone
  label?: string
}

const props = withDefaults(defineProps<Props>(), {
  size: 120,
  stroke: 8,
  tone: 'navy',
  label: undefined,
})

const montado = ref(false)
const clamped = computed(() => Math.min(100, Math.max(0, props.value || 0)))
const radio = computed(() => 50 - props.stroke / 2)
const circunferencia = computed(() => 2 * Math.PI * radio.value)
const desplazamiento = computed(
  () => circunferencia.value * (1 - (montado.value ? clamped.value : 0) / 100),
)

onMounted(() => {
  requestAnimationFrame(() => {
    montado.value = true
  })
})
</script>

<template>
  <div
    class="relative inline-flex items-center justify-center shrink-0"
    :style="{ width: `${size}px`, height: `${size}px` }"
    role="progressbar"
    :aria-label="label"
    :aria-valuenow="Math.round(clamped)"
    aria-valuemin="0"
    aria-valuemax="100"
  >
    <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
      <circle cx="50" cy="50" :r="radio" fill="none" stroke-width="8" class="stroke-navy-100" />
      <circle
        cx="50"
        cy="50"
        :r="radio"
        fill="none"
        :stroke-width="stroke"
        stroke-linecap="round"
        :stroke-dasharray="circunferencia"
        :stroke-dashoffset="desplazamiento"
        :class="[
          toneStroke[tone],
          'transition-[stroke-dashoffset] duration-[1100ms] ease-[var(--ease-standard)]',
        ]"
      />
    </svg>
    <div class="absolute inset-0 flex flex-col items-center justify-center">
      <slot />
    </div>
  </div>
</template>
