<script setup lang="ts">
import { computed, onMounted, ref, watch, type Component } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  AlertTriangle,
  ArrowUpRight,
  Briefcase,
  Building2,
  CheckCircle2,
  FileText,
  Laptop,
  MapPin,
  Rocket,
  Search,
  Send,
  Sparkles,
  Wifi,
} from 'lucide-vue-next'
import type {
  AnalisisAfinidad,
  CartaPresentacion,
  Habilidad,
  ModalidadOferta,
  OfertaLaboral,
} from '@/types/models'
import { analizarAfinidad, extraerSkillsOferta, listarOfertas } from '@/services/ofertaService'
import { generarCartaIA, listarCartas } from '@/services/cartaService'
import { crearPostulacion } from '@/services/postulacionService'
import { habilidadService } from '@/services/habilidadService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import type { Tone } from '@/utils/tones'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Select from '@/components/ui/Select.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import CompanyAvatar from '@/components/ui/CompanyAvatar.vue'
import ProgressRing from '@/components/ui/ProgressRing.vue'
import AnimatedNumber from '@/components/ui/AnimatedNumber.vue'
import Pagination from '@/components/ui/Pagination.vue'

const route = useRoute()
const router = useRouter()
const { showSuccess, showError } = useToast()

const ofertas = ref<OfertaLaboral[]>([])
const cargando = ref(false)
const buscar = ref('')
const modalidad = ref<ModalidadOferta | ''>('')
const idHabilidad = ref<number | ''>('')
const catalogoHabilidades = ref<Habilidad[]>([])
const cartasUsuario = ref<CartaPresentacion[]>([])
const cartaSeleccionada = ref<number | ''>('')
const paginaActual = ref(1)
const ultimaPagina = ref(1)
const totalOfertas = ref(0)

const ofertaActiva = ref<OfertaLaboral | null>(null)
const analisis = ref<AnalisisAfinidad | null>(null)
const cargandoAnalisis = ref(false)
const extrayendoSkills = ref(false)
const generandoCarta = ref(false)
const postulando = ref(false)
const tonoCarta = ref<'profesional' | 'cercano' | 'directo'>('profesional')

const opcionesTono = [
  { value: 'profesional', label: 'Profesional' },
  { value: 'cercano', label: 'Cercano' },
  { value: 'directo', label: 'Directo' },
]

const etiquetasModalidad: Record<ModalidadOferta, string> = {
  remoto: 'Remoto',
  local: 'Local',
  hibrido: 'Híbrido',
  freelance: 'Freelance',
}

const metaModalidad: Record<ModalidadOferta, { icon: Component; tone: Tone }> = {
  remoto: { icon: Wifi, tone: 'success' },
  hibrido: { icon: Building2, tone: 'navy' },
  local: { icon: MapPin, tone: 'warning' },
  freelance: { icon: Laptop, tone: 'violet' },
}

const opcionesModalidad = [
  { value: 'remoto', label: 'Remoto' },
  { value: 'hibrido', label: 'Híbrido' },
  { value: 'local', label: 'Local' },
  { value: 'freelance', label: 'Freelance' },
]

const opcionesHabilidades = computed(() =>
  catalogoHabilidades.value.map((hab) => ({ value: hab.id_habilidad, label: hab.nombre })),
)

const opcionesCartas = computed(() =>
  cartasUsuario.value.map((carta) => ({ value: carta.id_carta, label: carta.titulo })),
)

const tonoAfinidad = computed<Tone>(() => {
  const porcentaje = analisis.value?.porcentaje_afinidad ?? 0
  if (porcentaje >= 70) return 'success'
  return porcentaje >= 40 ? 'warning' : 'danger'
})

function onModalidadChange(valor: string): void {
  modalidad.value = valor as ModalidadOferta | ''
  void cargarOfertas(1)
}

function onHabilidadChange(valor: string): void {
  idHabilidad.value = valor ? Number(valor) : ''
  void cargarOfertas(1)
}

function onCartaChange(valor: string): void {
  cartaSeleccionada.value = valor ? Number(valor) : ''
}

