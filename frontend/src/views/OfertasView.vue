<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch, type Component } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  AlertTriangle,
  ArrowUpRight,
  Briefcase,
  Building2,
  CheckCircle2,
  FileText,
  Globe,
  Laptop,
  Languages,
  LayoutGrid,
  MapPin,
  Rocket,
  RotateCcw,
  Search,
  Send,
  Sparkles,
  Wifi,
  X,
} from 'lucide-vue-next'
import type {
  AnalisisAfinidad,
  CartaPresentacion,
  FacetaIdioma,
  FacetaModalidad,
  FacetaTecnologia,
  Habilidad,
  IdiomaOferta,
  ModalidadOferta,
  OfertaLaboral,
} from '@/types/models'
import { analizarAfinidad, extraerSkillsOferta, listarOfertas } from '@/services/ofertaService'
import { listarCartas } from '@/services/cartaService'
import { crearPostulacion } from '@/services/postulacionService'
import { habilidadService } from '@/services/habilidadService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { usePerfilStore } from '@/stores/perfil'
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
import TecnologiaCombobox from '@/components/ofertas/TecnologiaCombobox.vue'
import TecnologiaLogo from '@/components/tecnologias/TecnologiaLogo.vue'

const route = useRoute()
const router = useRouter()
const perfilStore = usePerfilStore()
const { showSuccess, showError } = useToast()

const ofertas = ref<OfertaLaboral[]>([])
const cargando = ref(false)
const buscar = ref('')
const modalidad = ref<ModalidadOferta | ''>('')
const idioma = ref<IdiomaOferta | ''>('')
const tecnologiasSeleccionadas = ref<number[]>([])
const modoTecnologias = ref<'any' | 'all'>('any')
const facetasTecnologias = ref<FacetaTecnologia[]>([])
const facetasModalidades = ref<FacetaModalidad[]>([])
const facetasIdiomas = ref<FacetaIdioma[]>([])
const facetasListas = ref(false)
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

interface PillModalidad {
  value: ModalidadOferta | ''
  label: string
  icon: Component
}

const pillsModalidad: PillModalidad[] = [
  { value: '', label: 'Todas', icon: LayoutGrid },
  { value: 'remoto', label: 'Remoto', icon: Wifi },
  { value: 'hibrido', label: 'Híbrido', icon: Building2 },
  { value: 'local', label: 'Local', icon: MapPin },
  { value: 'freelance', label: 'Freelance', icon: Laptop },
]

const etiquetasIdioma: Record<IdiomaOferta, string> = {
  es: 'Español',
  en: 'Inglés',
  otro: 'Otros',
}

interface PillIdioma {
  value: IdiomaOferta | ''
  label: string
  icon: Component
}

const pillsIdioma: PillIdioma[] = [
  { value: '', label: 'Todos', icon: LayoutGrid },
  { value: 'es', label: 'Español', icon: Languages },
  { value: 'en', label: 'Inglés', icon: Languages },
  { value: 'otro', label: 'Otros', icon: Globe },
]

const opcionesCartas = computed(() =>
  cartasUsuario.value.map((carta) => ({ value: carta.id_carta, label: carta.titulo })),
)

const misTecnologiasIds = computed(() =>
  perfilStore.habilidades.map((habilidad) => habilidad.id_habilidad),
)

const conteoModalidades = computed<Record<ModalidadOferta, number>>(() => {
  const conteos: Record<ModalidadOferta, number> = {
    remoto: 0,
    hibrido: 0,
    local: 0,
    freelance: 0,
  }
  for (const faceta of facetasModalidades.value) {
    if (esModalidad(faceta.modalidad)) {
      conteos[faceta.modalidad] = faceta.total
    }
  }
  return conteos
})

const totalSinModalidad = computed(() =>
  Object.values(conteoModalidades.value).reduce((total, cantidad) => total + cantidad, 0),
)

function esModalidad(valor: string): valor is ModalidadOferta {
  return valor === 'remoto' || valor === 'hibrido' || valor === 'local' || valor === 'freelance'
}

function conteoDeModalidad(valor: ModalidadOferta | ''): number {
  return valor === '' ? totalSinModalidad.value : conteoModalidades.value[valor]
}

function etiquetaDeModalidad(valor: ModalidadOferta | ''): string {
  return valor ? etiquetasModalidad[valor] : 'Todas'
}

function iconoDeModalidad(valor: ModalidadOferta | ''): Component {
  return valor ? metaModalidad[valor].icon : LayoutGrid
}

