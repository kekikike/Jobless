<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { CheckCircle2, Circle, Download } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import api, { extractErrorMessage } from '@/services/api'
import { generarCvPdf, nombreArchivoCv, type CvEstructurado } from '@/utils/cvPdf'
import { useToast } from '@/composables/useToast'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import ProgressRing from '@/components/ui/ProgressRing.vue'
import AnimatedNumber from '@/components/ui/AnimatedNumber.vue'
import DatosBasicosSection from '@/components/perfil/DatosBasicosSection.vue'
import EnlacesSection from '@/components/perfil/EnlacesSection.vue'
import FormacionesSection from '@/components/perfil/FormacionesSection.vue'
import ExperienciasSection from '@/components/perfil/ExperienciasSection.vue'
import HabilidadesSection from '@/components/perfil/HabilidadesSection.vue'
import IdiomasSection from '@/components/perfil/IdiomasSection.vue'
import ProyectosSection from '@/components/perfil/ProyectosSection.vue'

const perfilStore = usePerfilStore()
const { showSuccess, showError } = useToast()
const exportandoCv = ref(false)

const secciones = [
  { id: 'datos-basicos', label: 'Datos básicos' },
  { id: 'enlaces', label: 'Enlaces' },
  { id: 'formacion', label: 'Formación' },
  { id: 'experiencia', label: 'Experiencia' },
  { id: 'habilidades', label: 'Habilidades' },
  { id: 'idiomas', label: 'Idiomas' },
  { id: 'portafolio', label: 'Portafolio' },
]

const seccionActiva = ref('datos-basicos')

const criterios = computed(() => perfilStore.criteriosCompletitud)
const criteriosCompletos = computed(() => criterios.value.filter((c) => c.completo).length)
const perfilCompleto = computed(() => perfilStore.porcentajeCompletitud === 100)

async function exportarCv(): Promise<void> {
  exportandoCv.value = true
  try {
    const { data } = await api.get<{ data: CvEstructurado }>('/perfil/exportar-cv')
    const blob = await generarCvPdf(data.data)
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = nombreArchivoCv(data.data)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
    showSuccess('CV exportado en formato PDF.')
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo exportar el CV.'))
  } finally {
    exportandoCv.value = false
  }
}

function actualizarSeccionActiva(): void {
  let actual = secciones[0]?.id ?? ''
  for (const seccion of secciones) {
    const elemento = document.getElementById(seccion.id)
    if (elemento && elemento.getBoundingClientRect().top <= 180) {
      actual = seccion.id
    }
  }
  if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
    actual = secciones[secciones.length - 1]?.id ?? actual
  }
  seccionActiva.value = actual
}