async function cargarOfertas(page = 1): Promise<void> {
  cargando.value = true
  try {
    const res = await listarOfertas({
      buscar: buscar.value.trim() || undefined,
      modalidad: modalidad.value || undefined,
      id_habilidad: idHabilidad.value || undefined,
      page,
    })
    ofertas.value = res.data
    paginaActual.value = res.meta.current_page
    ultimaPagina.value = res.meta.last_page
    totalOfertas.value = res.meta.total
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudieron cargar las ofertas laborales.'))
  } finally {
    cargando.value = false
  }
}

async function abrirDetalle(oferta: OfertaLaboral): Promise<void> {
  ofertaActiva.value = oferta
  analisis.value = null
  cartaSeleccionada.value = ''
  await Promise.all([
    ejecutarAnalisis(false),
    listarCartas()
      .then((c) => {
        cartasUsuario.value = c
      })
      .catch(() => {}),
  ])
}

async function ejecutarAnalisis(forzarIA: boolean): Promise<void> {
  if (!ofertaActiva.value) return
  cargandoAnalisis.value = true
  try {
    analisis.value = await analizarAfinidad(ofertaActiva.value.id_oferta, forzarIA)
    if (forzarIA) {
      if (analisis.value.usado_llm) {
        showSuccess('Análisis enriquecido con Gemini IA.')
      } else {
        showError('Gemini IA no estuvo disponible (revisa GEMINI_API_KEY o Monitoreo). Se mostró el análisis local.')
      }
    }
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo calcular la afinidad con esta vacante.'))
  } finally {
    cargandoAnalisis.value = false
  }
}

async function handleExtraerSkillsIA(): Promise<void> {
  if (!ofertaActiva.value) return
  extrayendoSkills.value = true
  try {
    const actualizada = await extraerSkillsOferta(ofertaActiva.value.id_oferta, true)
    ofertaActiva.value = actualizada
    ofertas.value = ofertas.value.map((item) =>
      item.id_oferta === actualizada.id_oferta ? actualizada : item,
    )
    showSuccess('Tecnologías de la oferta actualizadas.')
    await ejecutarAnalisis(false)
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudieron extraer las tecnologías de la oferta.'))
  } finally {
    extrayendoSkills.value = false
  }
}

async function handleGenerarCarta(): Promise<void> {
  if (!ofertaActiva.value) return
  generandoCarta.value = true
  try {
    const res = await generarCartaIA(ofertaActiva.value.id_oferta, tonoCarta.value)
    if (res.data.generada_con_ia) {
      showSuccess(res.message)
    } else {
      showError(res.message)
    }
    ofertaActiva.value = null
    await router.push({ name: 'cartas' })
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo generar la carta de presentación.'))
  } finally {
    generandoCarta.value = false
  }
}

async function handlePostular(): Promise<void> {
  if (!ofertaActiva.value) return
  postulando.value = true
  try {
    await crearPostulacion({
      id_oferta: ofertaActiva.value.id_oferta,
      id_carta: cartaSeleccionada.value ? Number(cartaSeleccionada.value) : null,
      estado: 'postulado',
    })
    showSuccess('Postulación agregada a tu tablero Kanban.')
    ofertaActiva.value = null
    await router.push({ name: 'kanban' })
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo registrar la postulación.'))
  } finally {
    postulando.value = false
  }
}

watch(
  () => route.query.buscar,
  (nuevoBuscar) => {
    const termino = typeof nuevoBuscar === 'string' ? nuevoBuscar : ''
    if (termino !== buscar.value) {
      buscar.value = termino
      void cargarOfertas(1)
    }
  },
)

onMounted(async () => {
  if (typeof route.query.buscar === 'string') {
    buscar.value = route.query.buscar
  }
  await Promise.all([
    cargarOfertas(1),
    habilidadService
      .buscarCatalogo()
      .then((h) => {
        catalogoHabilidades.value = h
      })
      .catch(() => {}),
  ])
})
</script>