const conteoIdiomas = computed<Record<IdiomaOferta, number>>(() => {
  const conteos: Record<IdiomaOferta, number> = {
    es: 0,
    en: 0,
    otro: 0,
  }
  for (const faceta of facetasIdiomas.value) {
    if (esIdioma(faceta.idioma)) {
      conteos[faceta.idioma] = faceta.total
    }
  }
  return conteos
})

const totalSinIdioma = computed(() =>
  Object.values(conteoIdiomas.value).reduce((total, cantidad) => total + cantidad, 0),
)

function esIdioma(valor: string): valor is IdiomaOferta {
  return valor === 'es' || valor === 'en' || valor === 'otro'
}

function conteoDeIdioma(valor: IdiomaOferta | ''): number {
  return valor === '' ? totalSinIdioma.value : conteoIdiomas.value[valor]
}

function etiquetaDeIdioma(valor: IdiomaOferta | ''): string {
  return valor ? etiquetasIdioma[valor] : 'Todos'
}

const idsSeleccionados = computed(() => new Set(tecnologiasSeleccionadas.value))

const habilidadesSeleccionadas = computed<Habilidad[]>(() => {
  const porId = new Map(
    catalogoHabilidades.value.map((habilidad) => [habilidad.id_habilidad, habilidad]),
  )
  return tecnologiasSeleccionadas.value
    .map((id) => porId.get(id))
    .filter((habilidad): habilidad is Habilidad => Boolean(habilidad))
})

const hayFiltros = computed(
  () =>
    buscar.value.trim() !== '' ||
    modalidad.value !== '' ||
    idioma.value !== '' ||
    tecnologiasSeleccionadas.value.length > 0,
)

const tonoAfinidad = computed<Tone>(() => {
  const porcentaje = analisis.value?.porcentaje_afinidad ?? 0
  if (porcentaje >= 70) return 'success'
  return porcentaje >= 40 ? 'warning' : 'danger'
})

function esTecnologiaFiltrada(id: number): boolean {
  return idsSeleccionados.value.has(id)
}

function leerListaIds(valor: unknown): number[] {
  if (typeof valor !== 'string' || valor.trim() === '') return []
  const ids = valor
    .split(',')
    .map((parte) => Number(parte.trim()))
    .filter((id) => Number.isInteger(id) && id > 0)
  return [...new Set(ids)]
}

function leerFiltrosDesdeUrl(): void {
  if (typeof route.query.buscar === 'string') {
    buscar.value = route.query.buscar
  }
  const valorModalidad = typeof route.query.modalidad === 'string' ? route.query.modalidad : ''
  modalidad.value = pillsModalidad.some((pill) => pill.value === valorModalidad)
    ? (valorModalidad as ModalidadOferta | '')
    : ''
  const valorIdioma = typeof route.query.idioma === 'string' ? route.query.idioma : ''
  idioma.value = esIdioma(valorIdioma) ? valorIdioma : ''
  tecnologiasSeleccionadas.value = leerListaIds(route.query.tec)
  modoTecnologias.value = route.query.modo === 'todas' ? 'all' : 'any'
}

function ordenarQuery(query: Record<string, string>): string {
  return JSON.stringify(
    Object.fromEntries(Object.entries(query).sort(([a], [b]) => a.localeCompare(b))),
  )
}

function sincronizarUrl(): void {
  const query: Record<string, string> = {}
  const termino = buscar.value.trim()
  if (termino) query.buscar = termino
  if (modalidad.value) query.modalidad = modalidad.value
  if (idioma.value) query.idioma = idioma.value
  if (tecnologiasSeleccionadas.value.length > 0) {
    query.tec = tecnologiasSeleccionadas.value.join(',')
  }
  if (tecnologiasSeleccionadas.value.length >= 2 && modoTecnologias.value === 'all') {
    query.modo = 'todas'
  }

  const actual: Record<string, string> = {}
  for (const [clave, valor] of Object.entries(route.query)) {
    if (typeof valor === 'string') actual[clave] = valor
  }
  if (ordenarQuery(actual) === ordenarQuery(query)) return
  void router.replace({ query })
}

let temporizadorBusqueda: ReturnType<typeof setTimeout> | null = null
let solicitudActual = 0

function cancelarTemporizador(): void {
  if (temporizadorBusqueda) {
    clearTimeout(temporizadorBusqueda)
    temporizadorBusqueda = null
  }
}

