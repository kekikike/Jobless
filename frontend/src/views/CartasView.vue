<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, type Component } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft,
  Briefcase,
  Check,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  CircleAlert,
  Clock,
  Copy,
  Download,
  ExternalLink,
  FileDown,
  FileText,
  HeartHandshake,
  Info,
  Languages,
  Maximize2,
  Pencil,
  Plus,
  RefreshCw,
  Scissors,
  Sparkles,
  Target,
  Trash2,
  WandSparkles,
  Zap,
} from 'lucide-vue-next'
import type {
  AccionRefinamientoCarta,
  BorradorCarta,
  CartaPresentacion,
  EnfasisCarta,
  IdiomaCarta,
  LongitudCarta,
  OfertaLaboral,
  ParametrosCartaIA,
  ProyectoPortafolio,
  TonoCarta,
} from '@/types/models'
import {
  actualizarCarta,
  crearCarta,
  eliminarCarta,
  generarBorradorCarta,
  listarCartas,
  refinarCartaIA,
} from '@/services/cartaService'
import { listarOfertas, obtenerOferta } from '@/services/ofertaService'
import { listarProyectos } from '@/services/proyectoService'
import { extractErrorMessage } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import {
  ETIQUETA_ENFASIS,
  ETIQUETA_IDIOMA,
  ETIQUETA_IDIOMA_OFERTA,
  ETIQUETA_LONGITUD,
  ETIQUETA_TONO,
  contarPalabras,
  formatearFechaCarta,
  slugArchivo,
} from '@/utils/cartas'
import { generarCartaPdf, nombreArchivoCarta } from '@/utils/cartaPdf'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Select from '@/components/ui/Select.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const { showSuccess, showError } = useToast()
const { getError, setFromError, clearField, clearAll } = useFormErrors()
const authStore = useAuthStore()
const route = useRoute()
const router = useRouter()

// ---------------------------------------------------------------------------
// Listado
// ---------------------------------------------------------------------------
const cartas = ref<CartaPresentacion[]>([])
const cargando = ref(false)
const copiadaId = ref<number | null>(null)
const exportandoPdfId = ref<number | null>(null)
const expandidas = ref<Set<number>>(new Set())
let copiaTimeout: number | undefined

const cartaAEliminar = ref<CartaPresentacion | null>(null)
const eliminando = ref(false)

async function cargar(): Promise<void> {
  cargando.value = true
  try {
    cartas.value = await listarCartas()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudieron cargar tus cartas de presentación.'))
  } finally {
    cargando.value = false
  }
}

function etiquetasCarta(carta: CartaPresentacion): string[] {
  const p = carta.parametros_ia
  if (!p) return []
  const etiquetas: string[] = []
  if (p.tono) etiquetas.push(`Tono ${ETIQUETA_TONO[p.tono] ?? p.tono}`)
  if (p.idioma) {
    const idioma =
      p.idioma === 'auto'
        ? carta.oferta?.idioma === 'en'
          ? 'Inglés'
          : 'Español'
        : (ETIQUETA_IDIOMA[p.idioma] ?? p.idioma)
    etiquetas.push(`Idioma ${idioma}`)
  }
  if (p.longitud) etiquetas.push(`Longitud ${ETIQUETA_LONGITUD[p.longitud] ?? p.longitud}`)
  if (p.enfasis) etiquetas.push(`Enfoque ${ETIQUETA_ENFASIS[p.enfasis] ?? p.enfasis}`)
  return etiquetas
}

function fechaCarta(carta: CartaPresentacion): string {
  return formatearFechaCarta(carta.fecha_edicion ?? carta.fecha_generacion ?? carta.created_at)
}

function urlVacante(carta: CartaPresentacion): string | null {
  const url = carta.oferta?.url_origen?.trim()
  return url && /^https?:\/\//i.test(url) ? url : null
}

function esContenidoLargo(carta: CartaPresentacion): boolean {
  return carta.contenido.length > 460 || carta.contenido.split('\n').length > 7
}

function alternarExpandida(id: number): void {
  const siguiente = new Set(expandidas.value)
  if (siguiente.has(id)) siguiente.delete(id)
  else siguiente.add(id)
  expandidas.value = siguiente
}

async function copiar(carta: CartaPresentacion): Promise<void> {
  try {
    await navigator.clipboard.writeText(carta.contenido)
  } catch {
    showError('No se pudo copiar el contenido al portapapeles.')
    return
  }
  copiadaId.value = carta.id_carta
  showSuccess('Contenido copiado al portapapeles.')
  window.clearTimeout(copiaTimeout)
  copiaTimeout = window.setTimeout(() => {
    if (copiadaId.value === carta.id_carta) copiadaId.value = null
  }, 1800)
}

