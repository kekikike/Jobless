<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, CheckCircle2, Circle, MapPin, User } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { usePerfilStore } from '@/stores/perfil'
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

onMounted(async () => {
  try {
    await perfilStore.cargarPerfil()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar el resumen de tu perfil.'))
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
            Mantén actualizado tu perfil profesional para evaluar afinidad con vacantes tech en los próximos módulos.
          </p>
        </div>
        <RouterLink to="/perfil" class="shrink-0">
          <Button>
            <User class="w-4 h-4" aria-hidden="true" />
            Gestionar perfil
            <ArrowRight class="w-4 h-4" aria-hidden="true" />
          </Button>
        </RouterLink>
      </section>

      <div v-if="perfilStore.loading && !perfilStore.perfil" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <Card class="lg:col-span-2">
          <Skeleton :lines="5" />
        </Card>
        <Card>
          <Skeleton :lines="4" />
        </Card>
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <Card
          class="lg:col-span-2 section-reveal"
          style="animation-delay: 40ms"
          title="Completitud del perfil profesional"
          description="Completa las cinco secciones clave para obtener un análisis preciso de habilidades."
        >
          <template #actions>
            <Badge
              :variant="perfilStore.porcentajeCompletitud === 100 ? 'success' : 'navy'"
              class="tabular-nums"
            >
              {{ perfilStore.porcentajeCompletitud }}% completado
            </Badge>
          </template>

          <div class="space-y-5">
            <div class="space-y-2">
              <div
                class="w-full h-2.5 bg-surface-muted rounded-full overflow-hidden border border-border"
                role="progressbar"
                :aria-valuenow="perfilStore.porcentajeCompletitud"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-label="Porcentaje de completitud del perfil"
              >
                <div
                  class="h-full bg-navy-800 transition-all duration-[var(--duration-normal)] ease-[var(--ease-standard)]"
                  :style="{ width: `${perfilStore.porcentajeCompletitud}%` }"
                />
              </div>
            </div>

            <ul class="divide-y divide-border border border-border rounded-[var(--radius-md)]">
              <li
                v-for="criterio in perfilStore.criteriosCompletitud"
                :key="criterio.clave"
                class="flex items-center justify-between gap-3 px-4 py-3 bg-surface first:rounded-t-[var(--radius-md)] last:rounded-b-[var(--radius-md)]"
              >
                <div class="flex items-center gap-3">
                  <CheckCircle2
                    v-if="criterio.completo"
                    class="w-4 h-4 text-success-text shrink-0"
                    aria-hidden="true"
                  />
                  <Circle
                    v-else
                    class="w-4 h-4 text-ink-400 shrink-0"
                    aria-hidden="true"
                  />
                  <span
                    :class="[
                      'text-sm',
                      criterio.completo ? 'text-ink-900 font-medium' : 'text-ink-500',
                    ]"
                  >
                    {{ criterio.etiqueta }}
                  </span>
                </div>
                <Badge :variant="criterio.completo ? 'success' : 'neutral'">
                  {{ criterio.completo ? 'Listo' : 'Pendiente' }}
                </Badge>
              </li>
            </ul>
          </div>
        </Card>

        <Card
          class="section-reveal"
          style="animation-delay: 90ms"
          title="Resumen actual"
          description="Vista rápida de tu cuenta."
        >
          <dl class="space-y-4 text-sm">
            <div>
              <dt class="text-xs font-medium text-ink-500 uppercase tracking-wide">Titular</dt>
              <dd class="mt-1 text-ink-900 font-medium">
                {{ perfilStore.perfil?.titular || 'Sin definir' }}
              </dd>
            </div>
            <div>
              <dt class="text-xs font-medium text-ink-500 uppercase tracking-wide">Ubicación</dt>
              <dd class="mt-1 flex items-center gap-1.5 text-ink-700">
                <MapPin class="w-3.5 h-3.5 text-ink-400 shrink-0" aria-hidden="true" />
                <span>{{ perfilStore.perfil?.ubicacion || 'No especificada' }}</span>
              </dd>
            </div>
            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-border">
              <div class="p-3 rounded-[var(--radius-md)] bg-surface-muted/60 border border-border">
                <dt class="text-xs text-ink-500">Habilidades</dt>
                <dd class="mt-0.5 text-lg font-semibold text-navy-900 tabular-nums">
                  {{ perfilStore.habilidades.length }}
                </dd>
              </div>
              <div class="p-3 rounded-[var(--radius-md)] bg-surface-muted/60 border border-border">
                <dt class="text-xs text-ink-500">Experiencias</dt>
                <dd class="mt-0.5 text-lg font-semibold text-navy-900 tabular-nums">
                  {{ perfilStore.experiencias.length }}
                </dd>
              </div>
              <div class="p-3 rounded-[var(--radius-md)] bg-surface-muted/60 border border-border">
                <dt class="text-xs text-ink-500">Formación</dt>
                <dd class="mt-0.5 text-lg font-semibold text-navy-900 tabular-nums">
                  {{ perfilStore.formaciones.length }}
                </dd>
              </div>
              <div class="p-3 rounded-[var(--radius-md)] bg-surface-muted/60 border border-border">
                <dt class="text-xs text-ink-500">Enlaces</dt>
                <dd class="mt-0.5 text-lg font-semibold text-navy-900 tabular-nums">
                  {{ perfilStore.enlaces.length }}
                </dd>
              </div>
            </div>
          </dl>
        </Card>
      </div>
    </div>
  </AppLayout>
</template>
