<script setup lang="ts">
interface Props {
  title?: string
  description?: string
  noPadding?: boolean
}

withDefaults(defineProps<Props>(), {
  title: undefined,
  description: undefined,
  noPadding: false,
})
</script>

<template>
  <section
    class="bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-card)]"
  >
    <header
      v-if="title || $slots.header || $slots.actions"
      class="flex flex-wrap items-start justify-between gap-4 px-5 py-4 border-b border-border sm:px-6"
    >
      <slot name="header">
        <div class="space-y-0.5">
          <h2 v-if="title" class="text-base font-semibold text-ink-900 tracking-[-0.01em]">
            {{ title }}
          </h2>
          <p v-if="description" class="text-sm text-ink-500">
            {{ description }}
          </p>
        </div>
      </slot>
      <div v-if="$slots.actions" class="shrink-0">
        <slot name="actions" />
      </div>
    </header>
    <div :class="noPadding ? '' : 'p-5 sm:p-6'">
      <slot />
    </div>
  </section>
</template>
