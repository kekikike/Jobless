<script setup lang="ts">
interface Props {
  title?: string
  description?: string
  eyebrow?: string
  noPadding?: boolean
  interactive?: boolean
}

withDefaults(defineProps<Props>(), {
  title: undefined,
  description: undefined,
  eyebrow: undefined,
  noPadding: false,
  interactive: false,
})
</script>

<template>
  <section
    :class="[
      'relative bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-card)]',
      interactive ? 'card-lift hover:border-navy-200' : '',
    ]"
  >
    <header
      v-if="title || eyebrow || $slots.header || $slots.actions"
      class="flex flex-wrap items-start justify-between gap-4 px-5 py-4 border-b border-border sm:px-6 sm:py-5"
    >
      <slot name="header">
        <div class="space-y-1 min-w-0">
          <p v-if="eyebrow" class="eyebrow text-navy-500">{{ eyebrow }}</p>
          <h2
            v-if="title"
            class="font-display text-[17px] font-bold text-navy-950 leading-snug tracking-[-0.02em]"
          >
            {{ title }}
          </h2>
          <p v-if="description" class="text-sm text-ink-500 leading-relaxed">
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
