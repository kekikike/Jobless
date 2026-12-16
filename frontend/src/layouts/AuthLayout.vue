<script setup lang="ts">
import { Globe, KanbanSquare, Sparkles } from 'lucide-vue-next'
import AppLogo from '@/components/ui/AppLogo.vue'

const caracteristicas = [
  {
    icon: Sparkles,
    titulo: 'Afinidad con IA',
    descripcion: 'Compara tu perfil con cada vacante y descubre tus brechas técnicas.',
  },
  {
    icon: Globe,
    titulo: 'Ingesta automática',
    descripcion: 'Centraliza ofertas de portales tech y extrae habilidades al instante.',
  },
  {
    icon: KanbanSquare,
    titulo: 'Seguimiento Kanban',
    descripcion: 'Organiza tus postulaciones y cartas en un tablero visual.',
  },
]
</script>

<template>
  <div class="min-h-screen bg-canvas lg:grid lg:grid-cols-[1.05fr_1fr]">
    <aside
      class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-navy-950 bg-grid text-white p-12 xl:p-16"
    >
      <div
        class="pointer-events-none absolute -top-28 -right-24 w-[26rem] h-[26rem] rounded-full bg-navy-600/40 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute -bottom-32 -left-24 w-[22rem] h-[22rem] rounded-full bg-acid-400/15 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute top-1/4 right-0 w-60 h-60 xl:w-72 xl:h-72 animate-float"
        aria-hidden="true"
      >
        <span class="absolute inset-0 rounded-full border border-white/[0.07]" />
        <span class="absolute inset-10 rounded-full border border-white/[0.06]" />
        <span class="absolute inset-20 rounded-full border border-dashed border-acid-300/20" />
        <span
          class="absolute left-1/2 top-1/2 h-2 w-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-acid-300/80 shadow-[0_0_18px_4px_rgb(201_241_95/0.35)]"
        />
      </div>

      <div class="relative flex items-center justify-between gap-4">
        <AppLogo />
        <span
          class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 font-mono text-[10px] uppercase tracking-[0.14em] text-navy-100"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-acid-300 pulse-dot" aria-hidden="true" />
          Monitoreo activo
        </span>
      </div>

      <div class="relative max-w-xl space-y-8 py-12">
        <div class="space-y-4">
          <p class="eyebrow flex items-center gap-2 text-acid-300">
            <span class="w-1.5 h-1.5 rounded-full bg-acid-300" aria-hidden="true" />
            Inteligencia de carrera
          </p>
          <h1
            class="font-display text-4xl xl:text-[3.25rem] font-extrabold leading-[1.05] text-white"
          >
            Tu búsqueda laboral,<br />
            con <span class="text-acid-300">datos</span> y no corazonadas.
          </h1>
          <p class="text-[15px] text-navy-100/80 leading-relaxed max-w-lg">
            Jobless reúne vacantes del mercado tech, analiza tu afinidad con IA y da seguimiento a
            cada postulación desde un solo lugar.
          </p>
        </div>

        <ul class="space-y-4">
          <li v-for="item in caracteristicas" :key="item.titulo" class="flex items-start gap-3.5">
            <span
              class="inline-flex items-center justify-center w-10 h-10 rounded-[var(--radius-md)] border border-white/10 bg-white/5 text-acid-300 shrink-0"
              aria-hidden="true"
            >
              <component :is="item.icon" class="w-[18px] h-[18px]" />
            </span>
            <div class="space-y-0.5">
              <p class="text-sm font-semibold text-white">{{ item.titulo }}</p>
              <p class="text-[13px] text-navy-100/70 leading-relaxed">{{ item.descripcion }}</p>
            </div>
          </li>
        </ul>
      </div>

      <p class="relative font-mono text-[11px] text-navy-300/60">
        Jobless · Agregador y Analizador de Mercado Laboral Tech
      </p>
    </aside>

    <div class="relative flex flex-col justify-center px-4 py-10 sm:px-6 lg:px-12 xl:px-20">
      <div class="w-full max-w-md mx-auto">
        <div class="lg:hidden mb-8 flex flex-col items-center gap-2.5 text-center">
          <AppLogo variant="light" />
          <p class="text-xs text-ink-500">Agregador y Analizador de Mercado Laboral Tech</p>
        </div>

        <main
          class="relative overflow-hidden bg-surface border border-border rounded-[var(--radius-xl)] shadow-[var(--shadow-card)] p-6 sm:p-8"
        >
          <div
            class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-navy-900 via-navy-500 to-acid-300"
            aria-hidden="true"
          />
          <slot />
        </main>

        <p class="mt-6 text-center font-mono text-[11px] text-ink-400">
          Jobless · Datos + IA para tu carrera
        </p>
      </div>
    </div>
  </div>
</template>