function descargarBlob(blob: Blob, nombreArchivo: string): void {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = nombreArchivo
  document.body.appendChild(link)
  link.click()
  link.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

function exportarTxt(carta: CartaPresentacion): void {
  const blob = new Blob([`${carta.titulo}\n\n${carta.contenido}`], {
    type: 'text/plain;charset=utf-8',
  })
  descargarBlob(blob, `${slugArchivo(carta.titulo) || 'carta-presentacion'}.txt`)
}

async function exportarPdf(carta: CartaPresentacion): Promise<void> {
  if (exportandoPdfId.value !== null) return
  exportandoPdfId.value = carta.id_carta
  try {
    const blob = await generarCartaPdf({
      titulo: carta.titulo,
      contenido: carta.contenido,
      empresa: carta.oferta?.empresa ?? null,
      puesto: carta.oferta?.titulo ?? null,
      fecha: carta.fecha_edicion ?? carta.fecha_generacion ?? carta.created_at,
      autor: authStore.nombreCompleto || null,
    })
    descargarBlob(blob, nombreArchivoCarta(carta))
    showSuccess('Carta exportada en PDF.')
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo exportar la carta en PDF.'))
  } finally {
    exportandoPdfId.value = null
  }
}

function solicitarEliminar(carta: CartaPresentacion): void {
  cartaAEliminar.value = carta
}

async function confirmarEliminar(): Promise<void> {
  if (!cartaAEliminar.value) return
  eliminando.value = true
  try {
    await eliminarCarta(cartaAEliminar.value.id_carta)
    showSuccess('Carta eliminada.')
    cartaAEliminar.value = null
    await cargar()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la carta.'))
  } finally {
    eliminando.value = false
  }
}

// ---------------------------------------------------------------------------
// Edición y ajuste con IA
// ---------------------------------------------------------------------------
const modalAbierto = ref(false)
const guardando = ref(false)
const editandoId = ref<number | null>(null)
const resaltarIA = ref(false)
const propuestaRefinar = ref<BorradorCarta | null>(null)
const refinandoAccion = ref<AccionRefinamientoCarta | null>(null)
const parametrosAplicados = ref<ParametrosCartaIA | null>(null)
let resaltadoTimeout: number | undefined

const form = reactive({
  titulo: '',
  contenido: '',
  id_oferta: null as number | null,
})

const accionesRefinar: Array<{
  accion: AccionRefinamientoCarta
  label: string
  icon: Component
}> = [
  { accion: 'acortar', label: 'Acortar', icon: Scissors },
  { accion: 'ampliar', label: 'Ampliar', icon: Maximize2 },
  { accion: 'mas_tecnica', label: 'Más técnica', icon: Target },
  { accion: 'mas_cercana', label: 'Más cercana', icon: HeartHandshake },
  { accion: 'mas_directa', label: 'Más directa', icon: Zap },
  { accion: 'regenerar', label: 'Regenerar', icon: RefreshCw },
]

const RANGOS_LONGITUD: Record<LongitudCarta, { min: number; max: number }> = {
  corta: { min: 120, max: 160 },
  media: { min: 200, max: 250 },
}

function evaluarLongitud(
  palabras: number,
  longitud: LongitudCarta | null | undefined,
): { texto: string; ok: boolean } | null {
  if (!longitud) return null
  const rango = RANGOS_LONGITUD[longitud]
  if (!rango) return null
  const minOk = Math.floor(rango.min * 0.85)
  const maxOk = Math.ceil(rango.max * 1.2)
  if (palabras < minOk) {
    return { texto: `Por debajo del objetivo (${rango.min}–${rango.max})`, ok: false }
  }
  if (palabras > maxOk) {
    return { texto: `Por encima del objetivo (${rango.min}–${rango.max})`, ok: false }
  }
  return { texto: `En rango (${rango.min}–${rango.max})`, ok: true }
}

const palabrasEdit = computed(() => contarPalabras(form.contenido))
const parametrosEdicion = computed<ParametrosCartaIA | null>(
  () => cartas.value.find((c) => c.id_carta === editandoId.value)?.parametros_ia ?? null,
)
const estadoLongitudEdicion = computed(() =>
  evaluarLongitud(palabrasEdit.value, parametrosEdicion.value?.longitud ?? null),
)

function reiniciarEdicion(): void {
  clearAll()
  editandoId.value = null
  form.titulo = ''
  form.contenido = ''
  form.id_oferta = null
  propuestaRefinar.value = null
  refinandoAccion.value = null
  parametrosAplicados.value = null
  resaltarIA.value = false
  window.clearTimeout(resaltadoTimeout)
}

function abrirNueva(): void {
  reiniciarEdicion()
  modalAbierto.value = true
}

function abrirEditar(carta: CartaPresentacion, conIA = false): void {
  reiniciarEdicion()
  editandoId.value = carta.id_carta
  form.titulo = carta.titulo
  form.contenido = carta.contenido
  form.id_oferta = carta.id_oferta
  modalAbierto.value = true
  if (conIA) {
    resaltarIA.value = true
    resaltadoTimeout = window.setTimeout(() => {
      resaltarIA.value = false
    }, 1800)
  }
}

function cerrarEdicion(): void {
  modalAbierto.value = false
  reiniciarEdicion()
}

async function guardar(): Promise<void> {
  clearAll()
  guardando.value = true
  try {
    const payload = {
      titulo: form.titulo.trim(),
      contenido: form.contenido.trim(),
      id_oferta: form.id_oferta,
    }
    if (editandoId.value) {
      await actualizarCarta(
        editandoId.value,
        parametrosAplicados.value
          ? {
              ...payload,
              generada_con_ia: true,
              parametros_ia: parametrosAplicados.value,
            }
          : payload,
      )
      showSuccess('Carta actualizada.')
    } else {
      await crearCarta(payload)
      showSuccess('Carta guardada.')
    }
    modalAbierto.value = false
    reiniciarEdicion()
    await cargar()
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo guardar la carta.'))
    }
  } finally {
    guardando.value = false
  }
}

