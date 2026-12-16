<script setup lang="ts">
import { computed } from 'vue'
import { useCountUp } from '@/composables/useCountUp'

interface Props {
  value: number
  decimals?: number
  prefix?: string
  suffix?: string
  duration?: number
}

const props = withDefaults(defineProps<Props>(), {
  decimals: 0,
  prefix: '',
  suffix: '',
  duration: 900,
})

const { valor } = useCountUp(() => props.value, props.duration)

const formateado = computed(() =>
  new Intl.NumberFormat('es-BO', {
    minimumFractionDigits: props.decimals,
    maximumFractionDigits: props.decimals,
  }).format(valor.value),
)
</script>

<template>
  <span class="tabular-nums">{{ prefix }}{{ formateado }}{{ suffix }}</span>
</template>
