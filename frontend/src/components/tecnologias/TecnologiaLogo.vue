<script setup lang="ts">
import { computed } from 'vue'
import { obtenerIconoTecnologia, obtenerLogoTecnologia } from '@/utils/tecnologiaLogos'

const props = withDefaults(
  defineProps<{
    nombre: string
    tipo?: string
    size?: 'xs' | 'sm' | 'md'
  }>(),
  {
    tipo: 'otro',
    size: 'md',
  },
)

const clasesTamano: Record<'xs' | 'sm' | 'md', { contenedor: string; imagen: string; icono: string }> = {
  xs: {
    contenedor: 'h-5 w-5 rounded-[4px]',
    imagen: 'h-3.5 w-3.5',
    icono: 'h-3 w-3',
  },
  sm: {
    contenedor: 'h-6 w-6 rounded-[5px]',
    imagen: 'h-4 w-4',
    icono: 'h-3.5 w-3.5',
  },
  md: {
    contenedor: 'h-7 w-7 rounded-[var(--radius-sm)] sm:h-8 sm:w-8',
    imagen: 'h-[18px] w-[18px] sm:h-5 sm:w-5',
    icono: 'h-3.5 w-3.5 sm:h-4 sm:w-4',
  },
}

const tonosPorTipo: Record<string, string> = {
  lenguaje: 'border-navy-200/70 bg-navy-50 text-navy-700',
  framework: 'border-violet-200/70 bg-violet-50 text-violet-700',
  base_de_datos: 'border-success-border/70 bg-success-bg text-success-text',
  cloud: 'border-navy-200/70 bg-navy-50 text-navy-700',
  herramienta: 'border-warning-border/70 bg-warning-bg text-warning-text',
  otro: 'border-border bg-surface-muted text-ink-600',
}

const logo = computed(() => obtenerLogoTecnologia(props.nombre))
const iconoGenerico = computed(() => obtenerIconoTecnologia(props.nombre, props.tipo))
const tono = computed(() => tonosPorTipo[props.tipo] ?? tonosPorTipo.otro)
const tamano = computed(() => clasesTamano[props.size])
</script>

<template>
  <span
    class="inline-flex shrink-0 items-center justify-center border shadow-[0_1px_2px_rgb(15_23_42/0.06)]"
    :class="[tamano.contenedor, logo ? 'border-border/80 bg-white' : tono]"
    aria-hidden="true"
  >
    <img
      v-if="logo"
      :src="logo"
      alt=""
      class="object-contain"
      :class="tamano.imagen"
      draggable="false"
      loading="lazy"
      decoding="async"
    />
    <component :is="iconoGenerico" v-else :class="tamano.icono" />
  </span>
</template>
