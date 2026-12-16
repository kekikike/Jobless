<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { Briefcase } from 'lucide-vue-next'

interface Props {
  variant?: 'light' | 'dark'
  compact?: boolean
}

withDefaults(defineProps<Props>(), {
  variant: 'dark',
  compact: false,
})
</script>

<template>
  <RouterLink
    to="/"
    class="group inline-flex items-center gap-2.5 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300 focus-visible:ring-offset-2 rounded-[var(--radius-sm)]"
  >
    <span
      class="relative inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] bg-gradient-to-br from-navy-800 to-navy-950 text-white shadow-[0_8px_18px_-10px_rgb(12_16_46/0.9)] ring-1 ring-white/10 transition-transform duration-300 group-hover:-rotate-6"
    >
      <Briefcase class="w-4 h-4" aria-hidden="true" />
      <span
        class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-acid-300 ring-2 ring-navy-950"
        aria-hidden="true"
      />
    </span>
    <span
      v-if="!compact"
      :class="[
        'font-display text-lg font-extrabold tracking-[-0.03em] leading-none',
        variant === 'light' ? 'text-navy-950' : 'text-white',
      ]"
    >
      Jobless<span class="text-acid-400">.</span>
    </span>
  </RouterLink>
</template>
