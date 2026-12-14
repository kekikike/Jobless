<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  BarChart3,
  Briefcase,
  CheckCircle2,
  Circle,
  KanbanSquare,
  TrendingUp,
  User,
} from 'lucide-vue-next'
import type { DashboardResumen, ModalidadOferta } from '@/types/models'
import { useAuthStore } from '@/stores/auth'
import { usePerfilStore } from '@/stores/perfil'
import { obtenerDashboard } from '@/services/dashboardService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import AppLayout from '@/layouts/AppLayout.vue'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Skeleton from '@/components/ui/Skeleton.vue'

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

onMounted(async () => {
  cargandoDashboard.value = true
  try {
    const [, resumen] = await Promise.all([
      perfilStore.cargarPerfil(),
      obtenerDashboard(),
    ])
    dashboard.value = resumen
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar el resumen del dashboard.'))
  } finally {
    cargandoDashboard.value = false
  }
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <section class="section-reveal flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
          <h1 class="text-2xl font-semibold text-navy-900 tracking-[-0.02em]">
            Hola, {{ authStore.usuario?.nombre }}
          </h1>
          <p class="text-sm text-ink-500 max-w-2xl">
            Panel de inteligencia del mercado laboral tech, demanda de stacks y avance de tus postulaciones.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <RouterLink to="/ofertas">
            <Button variant="secondary" size="sm">
              <Briefcase class="w-4 h-4" />
              Explorar ofertas
            </Button>
          </RouterLink>
          <RouterLink to="/kanban">
            <Button size="sm">
              <KanbanSquare class="w-4 h-4" />
              Mi Kanban
              <ArrowRight class="w-4 h-4" />
            </Button>
          </RouterLink>
        </div>
      </section>

      <!-- KPIs principales (RF-24) -->
      <section v-if="dashboard" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <Card>
          <p class="text-xs text-ink-500 font-medium">Ofertas vigentes</p>
          <p class="mt-1 text-2xl font-semibold text-navy-900 tabular-nums">
            {{ dashboard.mercado.total_ofertas_vigentes }}
          </p>
        </Card>
        <Card>
          <p class="text-xs text-ink-500 font-medium">Mis postulaciones</p>
          <p class="mt-1 text-2xl font-semibold text-navy-900 tabular-nums">
            {{ dashboard.personal.total_postulaciones }}
          </p>
        </Card>
        <Card>
          <p class="text-xs text-ink-500 font-medium">En proceso activo</p>
          <p class="mt-1 text-2xl font-semibold text-navy-900 tabular-nums">
            {{ dashboard.personal.en_proceso }}
          </p>
        </Card>
        <Card>
          <p class="text-xs text-ink-500 font-medium">Tasa de entrevista</p>
          <p class="mt-1 text-2xl font-semibold text-success-text tabular-nums">
            {{ dashboard.personal.tasa_entrevista }}%
          </p>
        </Card>
      </section>

      <!-- Gráficos del mercado: Stacks más demandados (RF-12, RF-22) y Modalidades (RF-23) -->
      <div v-if="cargandoDashboard && !dashboard" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <Card class="lg:col-span-2"><Skeleton :lines="5" /></Card>
        <Card><Skeleton :lines="4" /></Card>
      </div>

      <div v-else-if="dashboard" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <Card
          class="lg:col-span-2"
          title="Ranking de tecnologías más demandadas (RF-12 / RF-22)"
          description="Consolidado en tiempo real desde las ofertas laborales vigentes."
        >
          <template #actions>
            <BarChart3 class="w-4 h-4 text-navy-800" />
          </template>

          <div v-if="dashboard.mercado.top_tecnologias.length === 0" class="text-sm text-ink-500 py-4">
            Aún no hay suficientes tecnologías clasificadas.
          </div>

          <ul v-else class="space-y-3">
            <li
              v-for="tech in dashboard.mercado.top_tecnologias"
              :key="tech.id_habilidad"
              class="space-y-1"
            >
              <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-ink-900">{{ tech.nombre }}</span>
                <span class="text-ink-500 tabular-nums">
                  {{ tech.total_ofertas }} ofertas ({{ tech.porcentaje }}%)
                </span>
              </div>
              <div class="w-full h-2.5 bg-surface-muted rounded-full overflow-hidden border border-border">
                <div
                  class="h-full bg-navy-800 rounded-full transition-all duration-300"
                  :style="{ width: `${Math.max(tech.porcentaje, 6)}%` }"
                />
              </div>
            </li>
          </ul>
        </Card>

        <Card
          title="Distribución por modalidad (RF-23)"
          description="Proporción de vacantes remotas, híbridas, locales y freelance."
        >
          <template #actions>
            <TrendingUp class="w-4 h-4 text-navy-800" />
          </template>

          <div class="space-y-3">
            <div
              v-for="mod in dashboard.mercado.modalidades"
              :key="mod.modalidad"
              class="p-3 rounded-[var(--radius-md)] border border-border bg-surface-muted/40 space-y-1.5"
            >
              <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-navy-900">
                  {{ etiquetasModalidad[mod.modalidad] ?? mod.modalidad }}
                </span>
                <Badge variant="navy" class="tabular-nums">{{ mod.porcentaje }}%</Badge>
              </div>
              <div class="w-full h-1.5 bg-surface rounded-full overflow-hidden">
                <div class="h-full bg-navy-700" :style="{ width: `${mod.porcentaje}%` }" />
              </div>
              <p class="text-[11px] text-ink-500 tabular-nums">{{ mod.total }} vacantes</p>
            </div>
          </div>
        </Card>
      </div>

      <!-- Completitud del perfil profesional -->
      <Card
        title="Completitud del perfil profesional"
        description="Un perfil completo mejora la precisión del análisis de afinidad con IA."
      >
        <template #actions>
          <div class="flex items-center gap-2">
            <Badge
              :variant="perfilStore.porcentajeCompletitud === 100 ? 'success' : 'navy'"
              class="tabular-nums"
            >
              {{ perfilStore.porcentajeCompletitud }}%
            </Badge>
            <RouterLink to="/perfil">
              <Button variant="secondary" size="sm">
                <User class="w-3.5 h-3.5" />
                Editar perfil
              </Button>
            </RouterLink>
          </div>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
          <div
            v-for="criterio in perfilStore.criteriosCompletitud"
            :key="criterio.clave"
            class="flex items-center gap-2 px-3 py-2.5 rounded-[var(--radius-md)] border border-border bg-surface-muted/40 text-xs"
          >
            <CheckCircle2 v-if="criterio.completo" class="w-4 h-4 text-success-text shrink-0" />
            <Circle v-else class="w-4 h-4 text-ink-400 shrink-0" />
            <span :class="criterio.completo ? 'text-ink-900 font-medium' : 'text-ink-500'">
              {{ criterio.etiqueta }}
            </span>
          </div>
        </div>
      </Card>
    </div>
  </AppLayout>
</template>
