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
    class="flex flex-col items-center justify-center text-center px-6 py-8 border border-dashed border-border-strong rounded-[var(--radius-md)] bg-surface-muted/40"
  >
    <div
      class="flex items-center justify-center w-10 h-10 mb-3 rounded-[var(--radius-md)] bg-surface border border-border text-ink-500"
    >
      <component :is="icon" class="w-5 h-5" aria-hidden="true" />
    </div>
    <p class="text-sm font-semibold text-ink-900">{{ title }}</p>
    <p class="mt-1 max-w-md text-xs text-ink-500 leading-relaxed">{{ description }}</p>
    <div v-if="$slots.action" class="mt-4">
      <slot name="action" />
    </div>
  </div>
</template>
