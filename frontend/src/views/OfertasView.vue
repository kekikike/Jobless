<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  Briefcase,
  CheckCircle2,
  ExternalLink,
  FileText,
  MapPin,
  Search,
  Send,
  Sparkles,
  AlertTriangle,
} from 'lucide-vue-next'
import type { AnalisisAfinidad, CartaPresentacion, Habilidad, ModalidadOferta, OfertaLaboral } from '@/types/models'
import { analizarAfinidad, listarOfertas } from '@/services/ofertaService'
import { generarCartaIA, listarCartas } from '@/services/cartaService'
import { crearPostulacion } from '@/services/postulacionService'
import { habilidadService } from '@/services/habilidadService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import AppLayout from '@/layouts/AppLayout.vue'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Skeleton from '@/components/ui/Skeleton.vue'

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
const generandoCarta = ref(false)
const postulando = ref(false)

const etiquetasModalidad: Record<ModalidadOferta, string> = {
  remoto: 'Remoto',
  local: 'Local',
  hibrido: 'Híbrido',
  freelance: 'Freelance',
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
    listarCartas().then((c) => { cartasUsuario.value = c }).catch(() => {}),
  ])
}

async function ejecutarAnalisis(forzarIA: boolean): Promise<void> {
  if (!ofertaActiva.value) return
  cargandoAnalisis.value = true
  try {
    analisis.value = await analizarAfinidad(ofertaActiva.value.id_oferta, forzarIA)
    if (forzarIA) {
      showSuccess('Análisis enriquecido con Gemini IA.')
    }
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo calcular la afinidad con esta vacante.'))
  } finally {
    cargandoAnalisis.value = false
  }
}