async function cargarOfertas(page = 1): Promise<void> {
  cancelarTemporizador()
  const solicitud = ++solicitudActual
  cargando.value = true
  try {
    const res = await listarOfertas({
      buscar: buscar.value.trim() || undefined,
      modalidad: modalidad.value || undefined,
      idioma: idioma.value || undefined,
      tecnologias: tecnologiasSeleccionadas.value,
      modo: tecnologiasSeleccionadas.value.length >= 2 ? modoTecnologias.value : undefined,
      page,
    })
    if (solicitud !== solicitudActual) return
    ofertas.value = res.data
    paginaActual.value = res.meta.current_page
    ultimaPagina.value = res.meta.last_page
    totalOfertas.value = res.meta.total
    facetasTecnologias.value = res.meta.facetas ?? []
    facetasModalidades.value = res.meta.modalidades ?? []
    facetasIdiomas.value = res.meta.idiomas ?? []
    facetasListas.value = true
  } catch (error) {
    if (solicitud === solicitudActual) {
      showError(extractErrorMessage(error, 'No se pudieron cargar las ofertas laborales.'))
    }
  } finally {
    if (solicitud === solicitudActual) cargando.value = false
  }
}

function programarBusqueda(): void {
  cancelarTemporizador()
  temporizadorBusqueda = setTimeout(() => {
    temporizadorBusqueda = null
    void cargarOfertas(1)
  }, 300)
}

function aplicarCambioInmediato(): void {
  sincronizarUrl()
  void cargarOfertas(1)
}

function onBuscarInput(): void {
  sincronizarUrl()
  programarBusqueda()
}

function onModalidadChange(valor: ModalidadOferta | ''): void {
  modalidad.value = valor
  aplicarCambioInmediato()
}

function onIdiomaChange(valor: IdiomaOferta | ''): void {
  idioma.value = valor
  aplicarCambioInmediato()
}

function onTecnologiasChange(ids: number[]): void {
  tecnologiasSeleccionadas.value = ids
  aplicarCambioInmediato()
}

function onModoChange(modo: 'any' | 'all'): void {
  modoTecnologias.value = modo
  aplicarCambioInmediato()
}

function alternarTecnologia(id: number): void {
  const actuales = tecnologiasSeleccionadas.value
  onTecnologiasChange(
    actuales.includes(id) ? actuales.filter((item) => item !== id) : [...actuales, id],
  )
}

function quitarTecnologia(id: number): void {
  onTecnologiasChange(tecnologiasSeleccionadas.value.filter((item) => item !== id))
}

function quitarBusqueda(): void {
  buscar.value = ''
  aplicarCambioInmediato()
}

function quitarModalidad(): void {
  modalidad.value = ''
  aplicarCambioInmediato()
}

function quitarIdioma(): void {
  idioma.value = ''
  aplicarCambioInmediato()
}

function limpiarTodo(): void {
  buscar.value = ''
  modalidad.value = ''
  idioma.value = ''
  tecnologiasSeleccionadas.value = []
  modoTecnologias.value = 'any'
  aplicarCambioInmediato()
}

function onCartaChange(valor: string): void {
  cartaSeleccionada.value = valor ? Number(valor) : ''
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
        showError(
          'Gemini IA no estuvo disponible (revisa GEMINI_API_KEY o Monitoreo). Se mostró el análisis local.',
        )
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
  const idOferta = ofertaActiva.value.id_oferta
  const tono = tonoCarta.value
  ofertaActiva.value = null
  await router.push({ name: 'cartas', query: { oferta: String(idOferta), tono } })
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
    if (termino === buscar.value) return
    buscar.value = termino
    sincronizarUrl()
    void cargarOfertas(1)
  },
)

onMounted(async () => {
  leerFiltrosDesdeUrl()
  if (!perfilStore.perfil) {
    void perfilStore.cargarPerfil().catch(() => {})
  }
  await Promise.all([
    cargarOfertas(1),
    habilidadService
      .buscarCatalogo()
      .then((habilidades) => {
        catalogoHabilidades.value = habilidades
      })
      .catch(() => {}),
  ])
})

