<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'
import Button from '@/components/ui/Button.vue'
</script>

<template>
  <div
    class="relative min-h-screen overflow-hidden bg-canvas bg-dots flex items-center justify-center px-4 py-12"
  >
    <div
      class="pointer-events-none absolute -top-24 -left-24 w-80 h-80 rounded-full bg-navy-300/30 blur-3xl"
      aria-hidden="true"
    />
    <div
      class="pointer-events-none absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-acid-300/30 blur-3xl"
      aria-hidden="true"
    />

    <div class="section-reveal relative w-full max-w-lg text-center space-y-4">
      <p class="eyebrow inline-flex items-center gap-2 text-navy-500">
        <span class="w-1.5 h-1.5 rounded-full bg-acid-400" aria-hidden="true" />
        Error 404
      </p>
      <p
        class="font-display text-[7rem] sm:text-[9rem] leading-none font-extrabold tracking-[-0.06em] select-none"
        aria-hidden="true"
      >
        <span
          class="bg-gradient-to-br from-navy-950 via-navy-700 to-navy-400 bg-clip-text text-transparent"
        >
          404
        </span>
        <span class="text-acid-400">.</span>
      </p>
      <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-950">
        Página no encontrada
      </h1>
      <p class="text-sm text-ink-500 leading-relaxed max-w-md mx-auto">
        La ruta que intentas visitar no existe o fue movida dentro de la plataforma.
      </p>
      <div class="pt-3 flex justify-center">
        <RouterLink to="/">
          <Button>
            <ArrowLeft class="w-4 h-4" aria-hidden="true" />
            Volver al inicio
          </Button>
        </RouterLink>
      </div>
    </div>
  </div>
</template>
