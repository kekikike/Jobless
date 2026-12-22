<script setup lang="ts">
import { onMounted, ref, type Component } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  Briefcase,
  Building2,
  CheckCircle2,
  Circle,
  KanbanSquare,
  Laptop,
  MapPin,
  Target,
  TrendingUp,
  User,
  Wifi,
} from 'lucide-vue-next'
import type { DashboardResumen, ModalidadOferta } from '@/types/models'
import { useAuthStore } from '@/stores/auth'
import { usePerfilStore } from '@/stores/perfil'
import { obtenerDashboard } from '@/services/dashboardService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { toneTile, type Tone } from '@/utils/tones'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import StatCard from '@/components/ui/StatCard.vue'
import ProgressBar from '@/components/ui/ProgressBar.vue'
import ProgressRing from '@/components/ui/ProgressRing.vue'
import AnimatedNumber from '@/components/ui/AnimatedNumber.vue'
import TecnologiaLogo from '@/components/tecnologias/TecnologiaLogo.vue'

const authStore = useAuthStore()
const perfilStore = usePerfilStore()
const { showError } = useToast()

const dashboard = ref<DashboardResumen | null>(null)
const cargandoDashboard = ref(false)

const etiquetasModalidad: Record<ModalidadOferta, string> = {
  remoto: 'Remoto',
  hibrido: 'Híbrido',
  local: 'Local',
  freelance: 'Freelance',
}

const metaModalidad: Record<ModalidadOferta, { icon: Component; tone: Tone }> = {
  remoto: { icon: Wifi, tone: 'success' },
  hibrido: { icon: Building2, tone: 'navy' },
  local: { icon: MapPin, tone: 'warning' },
  freelance: { icon: Laptop, tone: 'violet' },
}

onMounted(async () => {
  cargandoDashboard.value = true
  try {
    const [, resumen] = await Promise.all([perfilStore.cargarPerfil(), obtenerDashboard()])
    dashboard.value = resumen
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar el resumen del dashboard.'))
  } finally {
    cargandoDashboard.value = false
  }
})
</script>

