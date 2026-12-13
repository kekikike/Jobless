<script setup lang="ts">
import { Briefcase } from 'lucide-vue-next'
</script>

<template>
  <div class="min-h-screen bg-canvas flex flex-col justify-center px-4 py-10 sm:px-6">
    <div class="w-full max-w-md mx-auto">
      <div class="mb-7 text-center">
        <div
          class="inline-flex items-center justify-center w-11 h-11 mb-3 rounded-[var(--radius-md)] bg-navy-900 text-white shadow-[var(--shadow-subtle)]"
        >
          <Briefcase class="w-5 h-5" aria-hidden="true" />
        </div>
        <h1 class="text-xl font-semibold text-navy-900 tracking-[-0.02em]">Jobless</h1>
        <p class="mt-1 text-sm text-ink-500">
          Agregador y Analizador de Mercado Laboral Tech
        </p>
      </div>

      <main
        class="bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-card)] p-6 sm:p-7"
      >
        <slot />
      </main>
    </div>
  </div>
</template>
