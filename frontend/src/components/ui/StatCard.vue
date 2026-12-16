<script setup lang="ts">
import type { Component } from 'vue'
import { toneTile, type Tone } from '@/utils/tones'
import AnimatedNumber from '@/components/ui/AnimatedNumber.vue'

interface Props {
  label: string
  value: number
  icon: Component
  tone?: Tone
  hint?: string
  prefix?: string
  suffix?: string
  decimals?: number
  delay?: number
}

withDefaults(defineProps<Props>(), {
  tone: 'navy',
  hint: undefined,
  prefix: '',
  suffix: '',
  decimals: 0,
  delay: 0,
})
</script>

<template>
  <article
    class="section-reveal card-lift group relative overflow-hidden bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-card)] p-5 hover:border-navy-200"
    :style="{ animationDelay: `${delay}ms` }"
  >
    <div
      class="absolute -top-8 -right-8 w-24 h-24 rounded-full opacity-[0.08] bg-current pointer-events-none transition-transform duration-500 group-hover:scale-125"
      :class="toneTile[tone]"
      aria-hidden="true"
    />
    <div class="flex items-start justify-between gap-3">
      <p class="text-xs font-semibold text-ink-500 leading-snug">{{ label }}</p>
      <span
        :class="[
          'inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] shrink-0 transition-transform duration-300 group-hover:-rotate-6',
          toneTile[tone],
        ]"
        aria-hidden="true"
      >
        <component :is="icon" class="w-4 h-4" />
      </span>
    </div>
    <p class="mt-3 font-display text-[2rem] leading-none font-extrabold text-navy-950">
      <AnimatedNumber :value="value" :prefix="prefix" :suffix="suffix" :decimals="decimals" />
    </p>
    <p v-if="hint" class="mt-2 text-[11px] text-ink-500 leading-relaxed">{{ hint }}</p>
  </article>
</template>