<template>
  <div class="space-y-6">
    <PageHeader
      eyebrow="Bolsa de trabajo"
      title="Ofertas laborales tech"
      description="Explora vacantes centralizadas, analiza tu afinidad con IA y postula en un clic."
    >
      <Badge variant="navy" dot pulse class="tabular-nums">
        {{ totalOfertas }} {{ totalOfertas === 1 ? 'vacante vigente' : 'vacantes vigentes' }}
      </Badge>
    </PageHeader>

    <Card>
      <form
        class="grid grid-cols-1 sm:grid-cols-5 gap-3.5 items-end"
        @submit.prevent="cargarOfertas(1)"
      >
        <div class="sm:col-span-2">
          <Input
            v-model="buscar"
            label="Buscar por cargo, empresa o tecnología"
            placeholder="Ej. Laravel, Vue, Python, Fintech..."
          >
            <template #prefix>
              <Search class="w-4 h-4" />
            </template>
          </Input>
        </div>
        <Select
          label="Modalidad"
          :model-value="modalidad"
          :options="opcionesModalidad"
          placeholder="Todas"
          placeholder-selectable
          @update:model-value="onModalidadChange"
        />
        <Select
          label="Tecnología"
          :model-value="idHabilidad"
          :options="opcionesHabilidades"
          placeholder="Todas"
          placeholder-selectable
          @update:model-value="onHabilidadChange"
        />
        <Button type="submit" block>
          <Search class="w-4 h-4" aria-hidden="true" />
          Filtrar
        </Button>
      </form>
    </Card>

    <div v-if="cargando" class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <Card v-for="i in 4" :key="i">
        <Skeleton :lines="4" />
      </Card>
    </div>

    <EmptyState
      v-else-if="ofertas.length === 0"
      title="No se encontraron ofertas"
      description="Prueba limpiando los filtros o ejecuta una nueva ingesta desde la sección de Fuentes."
      :icon="Briefcase"
    />

    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <Card
        v-for="(oferta, index) in ofertas"
        :key="oferta.id_oferta"
        interactive
        no-padding
        class="section-reveal flex flex-col"
        :style="{ animationDelay: `${index * 50}ms` }"
      >
        <div class="flex flex-col gap-3.5 p-5 sm:p-6 flex-1">
          <div class="flex items-start gap-3.5">
            <CompanyAvatar :name="oferta.empresa" />
            <div class="min-w-0 flex-1">
              <h2 class="font-display text-[17px] font-bold text-navy-950 leading-snug">
                {{ oferta.titulo }}
              </h2>
              <p class="text-sm text-ink-600 font-medium mt-0.5 truncate">
                {{ oferta.empresa }}
              </p>
            </div>
            <Badge :variant="metaModalidad[oferta.modalidad]?.tone ?? 'navy'" class="shrink-0">
              <component
                :is="metaModalidad[oferta.modalidad]?.icon ?? Building2"
                class="w-3 h-3"
                aria-hidden="true"
              />
              {{ etiquetasModalidad[oferta.modalidad] }}
            </Badge>
          </div>

          <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-ink-500">
            <span v-if="oferta.ubicacion" class="inline-flex items-center gap-1.5">
              <MapPin class="w-3.5 h-3.5" aria-hidden="true" />
              {{ oferta.ubicacion }}
            </span>
            <span v-if="oferta.salario" class="font-semibold text-navy-900">
              {{ oferta.salario }}
            </span>
          </div>

          <p class="text-xs text-ink-600 line-clamp-3 leading-relaxed">
            {{ oferta.descripcion }}
          </p>

          <div v-if="oferta.habilidades?.length" class="flex flex-wrap gap-1.5">
            <Badge v-for="hab in oferta.habilidades" :key="hab.id_habilidad" variant="neutral">
              {{ hab.nombre }}
            </Badge>
          </div>

          <div
            class="mt-auto flex items-center justify-between gap-2 pt-3.5 border-t border-border"
          >
            <a
              v-if="oferta.url_origen"
              :href="oferta.url_origen"
              target="_blank"
              rel="noopener noreferrer"
              class="group inline-flex items-center gap-1 text-xs font-medium text-ink-500 hover:text-navy-900 transition-colors"
            >
              Fuente original
              <ArrowUpRight
                class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                aria-hidden="true"
              />
            </a>
            <span v-else />

            <Button size="sm" @click="abrirDetalle(oferta)">
              <Sparkles class="w-3.5 h-3.5" aria-hidden="true" />
              Ver detalle y brechas
            </Button>
          </div>
        </div>
      </Card>
    </div>

    <Pagination :page="paginaActual" :last-page="ultimaPagina" @change="cargarOfertas" />

    <Modal
      :open="Boolean(ofertaActiva)"
      :title="ofertaActiva?.titulo ?? ''"
      :description="
        ofertaActiva
          ? `${ofertaActiva.empresa} · ${etiquetasModalidad[ofertaActiva.modalidad]}`
          : ''
      "
      size="lg"
      @close="ofertaActiva = null"
    >
      <div v-if="ofertaActiva" class="space-y-5">
        <div class="flex flex-wrap items-center gap-2">
          <Badge :variant="metaModalidad[ofertaActiva.modalidad]?.tone ?? 'navy'">
            <component
              :is="metaModalidad[ofertaActiva.modalidad]?.icon ?? Building2"
              class="w-3 h-3"
              aria-hidden="true"
            />
            {{ etiquetasModalidad[ofertaActiva.modalidad] }}
          </Badge>
          <Badge v-if="ofertaActiva.ubicacion" variant="neutral">
            <MapPin class="w-3 h-3" aria-hidden="true" />
            {{ ofertaActiva.ubicacion }}
          </Badge>
          <Badge v-if="ofertaActiva.salario" variant="acid">
            {{ ofertaActiva.salario }}
          </Badge>
        </div>

        <p class="text-sm text-ink-700 leading-relaxed">{{ ofertaActiva.descripcion }}</p>

        <div
          v-if="ofertaActiva.requisitos"
          class="p-4 rounded-[var(--radius-md)] bg-surface-muted/60 border border-border"
        >
          <p class="eyebrow text-navy-500 mb-1.5">Requisitos</p>
          <p class="text-xs text-ink-700 leading-relaxed">{{ ofertaActiva.requisitos }}</p>
        </div>

        <section
          class="p-4 sm:p-5 rounded-[var(--radius-lg)] border border-navy-100 bg-gradient-to-br from-navy-50 via-surface to-acid-50/60 space-y-4"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h4 class="font-display text-[15px] font-bold text-navy-950 flex items-center gap-2">
              <span
                class="inline-flex items-center justify-center w-8 h-8 rounded-[var(--radius-sm)] bg-navy-900 text-acid-300"
                aria-hidden="true"
              >
                <Sparkles class="w-4 h-4" />
              </span>
              Análisis de afinidad y brechas (IA)
            </h4>
            <div class="flex flex-wrap items-center gap-2">
              <Button
                variant="ghost"
                size="sm"
                :loading="extrayendoSkills"
                @click="handleExtraerSkillsIA"
              >
                <Sparkles class="w-3.5 h-3.5" aria-hidden="true" />
                Extraer skills IA
              </Button>
              <Button
                variant="secondary"
                size="sm"
                :loading="cargandoAnalisis"
                @click="ejecutarAnalisis(true)"
              >
                <Sparkles class="w-3.5 h-3.5" aria-hidden="true" />
                {{ analisis?.usado_llm ? 'Re-analizar con Gemini' : 'Enriquecer con Gemini' }}
              </Button>
            </div>
          </div>

          <Skeleton v-if="cargandoAnalisis && !analisis" :lines="3" />

          <div v-else-if="analisis" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
              <ProgressRing
                :value="analisis.porcentaje_afinidad"
                :size="92"
                :stroke="9"
                :tone="tonoAfinidad"
                label="Afinidad con tu CV"
              >
                <AnimatedNumber
                  :value="analisis.porcentaje_afinidad"
                  suffix="%"
                  class="font-display text-lg font-extrabold text-navy-950"
                />
              </ProgressRing>
              <div class="min-w-0 flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-sm font-semibold text-navy-950">Afinidad con tu CV</span>
                  <Badge :variant="tonoAfinidad" class="tabular-nums">
                    {{ analisis.porcentaje_afinidad }}%
                  </Badge>
                  <Badge :variant="analisis.usado_llm ? 'acid' : 'neutral'">
                    {{ analisis.usado_llm ? 'Gemini IA' : 'Análisis local' }}
                  </Badge>
                </div>
                <p
                  v-if="analisis.resumen_ia"
                  class="text-xs text-ink-700 bg-surface/80 p-3 rounded-[var(--radius-md)] border border-border leading-relaxed"
                >
                  {{ analisis.resumen_ia }}
                </p>
                <p v-else class="text-xs text-ink-500">
                  Análisis calculado con los datos actuales de tu perfil.
                </p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div
                class="space-y-2 p-3.5 rounded-[var(--radius-md)] bg-surface border border-border"
              >
                <p class="text-xs font-semibold text-success-text flex items-center gap-1.5">
                  <CheckCircle2 class="w-3.5 h-3.5" aria-hidden="true" />
                  Coincides en ({{ analisis.habilidades_coincidentes.length }})
                </p>
                <div class="flex flex-wrap gap-1.5">
                  <Badge v-for="s in analisis.habilidades_coincidentes" :key="s" variant="success">
                    {{ s }}
                  </Badge>
                  <span
                    v-if="!analisis.habilidades_coincidentes.length"
                    class="text-xs text-ink-500"
                  >
                    Agrega habilidades en Mi Perfil.
                  </span>
                </div>
              </div>

              <div
                class="space-y-2 p-3.5 rounded-[var(--radius-md)] bg-surface border border-border"
              >
                <p class="text-xs font-semibold text-warning-text flex items-center gap-1.5">
                  <AlertTriangle class="w-3.5 h-3.5" aria-hidden="true" />
                  Brechas por reforzar ({{ analisis.habilidades_faltantes.length }})
                </p>
                <div class="flex flex-wrap gap-1.5">
                  <Badge v-for="s in analisis.habilidades_faltantes" :key="s" variant="warning">
                    {{ s }}
                  </Badge>
                  <span v-if="!analisis.habilidades_faltantes.length" class="text-xs text-ink-500">
                    ¡Cumples con todas las tecnologías clave!
                  </span>
                </div>
              </div>
            </div>

            <div v-if="analisis.proyectos_sugeridos.length" class="pt-3 border-t border-navy-100">
              <p class="eyebrow text-navy-500 mb-2">
                Proyectos de tu portafolio sugeridos para destacar
              </p>
              <ul class="space-y-1.5">
                <li
                  v-for="p in analisis.proyectos_sugeridos"
                  :key="p.id_proyecto"
                  class="text-xs text-navy-900 flex items-center justify-between gap-2 bg-surface px-3 py-2 rounded-[var(--radius-sm)] border border-border"
                >
                  <span class="font-medium flex items-center gap-1.5">
                    <Rocket class="w-3.5 h-3.5 text-navy-600 shrink-0" aria-hidden="true" />
                    {{ p.titulo }}
                  </span>
                  <Badge variant="navy">
                    {{ p.coincidencias }}
                    {{ p.coincidencias === 1 ? 'coincidencia' : 'coincidencias' }}
                  </Badge>
                </li>
              </ul>
            </div>
          </div>
        </section>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <Select
            label="Tono para generar carta con IA"
            :model-value="tonoCarta"
            :options="opcionesTono"
            @update:model-value="tonoCarta = $event as 'profesional' | 'cercano' | 'directo'"
          />
          <Select
            v-if="cartasUsuario.length"
            label="Vincular carta al postular (opcional)"
            :model-value="cartaSeleccionada"
            :options="opcionesCartas"
            placeholder="Sin carta adjunta"
            placeholder-selectable
            @update:model-value="onCartaChange"
          />
        </div>
      </div>

      <template #footer>
        <Button variant="secondary" size="sm" @click="ofertaActiva = null">Cerrar</Button>
        <Button variant="secondary" size="sm" :loading="generandoCarta" @click="handleGenerarCarta">
          <FileText class="w-3.5 h-3.5" aria-hidden="true" />
          Generar carta con IA
        </Button>
        <Button size="sm" :loading="postulando" @click="handlePostular">
          <Send class="w-3.5 h-3.5" aria-hidden="true" />
          Postular (Kanban)
        </Button>
      </template>
    </Modal>
  </div>
</template>
