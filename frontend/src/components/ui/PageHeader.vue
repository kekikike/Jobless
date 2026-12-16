<script setup lang="ts">
interface Props {
  title: string
  description?: string
  eyebrow?: string
}

withDefaults(defineProps<Props>(), {
  description: undefined,
  eyebrow: undefined,
})
</script>

<template>
  <header
    class="section-reveal flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between border-b border-border pb-6"
  >
    <div class="space-y-2 max-w-2xl">
      <p v-if="eyebrow" class="eyebrow flex items-center gap-2 text-navy-500">
        <span
          class="inline-block w-1.5 h-1.5 rounded-full bg-acid-400 shadow-[0_0_0_4px_rgb(201_241_95/0.3)]"
          aria-hidden="true"
        />
        {{ eyebrow }}
      </p>
      <h1
        class="font-display text-[1.75rem] sm:text-[2.1rem] font-extrabold text-navy-950 leading-[1.1]"
      >
        {{ title }}
      </h1>
      <p v-if="description" class="text-sm sm:text-[15px] text-ink-500 leading-relaxed">
        {{ description }}
      </p>
    </div>
    <div v-if="$slots.default" class="flex flex-wrap items-center gap-2 shrink-0">
      <slot />
    </div>
  </header>
</template>
