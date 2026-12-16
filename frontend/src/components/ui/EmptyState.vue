<script setup lang="ts">
import type { Component } from 'vue'
import { Inbox } from 'lucide-vue-next'

interface Props {
  title: string
  description: string
  icon?: Component
}

withDefaults(defineProps<Props>(), {
  icon: () => Inbox,
})
</script>

<template>
  <div
    class="relative overflow-hidden flex flex-col items-center justify-center text-center px-6 py-10 border border-dashed border-border-strong rounded-[var(--radius-lg)] bg-gradient-to-b from-surface to-surface-muted/50"
  >
    <div
      class="absolute -top-10 -right-10 w-32 h-32 rounded-full bg-acid-200/30 blur-2xl pointer-events-none"
      aria-hidden="true"
    />
    <div
      class="relative flex items-center justify-center w-12 h-12 mb-4 rounded-[var(--radius-md)] bg-surface border border-border shadow-[var(--shadow-card)] text-navy-700 transition-transform duration-300 group-hover:-rotate-6"
    >
      <component :is="icon" class="w-5 h-5" aria-hidden="true" />
      <span
        class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-acid-300 border-2 border-surface"
        aria-hidden="true"
      />
    </div>
    <p class="font-display text-[15px] font-bold text-navy-950">{{ title }}</p>
    <p class="mt-1.5 max-w-md text-xs text-ink-500 leading-relaxed">{{ description }}</p>
    <div v-if="$slots.action" class="mt-5">
      <slot name="action" />
    </div>
  </div>
</template>