async function handleGenerarCarta(): Promise<void> {
  if (!ofertaActiva.value) return
  generandoCarta.value = true
  try {
    const res = await generarCartaIA(ofertaActiva.value.id_oferta, 'profesional')
    showSuccess(res.message)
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

onMounted(async () => {
  await Promise.all([
    cargarOfertas(1),
    habilidadService.buscarCatalogo().then((h) => { catalogoHabilidades.value = h }).catch(() => {}),
  ])
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-2 border-b border-border">
        <div class="space-y-1">
          <h1 class="text-2xl font-semibold text-navy-900 tracking-[-0.02em]">
            Ofertas laborales tech
          </h1>
          <p class="text-sm text-ink-500">
            Explora vacantes centralizadas, analiza tu afinidad con IA y postula en un clic.
          </p>
        </div>
        <Badge variant="navy" class="self-start sm:self-auto tabular-nums">
          {{ totalOfertas }} vacantes vigentes
        </Badge>
      </header>

      <Card>
        <form
          class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end"
          @submit.prevent="cargarOfertas(1)"
        >
          <div class="sm:col-span-2">
            <Input
              v-model="buscar"
              label="Buscar por cargo, empresa o tecnología"
              placeholder="Ej. Laravel, Vue, Python, Fintech..."
            />
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-700 mb-1.5">Modalidad</label>
            <select
              v-model="modalidad"
              class="w-full h-10 px-3 text-sm bg-surface border border-border-strong rounded-[var(--radius-md)] text-ink-900"
            >
              <option value="">Todas</option>
              <option value="remoto">Remoto</option>
              <option value="hibrido">Híbrido</option>
              <option value="local">Local</option>
              <option value="freelance">Freelance</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-medium text-ink-700 mb-1.5">Tecnología</label>
            <select
              v-model="idHabilidad"
              class="w-full h-10 px-3 text-sm bg-surface border border-border-strong rounded-[var(--radius-md)] text-ink-900"
            >
              <option value="">Todas</option>
              <option
                v-for="hab in catalogoHabilidades"
                :key="hab.id_habilidad"
                :value="hab.id_habilidad"
              >
                {{ hab.nombre }}
              </option>
            </select>
          </div>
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
      />

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <Card
          v-for="oferta in ofertas"
          :key="oferta.id_oferta"
          class="flex flex-col justify-between hover:border-navy-700 transition-colors"
        >
          <div class="space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <h2 class="text-base font-semibold text-navy-900 leading-snug">
                  {{ oferta.titulo }}
                </h2>
                <p class="text-sm text-ink-700 font-medium mt-0.5 flex items-center gap-1.5">
                  <Briefcase class="w-3.5 h-3.5 text-ink-400" />
                  {{ oferta.empresa }}
                </p>
              </div>
              <Badge :variant="oferta.modalidad === 'remoto' ? 'success' : 'navy'">
                {{ etiquetasModalidad[oferta.modalidad] }}
              </Badge>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs text-ink-500">
              <span v-if="oferta.ubicacion" class="inline-flex items-center gap-1">
                <MapPin class="w-3.5 h-3.5" />
                {{ oferta.ubicacion }}
              </span>
              <span v-if="oferta.salario" class="font-medium text-ink-900">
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

            <div class="flex items-center justify-between gap-2 pt-3 border-t border-border">
              <a
                v-if="oferta.url_origen"
                :href="oferta.url_origen"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-xs text-ink-600 hover:text-navy-900 hover:underline"
              >
                Fuente original
                <ExternalLink class="w-3 h-3" />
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

      <div v-if="ultimaPagina > 1" class="flex items-center justify-center gap-2 pt-2">
        <Button
          variant="secondary"
          size="sm"
          :disabled="paginaActual <= 1"
          @click="cargarOfertas(paginaActual - 1)"
        >
          Anterior
        </Button>
        <span class="text-xs text-ink-600 tabular-nums">
          Página {{ paginaActual }} de {{ ultimaPagina }}
        </span>
        <Button
          variant="secondary"
          size="sm"
          :disabled="paginaActual >= ultimaPagina"
          @click="cargarOfertas(paginaActual + 1)"
        >
          Siguiente
        </Button>
      </div>

      <Modal
        :open="Boolean(ofertaActiva)"
        :title="ofertaActiva?.titulo ?? ''"
        :description="ofertaActiva ? `${ofertaActiva.empresa} · ${etiquetasModalidad[ofertaActiva.modalidad]}` : ''"
        size="lg"
        @close="ofertaActiva = null"
      >
        <div v-if="ofertaActiva" class="space-y-5">
          <div class="space-y-2 text-sm text-ink-700">
            <p class="leading-relaxed">{{ ofertaActiva.descripcion }}</p>
            <div v-if="ofertaActiva.requisitos" class="p-3 rounded-[var(--radius-md)] bg-surface-muted/70 border border-border">
              <p class="text-xs font-semibold text-navy-900 uppercase tracking-wide mb-1">Requisitos</p>
              <p class="text-xs text-ink-700 leading-relaxed">{{ ofertaActiva.requisitos }}</p>
            </div>
          </div>

          <section class="p-4 rounded-[var(--radius-md)] border border-navy-100 bg-navy-50/40 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h4 class="text-sm font-semibold text-navy-900 flex items-center gap-2">
                <Sparkles class="w-4 h-4 text-navy-800" />
                Análisis de afinidad y brechas (IA)
              </h4>
              <Button
                variant="secondary"
                size="sm"
                :loading="cargandoAnalisis"
                @click="ejecutarAnalisis(true)"
              >
                <Sparkles class="w-3.5 h-3.5" />
                {{ analisis?.usado_llm ? 'Re-analizar con Gemini' : 'Enriquecer con Gemini' }}
              </Button>
            </div>

            <Skeleton v-if="cargandoAnalisis && !analisis" :lines="3" />

            <div v-else-if="analisis" class="space-y-3">
              <div class="flex items-center justify-between text-sm">
                <span class="font-medium text-ink-700">Afinidad con tu CV</span>
                <Badge :variant="analisis.porcentaje_afinidad >= 70 ? 'success' : 'warning'" class="tabular-nums">
                  {{ analisis.porcentaje_afinidad }}%
                </Badge>
              </div>
              <div class="w-full h-2 bg-surface rounded-full overflow-hidden border border-border">
                <div
                  class="h-full bg-navy-800 transition-all"
                  :style="{ width: `${analisis.porcentaje_afinidad}%` }"
                />
              </div>

              <p v-if="analisis.resumen_ia" class="text-xs text-ink-800 bg-surface p-3 rounded-[var(--radius-sm)] border border-border leading-relaxed">
                {{ analisis.resumen_ia }}
              </p>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                  <p class="text-xs font-semibold text-success-text flex items-center gap-1">
                    <CheckCircle2 class="w-3.5 h-3.5" />
                    Coincides en ({{ analisis.habilidades_coincidentes.length }})
                  </p>
                  <div class="flex flex-wrap gap-1">
                    <Badge
                      v-for="s in analisis.habilidades_coincidentes"
                      :key="s"
                      variant="success"
                    >
                      {{ s }}
                    </Badge>
                    <span v-if="!analisis.habilidades_coincidentes.length" class="text-xs text-ink-500">
                      Agrega habilidades en Mi Perfil.
                    </span>
                  </div>
                </div>

                <div class="space-y-1.5">
                  <p class="text-xs font-semibold text-warning-text flex items-center gap-1">
                    <AlertTriangle class="w-3.5 h-3.5" />
                    Brechas por reforzar ({{ analisis.habilidades_faltantes.length }})
                  </p>
                  <div class="flex flex-wrap gap-1">
                    <Badge
                      v-for="s in analisis.habilidades_faltantes"
                      :key="s"
                      variant="warning"
                    >
                      {{ s }}
                    </Badge>
                    <span v-if="!analisis.habilidades_faltantes.length" class="text-xs text-ink-500">
                      ¡Cumples con todas las tecnologías clave!
                    </span>
                  </div>
                </div>
              </div>

              <div v-if="analisis.proyectos_sugeridos.length" class="pt-2 border-t border-border">
                <p class="text-xs font-semibold text-navy-900 mb-1.5">
                  Proyectos de tu portafolio sugeridos para destacar:
                </p>
                <ul class="space-y-1">
                  <li
                    v-for="p in analisis.proyectos_sugeridos"
                    :key="p.id_proyecto"
                    class="text-xs text-ink-700 flex items-center justify-between bg-surface px-2.5 py-1.5 rounded border border-border"
                  >
                    <span class="font-medium">{{ p.titulo }}</span>
                    <Badge variant="navy">{{ p.coincidencias }} coincidencias</Badge>
                  </li>
                </ul>
              </div>
            </div>
          </section>
        </div>

        <div v-if="ofertaActiva && cartasUsuario.length" class="mt-4 pt-3 border-t border-border">
          <label class="block text-xs font-medium text-ink-700 mb-1.5">
            Vincular carta de presentación al postular (opcional — RF-19)
          </label>
          <select
            v-model="cartaSeleccionada"
            class="w-full h-9 px-3 text-xs bg-surface border border-border-strong rounded-[var(--radius-md)] text-ink-900"
          >
            <option value="">Sin carta adjunta</option>
            <option v-for="c in cartasUsuario" :key="c.id_carta" :value="c.id_carta">
              {{ c.titulo }}
            </option>
          </select>
        </div>

        <template #footer>
          <Button variant="secondary" size="sm" @click="ofertaActiva = null">Cerrar</Button>
          <Button variant="secondary" size="sm" :loading="generandoCarta" @click="handleGenerarCarta">
            <FileText class="w-3.5 h-3.5" />
            Generar carta con IA
          </Button>
          <Button size="sm" :loading="postulando" @click="handlePostular">
            <Send class="w-3.5 h-3.5" />
            Postular (Kanban)
          </Button>
        </template>
      </Modal>
    </div>
  </AppLayout>
</template>