async function solicitarRefinamiento(accion: AccionRefinamientoCarta): Promise<void> {
  if (!editandoId.value || refinandoAccion.value) return
  refinandoAccion.value = accion
  propuestaRefinar.value = null
  try {
    const res = await refinarCartaIA(editandoId.value, accion)
    if (res.data.generada_con_ia) {
      propuestaRefinar.value = res.data
      showSuccess(res.message)
    } else {
      showError(res.data.advertencia ?? res.message)
    }
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo ajustar la carta con IA.'))
  } finally {
    refinandoAccion.value = null
  }
}

function aplicarPropuesta(): void {
  if (!propuestaRefinar.value) return
  form.contenido = propuestaRefinar.value.contenido
  parametrosAplicados.value = propuestaRefinar.value.parametros_ia
  propuestaRefinar.value = null
  showSuccess('Propuesta aplicada al editor. Guarda para conservar los cambios.')
}

// ---------------------------------------------------------------------------
// Generación con IA (2 pasos: configurar → revisar y guardar)
// ---------------------------------------------------------------------------
const modalGenerarIA = ref(false)
const pasoGeneracion = ref<1 | 2>(1)
const generandoIA = ref(false)
const guardandoBorrador = ref(false)
const cargandoOpciones = ref(false)
const ofertasDisponibles = ref<OfertaLaboral[]>([])
const proyectosDisponibles = ref<ProyectoPortafolio[]>([])
const borrador = ref<BorradorCarta | null>(null)
const tituloBorrador = ref('')
const contenidoBorrador = ref('')

const formIA = reactive<{
  id_oferta: string
  tono: TonoCarta
  idioma: IdiomaCarta
  longitud: LongitudCarta
  enfasis: EnfasisCarta
  id_proyecto: string
}>({
  id_oferta: '',
  tono: 'profesional',
  idioma: 'auto',
  longitud: 'media',
  enfasis: 'equilibrado',
  id_proyecto: '',
})

const opcionesOfertas = computed(() =>
  ofertasDisponibles.value.map((o) => ({
    value: String(o.id_oferta),
    label: `${o.titulo} — ${o.empresa}`,
  })),
)

const opcionesProyectos = computed(() =>
  proyectosDisponibles.value.map((p) => ({
    value: String(p.id_proyecto),
    label: p.tecnologias.length
      ? `${p.nombre} — ${p.tecnologias.slice(0, 3).join(', ')}`
      : p.nombre,
  })),
)

const opcionesTono = [
  { value: 'profesional', label: 'Profesional — formal y cordial' },
  { value: 'cercano', label: 'Cercano — humano y cálido' },
  { value: 'directo', label: 'Directo — conciso y orientado a resultados' },
]

const opcionesIdioma = [
  { value: 'auto', label: 'Automático (idioma de la vacante)' },
  { value: 'es', label: 'Español' },
  { value: 'en', label: 'Inglés' },
]

const opcionesLongitud = [
  { value: 'media', label: 'Media — 200 a 250 palabras' },
  { value: 'corta', label: 'Corta — 120 a 160 palabras' },
]

const opcionesEnfasis = [
  { value: 'equilibrado', label: 'Equilibrado — experiencia, skills y motivación' },
  { value: 'tecnico', label: 'Técnico — stack y logros técnicos' },
  { value: 'proyectos', label: 'Proyectos — portafolio y lo que demuestra' },
  { value: 'liderazgo', label: 'Liderazgo — iniciativa y trabajo en equipo' },
]

const ofertaSeleccionada = computed<OfertaLaboral | null>(
  () => ofertasDisponibles.value.find((o) => String(o.id_oferta) === formIA.id_oferta) ?? null,
)

const palabrasBorrador = computed(() => contarPalabras(contenidoBorrador.value))
const estadoLongitudBorrador = computed(() =>
  evaluarLongitud(
    palabrasBorrador.value,
    borrador.value?.parametros_ia?.longitud ?? formIA.longitud,
  ),
)
const etiquetasBorrador = computed(() => {
  const p = borrador.value?.parametros_ia
  if (!p) return []
  const etiquetas: string[] = []
  if (p.tono) etiquetas.push(`Tono ${ETIQUETA_TONO[p.tono] ?? p.tono}`)
  if (p.idioma) etiquetas.push(ETIQUETA_IDIOMA[p.idioma] ?? p.idioma)
  if (p.longitud) etiquetas.push(`Longitud ${ETIQUETA_LONGITUD[p.longitud] ?? p.longitud}`)
  if (p.enfasis) etiquetas.push(`Enfoque ${ETIQUETA_ENFASIS[p.enfasis] ?? p.enfasis}`)
  return etiquetas
})

