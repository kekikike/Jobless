<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'
import Button from '@/components/ui/Button.vue'
</script>

<template>
  <div class="min-h-screen bg-canvas flex items-center justify-center px-4">
    <div
      class="max-w-md w-full bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-card)] p-8 text-center space-y-4"
    >
      <p class="text-xs font-semibold uppercase tracking-widest text-ink-500 tabular-nums">
        Error 404
      </p>
      <h1 class="text-2xl font-semibold text-navy-900">Página no encontrada</h1>
      <p class="text-sm text-ink-500 leading-relaxed">
        La ruta que intentas visitar no existe o fue movida dentro de la plataforma.
      </p>
      <div class="pt-2">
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