<template>
  <div class="space-y-6">
    <section
      class="section-reveal relative overflow-hidden rounded-[var(--radius-xl)] bg-navy-950 bg-grid text-white p-6 sm:p-8 lg:p-10"
    >
      <div
        class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-navy-500/30 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute -bottom-24 right-28 w-56 h-56 rounded-full bg-acid-400/15 blur-3xl"
        aria-hidden="true"
      />
      <div class="relative flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="max-w-2xl space-y-3">
          <p class="eyebrow flex items-center gap-2 text-acid-300">
            <span class="w-1.5 h-1.5 rounded-full bg-acid-300 pulse-dot" aria-hidden="true" />
            Panel de control
          </p>
          <h1
            class="font-display text-3xl sm:text-4xl lg:text-[2.75rem] font-extrabold leading-[1.05] text-white"
          >
            Hola, {{ authStore.usuario?.nombre }}<span class="text-acid-300">.</span>
          </h1>
          <p class="text-sm sm:text-[15px] text-navy-100/80 leading-relaxed max-w-xl">
            Panel de inteligencia del mercado laboral tech, demanda de stacks y avance de tus
            postulaciones.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <RouterLink to="/ofertas">
            <Button variant="secondary" size="sm">
              <Briefcase class="w-4 h-4" aria-hidden="true" />
              Explorar ofertas
            </Button>
          </RouterLink>
          <RouterLink to="/kanban">
            <Button variant="accent" size="sm">
              <KanbanSquare class="w-4 h-4" aria-hidden="true" />
              Mi Kanban
              <ArrowRight class="w-4 h-4" aria-hidden="true" />
            </Button>
          </RouterLink>
        </div>
      </div>
    </section>

    <!-- KPIs principales -->
    <section v-if="dashboard" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <StatCard
        label="Ofertas vigentes"
        :value="dashboard.mercado.total_ofertas_vigentes"
        :icon="Briefcase"
        tone="navy"
        hint="Vacantes activas en el mercado"
      />
      <StatCard
        label="Mis postulaciones"
        :value="dashboard.personal.total_postulaciones"
        :icon="KanbanSquare"
        tone="violet"
        hint="Registradas en tu tablero"
        :delay="60"
      />
      <StatCard
        label="En proceso activo"
        :value="dashboard.personal.en_proceso"
        :icon="Target"
        tone="warning"
        hint="Siguen en juego"
        :delay="120"
      />
      <StatCard
        label="Tasa de entrevista"
        :value="dashboard.personal.tasa_entrevista"
        :icon="TrendingUp"
        tone="success"
        suffix="%"
        hint="Postulaciones que llegan a entrevista"
        :delay="180"
      />
    </section>
    <section v-else-if="cargandoDashboard" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div
        v-for="i in 4"
        :key="i"
        class="bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-card)] p-5"
      >
        <Skeleton :lines="2" height-class="h-5" />
      </div>
    </section>

    <!-- Gráficos del mercado: Stacks más demandados y Modalidades -->
    <div v-if="cargandoDashboard && !dashboard" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <Card class="lg:col-span-2"><Skeleton :lines="5" /></Card>
      <Card><Skeleton :lines="4" /></Card>
    </div>

    <div v-else-if="dashboard" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <Card
        class="lg:col-span-2"
        eyebrow="Mercado"
        title="Ranking de tecnologías más demandadas"
        description="Consolidado en tiempo real desde las ofertas laborales vigentes."
      >
        <div
          v-if="dashboard.mercado.top_tecnologias.length === 0"
          class="text-sm text-ink-500 py-4"
        >
          Aún no hay suficientes tecnologías clasificadas.
        </div>

        <ul v-else class="space-y-4">
          <li v-for="(tech, index) in dashboard.mercado.top_tecnologias" :key="tech.id_habilidad">
            <div class="flex items-center gap-2 sm:gap-3">
              <span
                :class="[
                  'inline-flex items-center justify-center w-6 h-6 sm:w-7 sm:h-7 rounded-[var(--radius-sm)] font-mono text-[10px] sm:text-[11px] font-bold shrink-0',
                  index === 0
                    ? 'bg-acid-300 text-navy-950'
                    : index < 3
                      ? 'bg-navy-100 text-navy-800'
                      : 'bg-surface-muted text-ink-500',
                ]"
                aria-hidden="true"
              >
                {{ String(index + 1).padStart(2, '0') }}
              </span>
              <TecnologiaLogo :nombre="tech.nombre" :tipo="tech.tipo" />
              <div class="min-w-0 flex-1 space-y-1.5">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                  <span class="min-w-[5.5rem] flex-1 truncate font-semibold text-navy-950">
                    {{ tech.nombre }}
                  </span>
                  <span class="ml-auto text-ink-500 tabular-nums shrink-0">
                    {{ tech.total_ofertas }}
                    {{ tech.total_ofertas === 1 ? 'oferta' : 'ofertas' }} ·
                    <span class="font-semibold text-navy-800">{{ tech.porcentaje }}%</span>
                  </span>
                </div>
                <ProgressBar
                  :value="Math.max(tech.porcentaje, 4)"
                  :tone="index === 0 ? 'acid' : 'navy'"
                  :delay="index * 70"
                  :label="`Demanda de ${tech.nombre}`"
                />
              </div>
            </div>
          </li>
        </ul>
      </Card>

      <Card
        eyebrow="Modalidades"
        title="Distribución por modalidad"
        description="Proporción de vacantes remotas, híbridas, locales y freelance."
      >
        <div class="space-y-4">
          <div
            v-for="(mod, index) in dashboard.mercado.modalidades"
            :key="mod.modalidad"
            class="space-y-1.5"
          >
            <div class="flex items-center gap-3">
              <span
                :class="[
                  'inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] shrink-0',
                  toneTile[metaModalidad[mod.modalidad]?.tone ?? 'navy'],
                ]"
                aria-hidden="true"
              >
                <component :is="metaModalidad[mod.modalidad]?.icon ?? Building2" class="w-4 h-4" />
              </span>
              <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-sm font-semibold text-navy-950">
                    {{ etiquetasModalidad[mod.modalidad] ?? mod.modalidad }}
                  </span>
                  <Badge
                    :variant="metaModalidad[mod.modalidad]?.tone ?? 'navy'"
                    class="tabular-nums"
                  >
                    {{ mod.porcentaje }}%
                  </Badge>
                </div>
                <div class="mt-2">
                  <ProgressBar
                    :value="mod.porcentaje"
                    :tone="metaModalidad[mod.modalidad]?.tone ?? 'navy'"
                    size="xs"
                    :delay="index * 90"
                    :label="`Porcentaje de vacantes ${etiquetasModalidad[mod.modalidad]}`"
                  />
                </div>
              </div>
            </div>
            <p class="pl-12 text-[11px] text-ink-500 tabular-nums">
              {{ mod.total }} {{ mod.total === 1 ? 'vacante' : 'vacantes' }}
            </p>
          </div>
        </div>
      </Card>
    </div>

    <!-- Completitud del perfil profesional -->
    <Card
      eyebrow="Tu perfil"
      title="Completitud del perfil profesional"
      description="Un perfil completo mejora la precisión del análisis de afinidad con IA."
    >
      <template #actions>
        <RouterLink to="/perfil">
          <Button variant="secondary" size="sm">
            <User class="w-3.5 h-3.5" aria-hidden="true" />
            Editar perfil
          </Button>
        </RouterLink>
      </template>

      <div class="flex flex-col md:flex-row md:items-center gap-6">
        <div class="flex items-center gap-4 shrink-0">
          <ProgressRing
            :value="perfilStore.porcentajeCompletitud"
            :size="96"
            :stroke="9"
            :tone="perfilStore.porcentajeCompletitud === 100 ? 'success' : 'navy'"
            label="Completitud del perfil"
          >
            <AnimatedNumber
              :value="perfilStore.porcentajeCompletitud"
              suffix="%"
              class="font-display text-xl font-extrabold text-navy-950"
            />
          </ProgressRing>
          <div class="space-y-1">
            <p class="font-display text-base font-bold text-navy-950 leading-snug">
              {{
                perfilStore.porcentajeCompletitud === 100
                  ? '¡Perfil completo!'
                  : 'Sigue completando tu perfil'
              }}
            </p>
            <p class="text-xs text-ink-500 tabular-nums">
              {{ perfilStore.criteriosCompletitud.filter((c) => c.completo).length }} de
              {{ perfilStore.criteriosCompletitud.length }} criterios cumplidos
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-1">
          <div
            v-for="criterio in perfilStore.criteriosCompletitud"
            :key="criterio.clave"
            :class="[
              'flex items-center gap-2.5 px-3.5 py-3 rounded-[var(--radius-md)] border text-xs transition-colors',
              criterio.completo
                ? 'border-success-border bg-success-bg/50 text-navy-900 font-medium'
                : 'border-border bg-surface-muted/40 text-ink-500',
            ]"
          >
            <CheckCircle2
              v-if="criterio.completo"
              class="w-4 h-4 text-success-text shrink-0"
              aria-hidden="true"
            />
            <Circle v-else class="w-4 h-4 text-ink-400 shrink-0" aria-hidden="true" />
            <span>{{ criterio.etiqueta }}</span>
          </div>
        </div>
      </div>
    </Card>
  </div>
</template>