onBeforeUnmount(cancelarTemporizador)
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
      <div class="space-y-4">
        <div class="grid grid-cols-1 gap-3.5 lg:grid-cols-2">
          <Input
            v-model="buscar"
            label="Buscar"
            placeholder="Cargo, empresa o tecnología…"
            @input="onBuscarInput"
          >
            <template #prefix>
              <Search class="h-4 w-4" />
            </template>
          </Input>

          <TecnologiaCombobox
            :model-value="tecnologiasSeleccionadas"
            :catalogo="catalogoHabilidades"
            :facetas="facetasTecnologias"
            :mis-tecnologias="misTecnologiasIds"
            :modo="modoTecnologias"
            @update:model-value="onTecnologiasChange"
            @update:modo="onModoChange"
          />
        </div>

        <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
          <div
            class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:gap-x-5 lg:gap-y-3"
          >
            <div
              class="flex flex-wrap items-center gap-2"
              role="group"
              aria-label="Filtrar por modalidad"
            >
              <span class="mr-1 text-sm font-medium text-ink-900">Modalidad</span>
              <button
                v-for="pill in pillsModalidad"
                :key="pill.value || 'todas'"
                type="button"
                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-all duration-200 active:scale-95"
                :class="
                  modalidad === pill.value
                    ? 'border-navy-900 bg-navy-900 text-white shadow-[0_8px_18px_-12px_rgb(23_29_74/0.9)]'
                    : 'border-border bg-surface text-ink-700 hover:border-navy-300 hover:bg-navy-50 hover:text-navy-900'
                "
                :aria-pressed="modalidad === pill.value"
                @click="onModalidadChange(pill.value)"
              >
                <component :is="pill.icon" class="h-3.5 w-3.5" aria-hidden="true" />
                {{ pill.label }}
                <span
                  v-if="facetasListas"
                  class="text-[11px] font-normal tabular-nums"
                  :class="modalidad === pill.value ? 'text-navy-200' : 'text-ink-400'"
                >
                  {{ conteoDeModalidad(pill.value) }}
                </span>
              </button>
            </div>

            <div
              class="flex flex-wrap items-center gap-2"
              role="group"
              aria-label="Filtrar por idioma"
            >
              <span class="mr-1 text-sm font-medium text-ink-900">Idioma</span>
              <button
                v-for="pill in pillsIdioma"
                :key="pill.value || 'todos'"
                type="button"
                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-all duration-200 active:scale-95"
                :class="
                  idioma === pill.value
                    ? 'border-navy-900 bg-navy-900 text-white shadow-[0_8px_18px_-12px_rgb(23_29_74/0.9)]'
                    : 'border-border bg-surface text-ink-700 hover:border-navy-300 hover:bg-navy-50 hover:text-navy-900'
                "
                :aria-pressed="idioma === pill.value"
                :title="pill.value === 'otro' ? 'Otros idiomas (alemán, francés, etc.)' : undefined"
                @click="onIdiomaChange(pill.value)"
              >
                <component :is="pill.icon" class="h-3.5 w-3.5" aria-hidden="true" />
                {{ pill.label }}
                <span
                  v-if="facetasListas"
                  class="text-[11px] font-normal tabular-nums"
                  :class="idioma === pill.value ? 'text-navy-200' : 'text-ink-400'"
                >
                  {{ conteoDeIdioma(pill.value) }}
                </span>
              </button>
            </div>
          </div>

          <p
            v-if="!cargando && totalOfertas > 0"
            class="text-xs text-ink-500 tabular-nums xl:shrink-0"
          >
            <span class="font-semibold text-navy-900">{{ totalOfertas }}</span>
            {{ totalOfertas === 1 ? 'vacante encontrada' : 'vacantes encontradas' }}
            <span v-if="hayFiltros" class="text-ink-400"> · con tus filtros</span>
          </p>
        </div>

        <div
          v-if="hayFiltros"
          class="flex flex-wrap items-center gap-1.5 border-t border-border pt-3.5"
        >
          <span class="eyebrow mr-1 text-ink-400">Filtros activos</span>

          <span
            v-if="buscar.trim()"
            class="inline-flex items-center gap-1 rounded-full border border-navy-200 bg-navy-50 py-0.5 pr-1 pl-2.5 text-[11px] font-semibold text-navy-800"
          >
            «{{ buscar.trim() }}»
            <button
              type="button"
              class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-full text-navy-500 transition-colors hover:bg-navy-900 hover:text-white"
              aria-label="Quitar búsqueda"
              @click="quitarBusqueda"
            >
              <X class="h-3 w-3" aria-hidden="true" />
            </button>
          </span>

          <span
            v-if="modalidad"
            class="inline-flex items-center gap-1 rounded-full border border-navy-200 bg-navy-50 py-0.5 pr-1 pl-2.5 text-[11px] font-semibold text-navy-800"
          >
            <component :is="iconoDeModalidad(modalidad)" class="h-3 w-3" aria-hidden="true" />
            {{ etiquetaDeModalidad(modalidad) }}
            <button
              type="button"
              class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-full text-navy-500 transition-colors hover:bg-navy-900 hover:text-white"
              aria-label="Quitar filtro de modalidad"
              @click="quitarModalidad"
            >
              <X class="h-3 w-3" aria-hidden="true" />
            </button>
          </span>

          <span
            v-if="idioma"
            class="inline-flex items-center gap-1 rounded-full border border-navy-200 bg-navy-50 py-0.5 pr-1 pl-2.5 text-[11px] font-semibold text-navy-800"
          >
            <Languages class="h-3 w-3" aria-hidden="true" />
            Idioma: {{ etiquetaDeIdioma(idioma) }}
            <button
              type="button"
              class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-full text-navy-500 transition-colors hover:bg-navy-900 hover:text-white"
              aria-label="Quitar filtro de idioma"
              @click="quitarIdioma"
            >
              <X class="h-3 w-3" aria-hidden="true" />
            </button>
          </span>

          <span
            v-for="habilidad in habilidadesSeleccionadas"
            :key="habilidad.id_habilidad"
            class="inline-flex items-center gap-1.5 rounded-full border border-acid-300 bg-acid-100 py-0.5 pr-1 pl-1.5 text-[11px] leading-5 font-semibold text-acid-800"
          >
            <TecnologiaLogo :nombre="habilidad.nombre" :tipo="habilidad.tipo" size="xs" />
            {{ habilidad.nombre }}
            <button
              type="button"
              class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-full text-acid-700 transition-colors hover:bg-acid-800 hover:text-white"
              :aria-label="`Quitar ${habilidad.nombre} del filtro`"
              @click="quitarTecnologia(habilidad.id_habilidad)"
            >
              <X class="h-3 w-3" aria-hidden="true" />
            </button>
          </span>

          <span
            v-if="tecnologiasSeleccionadas.length >= 2"
            class="text-[11px] font-medium text-ink-500"
          >
            · {{ modoTecnologias === 'all' ? 'deben coincidir todas' : 'basta con una' }}
          </span>

          <button
            type="button"
            class="ml-auto inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-navy-700 transition-colors hover:text-navy-950"
            @click="limpiarTodo"
          >
            <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
            Limpiar todo
          </button>
        </div>
      </div>
    </Card>

    <div v-if="cargando" class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <Card v-for="i in 4" :key="i">
        <Skeleton :lines="4" />
      </Card>
    </div>

    <EmptyState
      v-else-if="ofertas.length === 0"
      :title="hayFiltros ? 'No hay ofertas con esos filtros' : 'No se encontraron ofertas'"
      description="Prueba quitar alguna tecnología o limpiar los filtros; también puedes rastrear fuentes nuevas desde la sección de Fuentes."
      :icon="Briefcase"
    >
      <template v-if="hayFiltros" #action>
        <Button variant="secondary" size="sm" @click="limpiarTodo">
          <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
          Limpiar filtros
        </Button>
      </template>
    </EmptyState>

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
            <span class="inline-flex items-center gap-1.5">
              <Languages class="w-3.5 h-3.5" aria-hidden="true" />
              {{ etiquetasIdioma[oferta.idioma] ?? 'Otros' }}
            </span>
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
            <button
              v-for="hab in oferta.habilidades"
              :key="hab.id_habilidad"
              type="button"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border py-0.5 pr-2.5 pl-1.5 text-[11px] leading-5 font-semibold transition-all duration-200 active:scale-95"
              :class="
                esTecnologiaFiltrada(hab.id_habilidad)
                  ? 'border-acid-400 bg-acid-100 text-acid-800 shadow-[0_0_0_3px_rgb(201_241_95/0.22)]'
                  : tecnologiasSeleccionadas.length > 0
                    ? 'border-border bg-surface text-ink-400 opacity-60 hover:border-navy-300 hover:text-navy-800 hover:opacity-100'
                    : 'border-border bg-surface-muted text-ink-700 hover:border-navy-300 hover:bg-navy-50 hover:text-navy-900'
              "
              :title="
                esTecnologiaFiltrada(hab.id_habilidad)
                  ? `Quitar ${hab.nombre} del filtro`
                  : `Filtrar ofertas por ${hab.nombre}`
              "
              :aria-pressed="esTecnologiaFiltrada(hab.id_habilidad)"
              @click="alternarTecnologia(hab.id_habilidad)"
            >
              <TecnologiaLogo :nombre="hab.nombre" :tipo="hab.tipo" size="xs" />
              {{ hab.nombre }}
            </button>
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
          <Badge variant="neutral">
            <Languages class="w-3 h-3" aria-hidden="true" />
            {{ etiquetasIdioma[ofertaActiva.idioma] ?? 'Otros' }}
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
        <Button variant="secondary" size="sm" @click="handleGenerarCarta">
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