function reiniciarGeneracion(): void {
  pasoGeneracion.value = 1
  borrador.value = null
  tituloBorrador.value = ''
  contenidoBorrador.value = ''
  formIA.id_oferta = ''
  formIA.tono = 'profesional'
  formIA.idioma = 'auto'
  formIA.longitud = 'media'
  formIA.enfasis = 'equilibrado'
  formIA.id_proyecto = ''
  clearAll()
}

function onTonoChange(valor: string): void {
  formIA.tono = valor as TonoCarta
  clearField('tono')
}

function onIdiomaChange(valor: string): void {
  formIA.idioma = valor as IdiomaCarta
  clearField('idioma')
}

function onLongitudChange(valor: string): void {
  formIA.longitud = valor as LongitudCarta
  clearField('longitud')
}

function onEnfasisChange(valor: string): void {
  formIA.enfasis = valor as EnfasisCarta
  clearField('enfasis')
}

async function cargarOpcionesGeneracion(idOferta?: number): Promise<void> {
  cargandoOpciones.value = true
  try {
    if (ofertasDisponibles.value.length === 0) {
      try {
        const [resOfertas, proyectos] = await Promise.all([
          listarOfertas({ page: 1, por_pagina: 50 }),
          listarProyectos().catch(() => []),
        ])
        ofertasDisponibles.value = resOfertas.data
        proyectosDisponibles.value = proyectos
      } catch (error) {
        showError(extractErrorMessage(error, 'No se pudieron cargar las ofertas disponibles.'))
      }
    } else if (proyectosDisponibles.value.length === 0) {
      listarProyectos()
        .then((proyectos) => {
          proyectosDisponibles.value = proyectos
        })
        .catch(() => {})
    }
    if (idOferta && !ofertasDisponibles.value.some((o) => o.id_oferta === idOferta)) {
      const oferta = await obtenerOferta(idOferta).catch(() => null)
      if (oferta) ofertasDisponibles.value = [oferta, ...ofertasDisponibles.value]
    }
  } finally {
    cargandoOpciones.value = false
  }
}

async function abrirGenerarIA(opciones?: { idOferta?: number; tono?: TonoCarta }): Promise<void> {
  reiniciarGeneracion()
  modalGenerarIA.value = true
  if (opciones?.tono) formIA.tono = opciones.tono
  await cargarOpcionesGeneracion(opciones?.idOferta)
  if (opciones?.idOferta) formIA.id_oferta = String(opciones.idOferta)
}

function cerrarGeneracion(): void {
  modalGenerarIA.value = false
  reiniciarGeneracion()
}

async function solicitarBorrador(): Promise<void> {
  clearAll()
  if (!formIA.id_oferta) {
    showError('Selecciona una oferta laboral para generar la carta.')
    return
  }
  generandoIA.value = true
  try {
    const res = await generarBorradorCarta({
      id_oferta: Number(formIA.id_oferta),
      tono: formIA.tono,
      idioma: formIA.idioma,
      longitud: formIA.longitud,
      enfasis: formIA.enfasis,
      id_proyecto: formIA.id_proyecto ? Number(formIA.id_proyecto) : null,
    })
    borrador.value = res.data
    tituloBorrador.value = res.data.titulo
    contenidoBorrador.value = res.data.contenido
    pasoGeneracion.value = 2
    if (!res.data.generada_con_ia) {
      showError(res.message)
    }
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo generar el borrador con IA.'))
    }
  } finally {
    generandoIA.value = false
  }
}

function regenerarBorrador(): void {
  void solicitarBorrador()
}

function volverAOpciones(): void {
  clearAll()
  pasoGeneracion.value = 1
}

function descartarBorrador(): void {
  cerrarGeneracion()
}

async function guardarBorrador(): Promise<void> {
  if (!borrador.value) return
  clearAll()
  guardandoBorrador.value = true
  try {
    await crearCarta({
      titulo: tituloBorrador.value.trim(),
      contenido: contenidoBorrador.value.trim(),
      id_oferta: Number(formIA.id_oferta) || null,
      generada_con_ia: borrador.value.generada_con_ia,
      parametros_ia: borrador.value.parametros_ia,
    })
    showSuccess('Carta guardada correctamente.')
    cerrarGeneracion()
    await cargar()
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo guardar la carta.'))
    }
  } finally {
    guardandoBorrador.value = false
  }
}

onMounted(async () => {
  await cargar()
  const idOfertaQuery = Number(route.query.oferta)
  if (Number.isInteger(idOfertaQuery) && idOfertaQuery > 0) {
    const tonoQuery =
      typeof route.query.tono === 'string' &&
      ['profesional', 'cercano', 'directo'].includes(route.query.tono)
        ? (route.query.tono as TonoCarta)
        : undefined
    await abrirGenerarIA({ idOferta: idOfertaQuery, tono: tonoQuery })
    void router.replace({ name: 'cartas' })
  }
})

onBeforeUnmount(() => {
  window.clearTimeout(copiaTimeout)
  window.clearTimeout(resaltadoTimeout)
})
</script>

