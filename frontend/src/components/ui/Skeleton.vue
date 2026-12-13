<script setup lang="ts">
interface Props {
  lines?: number
  heightClass?: string
}

withDefaults(defineProps<Props>(), {
  lines: 3,
  heightClass: 'h-4',
})
</script>

<template>
  <div class="space-y-2.5 animate-pulse" aria-hidden="true">
    <div
      v-for="index in lines"
      :key="index"
      :class="[
        'bg-surface-muted rounded-[var(--radius-sm)]',
        heightClass,
        index === lines && lines > 1 ? 'w-2/3' : 'w-full',
      ]"
    />
  </div>
</template>
