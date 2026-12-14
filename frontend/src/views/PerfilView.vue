<script setup lang="ts">
import { onMounted } from 'vue'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import AppLayout from '@/layouts/AppLayout.vue'
import Card from '@/components/ui/Card.vue'
import Badge from '@/components/ui/Badge.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import DatosBasicosSection from '@/components/perfil/DatosBasicosSection.vue'
import EnlacesSection from '@/components/perfil/EnlacesSection.vue'
import FormacionesSection from '@/components/perfil/FormacionesSection.vue'
import ExperienciasSection from '@/components/perfil/ExperienciasSection.vue'
import HabilidadesSection from '@/components/perfil/HabilidadesSection.vue'
import ProyectosSection from '@/components/perfil/ProyectosSection.vue'

const perfilStore = usePerfilStore()
const { showError } = useToast()

const secciones = [
  { id: 'datos-basicos', label: 'Datos básicos' },
  { id: 'enlaces', label: 'Enlaces' },
  { id: 'formacion', label: 'Formación' },
  { id: 'experiencia', label: 'Experiencia' },
  { id: 'habilidades', label: 'Habilidades' },
  { id: 'portafolio', label: 'Portafolio' },
]

onMounted(async () => {
  try {
    await Promise.all([
      perfilStore.cargarPerfil(),
      perfilStore.cargarCatalogoHabilidades(),
    ])
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar tu perfil profesional.'))
  }
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-2 border-b border-border">
        <div class="space-y-1">
          <h1 class="text-2xl font-semibold text-navy-900 tracking-[-0.02em]">
            Mi perfil profesional
          </h1>
          <p class="text-sm text-ink-500">
            Administra tus datos, enlaces, estudios, trayectoria laboral y stack técnico.
          </p>
        </div>

        <Badge
          :variant="perfilStore.porcentajeCompletitud === 100 ? 'success' : 'navy'"
          class="self-start sm:self-auto tabular-nums"
        >
          Completitud: {{ perfilStore.porcentajeCompletitud }}%
        </Badge>
      </header>

      <nav class="flex flex-wrap gap-2" aria-label="Secciones del perfil">
        <a
          v-for="sec in secciones"
          :key="sec.id"
          :href="`#${sec.id}`"
          class="px-3 py-1.5 text-xs font-medium text-ink-700 bg-surface border border-border rounded-[var(--radius-md)] hover:border-navy-700 hover:text-navy-900 transition-colors duration-[var(--duration-fast)]"
        >
          {{ sec.label }}
        </a>
      </nav>

      <div v-if="perfilStore.loading && !perfilStore.perfil" class="space-y-6">
        <Card v-for="i in 3" :key="i">
          <Skeleton :lines="4" />
        </Card>
      </div>

      <div v-else class="space-y-6">
        <div id="datos-basicos" class="scroll-mt-20 section-reveal">
          <DatosBasicosSection />
        </div>
        <div id="enlaces" class="scroll-mt-20 section-reveal" style="animation-delay: 40ms">
          <EnlacesSection />
        </div>
        <div id="formacion" class="scroll-mt-20 section-reveal" style="animation-delay: 80ms">
          <FormacionesSection />
        </div>
        <div id="experiencia" class="scroll-mt-20 section-reveal" style="animation-delay: 120ms">
          <ExperienciasSection />
        </div>
        <div id="habilidades" class="scroll-mt-20 section-reveal" style="animation-delay: 160ms">
          <HabilidadesSection />
        </div>
        <div id="portafolio" class="scroll-mt-20 section-reveal" style="animation-delay: 200ms">
          <ProyectosSection />
        </div>
      </div>
    </div>
  </AppLayout>
</template>