onMounted(async () => {
  window.addEventListener('scroll', actualizarSeccionActiva, { passive: true })
  try {
    await Promise.all([
      perfilStore.cargarPerfil(),
      perfilStore.cargarCatalogoHabilidades(),
      perfilStore.cargarCatalogoIdiomas(),
    ])
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar tu perfil profesional.'))
  } finally {
    await nextTick()
    actualizarSeccionActiva()
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', actualizarSeccionActiva)
})
</script>

<template>
  <div class="space-y-6">
    <PageHeader
      eyebrow="Hoja de vida"
      title="Mi perfil profesional"
      description="Administra tus datos, enlaces, estudios, trayectoria laboral y stack técnico."
    >
      <Button
        variant="secondary"
        size="sm"
        :loading="exportandoCv"
        title="Descargar CV en PDF"
        @click="exportarCv"
      >
        <Download class="w-3.5 h-3.5" aria-hidden="true" />
        Exportar CV
      </Button>
    </PageHeader>

    <section
      class="section-reveal flex flex-col sm:flex-row sm:items-center gap-5 p-5 rounded-[var(--radius-lg)] bg-surface border border-border shadow-[var(--shadow-card)]"
    >
      <ProgressRing
        :value="perfilStore.porcentajeCompletitud"
        :size="84"
        :stroke="8"
        :tone="perfilCompleto ? 'success' : 'navy'"
        label="Completitud del perfil"
      >
        <AnimatedNumber
          :value="perfilStore.porcentajeCompletitud"
          suffix="%"
          class="font-display text-lg font-extrabold text-navy-950"
        />
      </ProgressRing>
      <div class="flex-1 min-w-0 space-y-2.5">
        <div class="flex flex-wrap items-center gap-2">
          <p class="font-display text-base font-bold text-navy-950 leading-snug">
            {{ perfilCompleto ? '¡Perfil completo!' : 'Completa tu perfil profesional' }}
          </p>
          <span
            class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-border bg-surface-muted text-[11px] font-semibold text-ink-600 tabular-nums"
          >
            {{ criteriosCompletos }} de {{ criterios.length }} criterios
          </span>
        </div>
        <p class="text-xs text-ink-500 leading-relaxed">
          Un perfil completo mejora la precisión del análisis de afinidad con IA y las sugerencias
          de proyectos.
        </p>
        <div class="flex flex-wrap gap-1.5">
          <span
            v-for="criterio in criterios"
            :key="criterio.clave"
            :class="[
              'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-medium',
              criterio.completo
                ? 'bg-success-bg text-success-text border-success-border'
                : 'bg-surface-muted text-ink-500 border-border',
            ]"
          >
            <CheckCircle2 v-if="criterio.completo" class="w-3 h-3 shrink-0" aria-hidden="true" />
            <Circle v-else class="w-3 h-3 shrink-0" aria-hidden="true" />
            {{ criterio.etiqueta }}
          </span>
        </div>
      </div>
    </section>

    <nav
      class="sticky top-16 z-20 -mx-4 sm:-mx-6 lg:mx-0 px-4 sm:px-6 lg:px-0 py-3 bg-canvas/90 backdrop-blur-md border-b border-border/70"
      aria-label="Secciones del perfil"
    >
      <div class="flex flex-wrap gap-2">
        <a
          v-for="sec in secciones"
          :key="sec.id"
          :href="`#${sec.id}`"
          :aria-current="seccionActiva === sec.id ? 'true' : undefined"
          :class="[
            'px-3.5 py-1.5 rounded-full border text-xs font-semibold transition-all duration-200 ease-[var(--ease-standard)]',
            seccionActiva === sec.id
              ? 'bg-navy-900 border-navy-900 text-white shadow-[var(--shadow-subtle)]'
              : 'bg-surface border-border text-ink-600 hover:border-navy-300 hover:text-navy-900',
          ]"
        >
          {{ sec.label }}
        </a>
      </div>
    </nav>

    <div v-if="perfilStore.loading && !perfilStore.perfil" class="space-y-6">
      <Card v-for="i in 3" :key="i">
        <Skeleton :lines="4" />
      </Card>
    </div>

    <div v-else class="space-y-6">
      <div id="datos-basicos" class="scroll-mt-36 section-reveal">
        <DatosBasicosSection />
      </div>
      <div id="enlaces" class="scroll-mt-36 section-reveal" style="animation-delay: 40ms">
        <EnlacesSection />
      </div>
      <div id="formacion" class="scroll-mt-36 section-reveal" style="animation-delay: 80ms">
        <FormacionesSection />
      </div>
      <div id="experiencia" class="scroll-mt-36 section-reveal" style="animation-delay: 120ms">
        <ExperienciasSection />
      </div>
      <div id="habilidades" class="scroll-mt-36 section-reveal" style="animation-delay: 160ms">
        <HabilidadesSection />
      </div>
      <div id="idiomas" class="scroll-mt-36 section-reveal" style="animation-delay: 200ms">
        <IdiomasSection />
      </div>
      <div id="portafolio" class="scroll-mt-36 section-reveal" style="animation-delay: 240ms">
        <ProyectosSection />
      </div>
    </div>
  </div>
</template>
