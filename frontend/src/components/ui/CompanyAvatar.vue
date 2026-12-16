<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  name: string
  size?: 'sm' | 'md'
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md',
})

const paletas = [
  'from-navy-600 to-navy-400',
  'from-violet-600 to-fuchsia-400',
  'from-emerald-600 to-teal-400',
  'from-amber-500 to-orange-400',
  'from-rose-500 to-pink-400',
  'from-sky-600 to-cyan-400',
]

const iniciales = computed(() => {
  const partes = (props.name || '?').trim().split(/\s+/).filter(Boolean)
  if (partes.length === 0) return '?'
  const primera = partes[0]?.charAt(0) ?? ''
  const segunda = partes.length > 1 ? (partes[1]?.charAt(0) ?? '') : (partes[0]?.charAt(1) ?? '')
  return (primera + segunda).toUpperCase()
})

const paleta = computed(() => {
  const texto = props.name || 'jobless'
  let hash = 0
  for (let i = 0; i < texto.length; i++) {
    hash = (hash * 31 + texto.charCodeAt(i)) >>> 0
  }
  return paletas[hash % paletas.length]
})
</script>

<template>
  <span
    :class="[
      'inline-flex items-center justify-center rounded-[var(--radius-md)] bg-gradient-to-br text-white font-display font-bold shrink-0 ring-1 ring-white/20 shadow-[var(--shadow-subtle)]',
      size === 'sm' ? 'w-8 h-8 text-[11px]' : 'w-11 h-11 text-sm',
      paleta,
    ]"
    aria-hidden="true"
  >
    {{ iniciales }}
  </span>
</template>