<template>
  <div class="space-y-6">
    <PageHeader
      eyebrow="Documentos"
      title="Cartas de presentación"
      description="Genera borradores con IA a partir de tu perfil y la vacante, ajústalos a tu medida y expórtalos en PDF o texto."
    >
      <Button variant="secondary" size="sm" @click="abrirNueva">
        <Plus class="w-4 h-4" aria-hidden="true" />
        Nueva carta manual
      </Button>
      <Button variant="accent" size="sm" @click="abrirGenerarIA()">
        <Sparkles class="w-4 h-4" aria-hidden="true" />
        Generar con Gemini IA
      </Button>
    </PageHeader>

    <div v-if="cargando" class="space-y-4">
      <Card v-for="i in 2" :key="i"><Skeleton :lines="4" /></Card>
    </div>

    <EmptyState
      v-else-if="cartas.length === 0"
      title="Todavía no tienes cartas guardadas"
      description="Genera un borrador con IA a partir de una vacante, o redacta una carta manual."
      :icon="FileText"
    >
      <template #action>
        <div class="flex flex-wrap items-center justify-center gap-2">
          <Button variant="accent" size="sm" @click="abrirGenerarIA()">
            <Sparkles class="w-4 h-4" aria-hidden="true" />
            Generar con Gemini IA
          </Button>
          <Button variant="secondary" size="sm" @click="abrirNueva">
            <Plus class="w-4 h-4" aria-hidden="true" />
            Nueva carta manual
          </Button>
        </div>
      </template>
    </EmptyState>

    <div v-else class="space-y-4">
      <Card
        v-for="(carta, index) in cartas"
        :key="carta.id_carta"
        no-padding
        class="section-reveal relative overflow-hidden"
        :style="{ animationDelay: `${Math.min(index, 6) * 50}ms` }"
      >
        <span
          class="absolute inset-y-0 left-0 w-1.5 bg-gradient-to-b from-navy-800 via-navy-500 to-acid-300"
          aria-hidden="true"
        />
        <div class="space-y-4 p-5 pl-6 sm:p-6 sm:pl-7">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3.5 min-w-0">
              <span
                class="inline-flex items-center justify-center w-10 h-10 rounded-[var(--radius-md)] bg-navy-100 text-navy-800 shrink-0"
                aria-hidden="true"
              >
                <FileText class="w-[18px] h-[18px]" />
              </span>
              <div class="space-y-1.5 min-w-0">
                <h2 class="font-display text-lg font-bold text-navy-950 leading-snug">
                  {{ carta.titulo }}
                </h2>
                <div class="flex flex-wrap items-center gap-1.5">
                  <Badge :variant="carta.generada_con_ia ? 'acid' : 'neutral'">
                    <Sparkles v-if="carta.generada_con_ia" class="w-3 h-3" aria-hidden="true" />
                    {{ carta.generada_con_ia ? 'Generada con Gemini IA' : 'Manual' }}
                  </Badge>
                  <Badge
                    v-for="etiqueta in etiquetasCarta(carta)"
                    :key="etiqueta"
                    variant="navy"
                  >
                    {{ etiqueta }}
                  </Badge>
                </div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-500">
                  <span v-if="carta.oferta" class="inline-flex items-center gap-1 min-w-0">
                    <Briefcase class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ carta.oferta.titulo }} · {{ carta.oferta.empresa }}</span>
                  </span>
                  <span v-if="fechaCarta(carta)" class="inline-flex items-center gap-1">
                    <Clock class="w-3.5 h-3.5" aria-hidden="true" />
                    {{ fechaCarta(carta) }}
                  </span>
                  <a
                    v-if="urlVacante(carta)"
                    :href="urlVacante(carta) ?? undefined"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-semibold text-navy-700 hover:text-navy-900 hover:underline"
                  >
                    Ver vacante
                    <ExternalLink class="w-3 h-3" aria-hidden="true" />
                  </a>
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
              <Button variant="secondary" size="sm" @click="copiar(carta)">
                <Check
                  v-if="copiadaId === carta.id_carta"
                  class="w-3.5 h-3.5 text-success-text"
                  aria-hidden="true"
                />
                <Copy v-else class="w-3.5 h-3.5" aria-hidden="true" />
                {{ copiadaId === carta.id_carta ? '¡Copiado!' : 'Copiar' }}
              </Button>
              <Button
                variant="secondary"
                size="sm"
                :loading="exportandoPdfId === carta.id_carta"
                :disabled="exportandoPdfId !== null && exportandoPdfId !== carta.id_carta"
                @click="exportarPdf(carta)"
              >
                <FileDown v-if="exportandoPdfId !== carta.id_carta" class="w-3.5 h-3.5" aria-hidden="true" />
                Exportar PDF
              </Button>
              <Button variant="secondary" size="sm" @click="exportarTxt(carta)">
                <Download class="w-3.5 h-3.5" aria-hidden="true" />
                .txt
              </Button>
              <Button variant="accent" size="sm" @click="abrirEditar(carta, true)">
                <WandSparkles class="w-3.5 h-3.5" aria-hidden="true" />
                Ajustar con IA
              </Button>
              <Button
                variant="ghost"
                size="sm"
                aria-label="Editar carta"
                title="Editar carta"
                @click="abrirEditar(carta)"
              >
                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
              </Button>
              <Button
                variant="ghost"
                size="sm"
                class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
                aria-label="Eliminar carta"
                title="Eliminar carta"
                @click="solicitarEliminar(carta)"
              >
                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
              </Button>
            </div>
          </div>

          <div>
            <p
              class="whitespace-pre-line text-sm text-ink-700 bg-surface-muted/50 border border-border rounded-[var(--radius-md)] p-4 leading-relaxed"
              :class="expandidas.has(carta.id_carta) ? '' : 'line-clamp-5'"
            >
              {{ carta.contenido }}
            </p>
            <button
              v-if="esContenidoLargo(carta)"
              type="button"
              class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-navy-700 hover:text-navy-900 cursor-pointer"
              @click="alternarExpandida(carta.id_carta)"
            >
              {{ expandidas.has(carta.id_carta) ? 'Mostrar menos' : 'Ver carta completa' }}
              <ChevronUp v-if="expandidas.has(carta.id_carta)" class="w-3.5 h-3.5" aria-hidden="true" />
              <ChevronDown v-else class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
          </div>
        </div>
      </Card>
    </div>

    <!-- Editar / Nueva carta manual -->
    <Modal
      :open="modalAbierto"
      :title="editandoId ? 'Editar carta de presentación' : 'Nueva carta de presentación'"
      size="lg"
      @close="cerrarEdicion"
    >
      <div class="space-y-4">
        <div
          v-if="editandoId"
          class="rounded-[var(--radius-md)] border p-3.5 space-y-3 transition-all duration-300"
          :class="
            resaltarIA
              ? 'border-acid-400 bg-acid-50 ring-2 ring-acid-200'
              : 'border-border bg-navy-50/60'
          "
        >
          <div>
            <p class="text-xs font-semibold text-navy-900 flex items-center gap-1.5">
              <WandSparkles class="w-3.5 h-3.5 text-navy-700" aria-hidden="true" />
              Ajustar con IA
            </p>
            <p class="text-[11px] text-ink-500 mt-0.5">
              Gemini propone una versión nueva sin tocar tu carta. Revísala y aplícala solo si te
              convence.
            </p>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <Button
              v-for="accion in accionesRefinar"
              :key="accion.accion"
              variant="secondary"
              size="xs"
              :loading="refinandoAccion === accion.accion"
              :disabled="refinandoAccion !== null && refinandoAccion !== accion.accion"
              @click="solicitarRefinamiento(accion.accion)"
            >
              <component
                :is="accion.icon"
                v-if="refinandoAccion !== accion.accion"
                class="w-3 h-3"
                aria-hidden="true"
              />
              {{ accion.label }}
            </Button>
          </div>
          <p v-if="refinandoAccion" class="text-[11px] text-ink-500 flex items-center gap-1.5">
            <RefreshCw class="w-3 h-3 animate-spin" aria-hidden="true" />
            Redactando propuesta con Gemini…
          </p>
          <div
            v-if="propuestaRefinar"
            class="rounded-[var(--radius-sm)] bg-surface border border-border p-3 space-y-2.5"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex flex-wrap items-center gap-1.5">
                <Badge variant="acid">
                  <Sparkles class="w-3 h-3" aria-hidden="true" />
                  Propuesta de la IA
                </Badge>
                <span class="text-[11px] text-ink-500 tabular-nums">
                  {{ contarPalabras(propuestaRefinar.contenido) }} palabras
                </span>
              </div>
              <div class="flex items-center gap-1.5">
                <Button variant="ghost" size="xs" @click="propuestaRefinar = null">
                  Descartar
                </Button>
                <Button variant="primary" size="xs" @click="aplicarPropuesta">
                  <Check class="w-3 h-3" aria-hidden="true" />
                  Aplicar propuesta
                </Button>
              </div>
            </div>
            <p
              v-if="propuestaRefinar.advertencia"
              class="text-xs text-warning-text bg-warning-bg border border-warning-border rounded-[var(--radius-sm)] px-2.5 py-1.5"
            >
              {{ propuestaRefinar.advertencia }}
            </p>
            <p
              class="whitespace-pre-line text-xs text-ink-700 max-h-60 overflow-y-auto leading-relaxed"
            >
              {{ propuestaRefinar.contenido }}
            </p>
            <p class="text-[11px] text-ink-500">
              Al aplicarla se reemplaza el texto del editor; pulsa «Guardar» para conservarla.
            </p>
          </div>
        </div>

        <form id="form-carta" class="space-y-4" @submit.prevent="guardar">
          <Input
            v-model="form.titulo"
            label="Título"
            placeholder="Ej. Carta para Full Stack Developer — AndesCloud"
            :maxlength="200"
            :error="getError('titulo')"
            required
            @input="clearField('titulo')"
          />
          <div class="space-y-1.5">
            <Textarea
              v-model="form.contenido"
              label="Contenido"
              :rows="11"
              placeholder="Redacta o ajusta el contenido de tu carta..."
              :maxlength="10000"
              :error="getError('contenido')"
              required
              @input="clearField('contenido')"
            />
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <span class="text-ink-500 tabular-nums">{{ palabrasEdit }} palabras</span>
              <span
                v-if="estadoLongitudEdicion"
                class="inline-flex items-center gap-1 font-semibold tabular-nums"
                :class="estadoLongitudEdicion.ok ? 'text-success-text' : 'text-warning-text'"
              >
                <CheckCircle2
                  v-if="estadoLongitudEdicion.ok"
                  class="w-3.5 h-3.5"
                  aria-hidden="true"
                />
                <CircleAlert v-else class="w-3.5 h-3.5" aria-hidden="true" />
                {{ estadoLongitudEdicion.texto }}
              </span>
            </div>
          </div>
        </form>
      </div>
      <template #footer>
        <Button variant="secondary" size="sm" @click="cerrarEdicion">Cancelar</Button>
        <Button type="submit" form="form-carta" size="sm" :loading="guardando">Guardar</Button>
      </template>
    </Modal>

    <!-- Generar con IA: paso 1 configurar, paso 2 revisar y guardar -->
    <Modal
      :open="modalGenerarIA"
      :title="
        pasoGeneracion === 1
          ? 'Generar carta con Gemini IA'
          : 'Revisa tu borrador antes de guardar'
      "
      :description="
        pasoGeneracion === 1
          ? 'Elige la vacante y el enfoque. La IA usará tu perfil, habilidades, proyectos y la descripción del puesto.'
          : 'Edita el texto si lo necesitas. Nada se guarda hasta que pulses «Guardar carta».'
      "
      size="lg"
      @close="cerrarGeneracion"
    >
      <ol class="flex items-center gap-2 text-[11px] font-semibold mb-4" aria-label="Pasos">
        <li
          class="flex items-center gap-1.5"
          :class="pasoGeneracion === 1 ? 'text-navy-900' : 'text-ink-500'"
        >
          <span
            class="inline-flex items-center justify-center w-5 h-5 rounded-full"
            :class="pasoGeneracion === 1 ? 'bg-navy-900 text-white' : 'bg-acid-300 text-navy-950'"
          >
            1
          </span>
          Configurar
        </li>
        <span class="h-px flex-1 bg-border" aria-hidden="true" />
        <li
          class="flex items-center gap-1.5"
          :class="pasoGeneracion === 2 ? 'text-navy-900' : 'text-ink-400'"
        >
          <span
            class="inline-flex items-center justify-center w-5 h-5 rounded-full"
            :class="
              pasoGeneracion === 2 ? 'bg-navy-900 text-white' : 'bg-surface-muted text-ink-500'
            "
          >
            2
          </span>
          Revisar y guardar
        </li>
      </ol>

      <form
        v-if="pasoGeneracion === 1"
        id="form-carta-ia"
        class="space-y-4"
        @submit.prevent="solicitarBorrador"
      >
        <div class="space-y-1.5">
          <Select
            v-model="formIA.id_oferta"
            label="Oferta laboral objetivo"
            :options="opcionesOfertas"
            :placeholder="
              cargandoOpciones
                ? 'Cargando ofertas…'
                : ofertasDisponibles.length
                  ? 'Selecciona una vacante'
                  : 'No hay ofertas disponibles'
            "
            :error="getError('id_oferta')"
            :disabled="cargandoOpciones"
            required
            @change="clearField('id_oferta')"
          />
          <p
            v-if="ofertaSeleccionada"
            class="text-[11px] text-ink-500 flex flex-wrap items-center gap-x-3 gap-y-0.5"
          >
            <span class="inline-flex items-center gap-1">
              <Briefcase class="w-3 h-3" aria-hidden="true" />
              {{ ofertaSeleccionada.empresa }} · {{ ofertaSeleccionada.titulo }}
            </span>
            <span class="inline-flex items-center gap-1">
              <Languages class="w-3 h-3" aria-hidden="true" />
              {{ ETIQUETA_IDIOMA_OFERTA[ofertaSeleccionada.idioma] ?? ofertaSeleccionada.idioma }}
            </span>
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <Select
            label="Tono de redacción"
            :model-value="formIA.tono"
            :options="opcionesTono"
            :error="getError('tono')"
            required
            @update:model-value="onTonoChange"
          />
          <Select
            label="Idioma de la carta"
            :model-value="formIA.idioma"
            :options="opcionesIdioma"
            :error="getError('idioma')"
            :hint="
              formIA.idioma === 'auto'
                ? 'Usará el idioma de la vacante (español si es otro).'
                : undefined
            "
            required
            @update:model-value="onIdiomaChange"
          />
          <Select
            label="Longitud"
            :model-value="formIA.longitud"
            :options="opcionesLongitud"
            :error="getError('longitud')"
            required
            @update:model-value="onLongitudChange"
          />
          <Select
            label="Enfoque principal"
            :model-value="formIA.enfasis"
            :options="opcionesEnfasis"
            :error="getError('enfasis')"
            required
            @update:model-value="onEnfasisChange"
          />
        </div>

        <Select
          v-model="formIA.id_proyecto"
          label="Proyecto a destacar (opcional)"
          :options="opcionesProyectos"
          placeholder="Selección automática según la vacante"
          placeholder-selectable
          :error="getError('id_proyecto')"
          :hint="
            proyectosDisponibles.length
              ? 'Si no eliges, la IA destaca los proyectos con más tecnologías en común.'
              : 'Aún no tienes proyectos en tu portafolio; puedes agregarlos en Perfil.'
          "
          @change="clearField('id_proyecto')"
        />

        <p
          class="text-[11px] text-ink-500 flex items-start gap-1.5 rounded-[var(--radius-sm)] bg-surface-muted/60 border border-border px-3 py-2"
        >
          <Info class="w-3.5 h-3.5 mt-0.5 shrink-0 text-navy-600" aria-hidden="true" />
          Solo se usan datos verídicos de tu perfil y del portafolio. Si Gemini no responde, se
          ofrecerá una plantilla base editable.
        </p>
      </form>

      <div v-else-if="borrador" class="space-y-4">
        <div
          v-if="!borrador.generada_con_ia || borrador.advertencia"
          class="flex items-start gap-2 rounded-[var(--radius-md)] border border-warning-border bg-warning-bg px-3.5 py-3 text-xs text-warning-text"
        >
          <CircleAlert class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
          <div class="space-y-0.5">
            <p class="font-semibold">Borrador con plantilla base</p>
            <p>
              {{
                borrador.advertencia ??
                'Gemini no estuvo disponible; revisa y personaliza el texto antes de guardarlo.'
              }}
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
          <Badge :variant="borrador.generada_con_ia ? 'acid' : 'neutral'">
            <Sparkles
              v-if="borrador.generada_con_ia"
              class="w-3 h-3"
              aria-hidden="true"
            />
            {{ borrador.generada_con_ia ? 'Generada con Gemini IA' : 'Plantilla base' }}
          </Badge>
          <Badge v-for="etiqueta in etiquetasBorrador" :key="etiqueta" variant="navy">
            {{ etiqueta }}
          </Badge>
        </div>

        <Input
          v-model="tituloBorrador"
          label="Título"
          placeholder="Título para identificar la carta"
          :maxlength="200"
          :error="getError('titulo')"
          required
          @input="clearField('titulo')"
        />

        <div class="space-y-1.5">
          <Textarea
            v-model="contenidoBorrador"
            label="Contenido de la carta"
            :rows="13"
            :maxlength="10000"
            :error="getError('contenido')"
            required
            @input="clearField('contenido')"
          />
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <span class="text-ink-500 tabular-nums">{{ palabrasBorrador }} palabras</span>
            <span
              v-if="estadoLongitudBorrador"
              class="inline-flex items-center gap-1 font-semibold tabular-nums"
              :class="estadoLongitudBorrador.ok ? 'text-success-text' : 'text-warning-text'"
            >
              <CheckCircle2
                v-if="estadoLongitudBorrador.ok"
                class="w-3.5 h-3.5"
                aria-hidden="true"
              />
              <CircleAlert v-else class="w-3.5 h-3.5" aria-hidden="true" />
              {{ estadoLongitudBorrador.texto }}
            </span>
          </div>
        </div>
      </div>

      <template #footer>
        <template v-if="pasoGeneracion === 1">
          <Button variant="secondary" size="sm" @click="cerrarGeneracion">Cancelar</Button>
          <Button
            type="submit"
            form="form-carta-ia"
            variant="accent"
            size="sm"
            :loading="generandoIA"
            :disabled="cargandoOpciones"
          >
            <Sparkles v-if="!generandoIA" class="w-3.5 h-3.5" aria-hidden="true" />
            {{ generandoIA ? 'Redactando…' : 'Generar borrador' }}
          </Button>
        </template>
        <template v-else>
          <Button
            variant="ghost"
            size="sm"
            class="sm:mr-auto"
            :disabled="generandoIA || guardandoBorrador"
            @click="volverAOpciones"
          >
            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
            Opciones
          </Button>
          <Button
            variant="secondary"
            size="sm"
            :loading="generandoIA"
            :disabled="guardandoBorrador"
            @click="regenerarBorrador"
          >
            <RefreshCw v-if="!generandoIA" class="w-3.5 h-3.5" aria-hidden="true" />
            Regenerar
          </Button>
          <Button
            variant="secondary"
            size="sm"
            :disabled="generandoIA || guardandoBorrador"
            @click="descartarBorrador"
          >
            Descartar
          </Button>
          <Button
            variant="primary"
            size="sm"
            :loading="guardandoBorrador"
            :disabled="generandoIA"
            @click="guardarBorrador"
          >
            <Check v-if="!guardandoBorrador" class="w-3.5 h-3.5" aria-hidden="true" />
            Guardar carta
          </Button>
        </template>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="Boolean(cartaAEliminar)"
      title="Eliminar carta de presentación"
      :description="`¿Seguro que deseas eliminar «${cartaAEliminar?.titulo ?? ''}»? Esta acción no se puede deshacer.`"
      :loading="eliminando"
      @close="cartaAEliminar = null"
      @confirm="confirmarEliminar"
    />
  </div>
</template>
