<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { AlertCircle, CheckCircle2, Globe, Play, Plus, RefreshCw, Trash2 } from 'lucide-vue-next'
import type { FuentePortal, RegistroError } from '@/types/models'
import {
  actualizarFuente,
  crearFuente,
  ejecutarFuentes,
  eliminarFuente,
  ingerirUrl,
  listarErrores,
  listarFuentes,
  listarTareas,
  resolverError,
  type TareaIngestaItem,
} from '@/services/fuenteService'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { toneTile } from '@/utils/tones'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Modal from '@/components/ui/Modal.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import ToggleSwitch from '@/components/ui/ToggleSwitch.vue'
import CheckboxField from '@/components/ui/CheckboxField.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const { showSuccess, showError } = useToast()
const { getError, setFromError, clearField, clearAll } = useFormErrors()

const fuentes = ref<FuentePortal[]>([])
const errores = ref<RegistroError[]>([])
const tareas = ref<TareaIngestaItem[]>([])
const cargando = ref(false)
const rastreandoUrl = ref(false)
const ejecutandoLote = ref(false)
const modalFuente = ref(false)
const guardandoFuente = ref(false)

const fuenteAEliminar = ref<FuentePortal | null>(null)
const eliminandoFuente = ref(false)

const urlDirecta = ref('')
const usarIAEnUrl = ref(true)

const nuevaFuente = reactive({
  nombre: '',
  url_base: '',
  frecuencia_minutos: 1440,
})

async function cargarTodo(): Promise<void> {
  cargando.value = true
  try {
    const [f, e, t] = await Promise.all([listarFuentes(), listarErrores(), listarTareas()])
    fuentes.value = f
    errores.value = e
    tareas.value = t
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar el módulo de fuentes e ingesta.'))
  } finally {
    cargando.value = false
  }
}

async function handleRastrearUrl(): Promise<void> {
  if (!urlDirecta.value.trim()) return
  rastreandoUrl.value = true
  try {
    const res = await ingerirUrl({
      url: urlDirecta.value.trim(),
      usar_ia: usarIAEnUrl.value,
    })
    showSuccess(res.message)
    urlDirecta.value = ''
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'Error al rastrear la URL con Firecrawl.'))
    await cargarTodo()
  } finally {
    rastreandoUrl.value = false
  }
}

async function handleEjecutarFuentes(idFuente?: number): Promise<void> {
  ejecutandoLote.value = true
  try {
    const res = await ejecutarFuentes(idFuente)
    const resumenTexto = `Ingesta completada: ${res.extraidas} extraídas, ${res.creadas} nuevas, ${res.duplicadas} duplicadas, ${res.errores} errores.`
    if (res.errores > 0) {
      showError(`${resumenTexto} Revisa el panel de Monitoreo abajo.`)
    } else {
      showSuccess(resumenTexto)
    }
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo ejecutar la ingesta programada.'))
  } finally {
    ejecutandoLote.value = false
  }
}

async function handleCrearFuente(): Promise<void> {
  clearAll()
  guardandoFuente.value = true
  try {
    await crearFuente({
      nombre: nuevaFuente.nombre.trim(),
      url_base: nuevaFuente.url_base.trim(),
      activa: true,
      frecuencia_minutos: Number(nuevaFuente.frecuencia_minutos) || 1440,
    })
    showSuccess('Fuente registrada correctamente.')
    modalFuente.value = false
    nuevaFuente.nombre = ''
    nuevaFuente.url_base = ''
    await cargarTodo()
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo registrar la fuente.'))
    }
  } finally {
    guardandoFuente.value = false
  }
}

async function handleToggleFuente(fuente: FuentePortal): Promise<void> {
  try {
    await actualizarFuente(fuente.id_fuente, { activa: !fuente.activa })
    showSuccess(fuente.activa ? 'Fuente pausada.' : 'Fuente activada.')
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cambiar el estado de la fuente.'))
  }
}

function solicitarEliminarFuente(fuente: FuentePortal): void {
  fuenteAEliminar.value = fuente
}

async function confirmarEliminarFuente(): Promise<void> {
  if (!fuenteAEliminar.value) return
  eliminandoFuente.value = true
  try {
    await eliminarFuente(fuenteAEliminar.value.id_fuente)
    showSuccess('Fuente eliminada.')
    fuenteAEliminar.value = null
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la fuente.'))
  } finally {
    eliminandoFuente.value = false
  }
}

async function handleResolverError(id: number): Promise<void> {
  try {
    await resolverError(id)
    showSuccess('Incidencia marcada como resuelta.')
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo actualizar el registro de error.'))
  }
}

const estilosEstadoTarea: Record<string, 'success' | 'danger' | 'warning'> = {
  completada: 'success',
  fallida: 'danger',
}

onMounted(cargarTodo)
</script>

<template>
  <div class="space-y-6">
    <PageHeader
      eyebrow="Ingesta y monitoreo"
      title="Fuentes, conectores y Monitoreo"
      description="Administra portales de empleo con conectores directos por fuente, usa Firecrawl como respaldo y supervisa errores."
    >
      <Button
        variant="secondary"
        size="sm"
        :loading="ejecutandoLote"
        @click="handleEjecutarFuentes()"
      >
        <RefreshCw class="w-3.5 h-3.5" aria-hidden="true" />
        Ejecutar fuentes activas
      </Button>
      <Button size="sm" @click="modalFuente = true">
        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
        Nueva fuente
      </Button>
    </PageHeader>

    <Card
      eyebrow="Firecrawl"
      title="Extraer vacante desde URL (Firecrawl)"
      description="Pega la URL de una oferta laboral para convertirla a JSON limpio, deduplicarla y detectar sus tecnologías."
    >
      <form class="space-y-4" @submit.prevent="handleRastrearUrl">
        <div class="flex flex-col sm:flex-row gap-3.5 items-end">
          <div class="flex-1 w-full">
            <Input
              v-model="urlDirecta"
              label="URL de la vacante"
              type="url"
              placeholder="https://remoteok.com/remote-jobs/..."
              required
            >
              <template #prefix>
                <Globe class="w-4 h-4" />
              </template>
            </Input>
          </div>
          <Button type="submit" :loading="rastreandoUrl">
            <Play class="w-4 h-4" aria-hidden="true" />
            Rastrear con Firecrawl
          </Button>
        </div>
        <div class="p-3.5 rounded-[var(--radius-md)] bg-surface-muted/50 border border-border">
          <CheckboxField
            v-model="usarIAEnUrl"
            label="Usar Gemini IA adicional para extracción de skills"
            hint="Desmarcado = detección local sin gastar cuota."
          />
        </div>
      </form>
    </Card>

    <Card
      eyebrow="Catálogo"
      title="Catálogo de fuentes configuradas"
      description="Portales que el Scheduler de Laravel rastrea automáticamente cada día."
    >
      <template #actions>
        <Badge variant="neutral" class="tabular-nums">
          {{ fuentes.length }} {{ fuentes.length === 1 ? 'fuente' : 'fuentes' }}
        </Badge>
      </template>

      <Skeleton v-if="cargando" :lines="3" />

      <EmptyState
        v-else-if="fuentes.length === 0"
        title="Aún no hay fuentes configuradas"
        description="Registra un portal de empleo para que el scheduler lo rastree automáticamente."
        :icon="Globe"
      >
        <template #action>
          <Button size="sm" variant="secondary" @click="modalFuente = true">
            <Plus class="w-4 h-4" aria-hidden="true" />
            Nueva fuente
          </Button>
        </template>
      </EmptyState>

      <ul v-else class="space-y-2.5">
        <li
          v-for="fuente in fuentes"
          :key="fuente.id_fuente"
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-[var(--radius-md)] border border-border bg-surface-muted/30 hover:bg-surface hover:border-navy-200 transition-colors"
        >
          <div class="flex items-start gap-3 min-w-0">
            <span
              :class="[
                'inline-flex items-center justify-center w-10 h-10 rounded-[var(--radius-md)] shrink-0',
                fuente.activa ? toneTile.navy : toneTile.neutral,
              ]"
              aria-hidden="true"
            >
              <Globe class="w-[18px] h-[18px]" />
            </span>
            <div class="space-y-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-semibold text-navy-950">{{ fuente.nombre }}</p>
                <Badge :variant="fuente.es_base ? 'neutral' : 'acid'">
                  {{ fuente.es_base ? 'Catálogo base' : 'Extra personal' }}
                </Badge>
                <Badge :variant="fuente.activa ? 'success' : 'neutral'" dot :pulse="fuente.activa">
                  {{ fuente.activa ? 'Activa' : 'Pausada' }}
                </Badge>
                <Badge v-if="fuente.conector" variant="violet">
                  Conector {{ fuente.conector }}
                </Badge>
                <Badge v-else variant="neutral">Respaldo Firecrawl</Badge>
                <Badge variant="navy">Cada {{ fuente.frecuencia_minutos }} min</Badge>
              </div>
              <p class="text-xs text-ink-500 truncate font-mono">{{ fuente.url_base }}</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <Badge variant="neutral" class="tabular-nums">
              {{ fuente.ofertas_count ?? 0 }}
              {{ (fuente.ofertas_count ?? 0) === 1 ? 'oferta' : 'ofertas' }}
            </Badge>
            <ToggleSwitch
              v-if="fuente.puede_editar"
              :model-value="fuente.activa"
              :label="`${fuente.activa ? 'Pausar' : 'Activar'} fuente ${fuente.nombre}`"
              @update:model-value="handleToggleFuente(fuente)"
            />
            <Button
              variant="secondary"
              size="sm"
              :loading="ejecutandoLote"
              @click="handleEjecutarFuentes(fuente.id_fuente)"
            >
              <Play class="w-3.5 h-3.5" aria-hidden="true" />
              Rastrear
            </Button>
            <Button
              v-if="fuente.puede_eliminar"
              variant="ghost"
              size="sm"
              class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
              :aria-label="`Eliminar fuente ${fuente.nombre}`"
              @click="solicitarEliminarFuente(fuente)"
            >
              <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
            </Button>
          </div>
        </li>
      </ul>
    </Card>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
      <Card
        eyebrow="Actividad"
        title="Historial de ejecuciones de ingesta"
        description="Tareas ejecutadas por conector directo (o Firecrawl de respaldo): extraídas vs. nuevas deduplicadas."
      >
        <p v-if="tareas.length === 0" class="text-sm text-ink-500 py-2">
          Aún no se registraron ejecuciones de ingesta.
        </p>
        <ul v-else class="space-y-2">
          <li
            v-for="t in tareas"
            :key="t.id_tarea"
            class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-3 rounded-[var(--radius-md)] border border-border bg-surface-muted/30 text-xs"
          >
            <div class="flex items-center gap-2 min-w-0">
              <Badge :variant="estilosEstadoTarea[t.estado] ?? 'warning'">
                {{ t.estado }}
              </Badge>
              <span class="font-semibold text-navy-950 truncate">{{ t.fuente }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-ink-600">
              <span>
                Extraídas:
                <strong class="text-navy-950 tabular-nums">{{ t.ofertas_extraidas }}</strong>
              </span>
              <span>
                Nuevas:
                <strong class="text-navy-950 tabular-nums">{{ t.ofertas_nuevas }}</strong>
              </span>
              <span v-if="t.fecha_inicio" class="text-[11px] text-ink-500 tabular-nums">
                {{ new Date(t.fecha_inicio).toLocaleString('es-BO') }}
              </span>
            </div>
          </li>
        </ul>
      </Card>

      <Card
        eyebrow="Tolerancia a fallos"
        title="Monitoreo y tolerancia a fallos"
        description="Registro reciente de errores de scraping o límites de API."
      >
        <div
          v-if="errores.length === 0"
          class="flex items-center gap-3 p-3.5 rounded-[var(--radius-md)] bg-success-bg/60 border border-success-border text-success-text text-xs font-medium"
        >
          <CheckCircle2 class="w-4 h-4 shrink-0" aria-hidden="true" />
          Sin errores registrados. Todos los procesos operan con normalidad.
        </div>
        <ul v-else class="space-y-2.5">
          <li
            v-for="err in errores"
            :key="err.id_error"
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-[var(--radius-md)] border border-border bg-surface-muted/30"
          >
            <div class="flex items-start gap-3 min-w-0">
              <span
                class="inline-flex items-center justify-center w-8 h-8 rounded-[var(--radius-sm)] bg-danger-bg text-danger-text shrink-0"
                aria-hidden="true"
              >
                <AlertCircle class="w-4 h-4" />
              </span>
              <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <Badge :variant="err.resuelto ? 'success' : 'danger'" dot>
                    {{ err.resuelto ? 'Resuelto' : 'Pendiente' }}
                  </Badge>
                  <Badge variant="neutral">{{ err.modulo }}</Badge>
                </div>
                <p class="text-xs text-ink-700 leading-relaxed">{{ err.mensaje }}</p>
              </div>
            </div>
            <Button
              v-if="!err.resuelto"
              variant="secondary"
              size="sm"
              class="shrink-0 self-start sm:self-center"
              @click="handleResolverError(err.id_error)"
            >
              Marcar resuelto
            </Button>
          </li>
        </ul>
      </Card>
    </div>

    <Modal :open="modalFuente" title="Registrar nueva fuente" @close="modalFuente = false">
      <form id="form-fuente" class="space-y-4" @submit.prevent="handleCrearFuente">
        <Input
          v-model="nuevaFuente.nombre"
          label="Nombre del portal"
          placeholder="Ej. GetOnBoard Tech"
          :maxlength="80"
          :error="getError('nombre')"
          required
          @input="clearField('nombre')"
        />
        <Input
          v-model="nuevaFuente.url_base"
          label="URL base a rastrear"
          type="url"
          placeholder="https://..."
          :maxlength="255"
          :error="getError('url_base')"
          required
          @input="clearField('url_base')"
        >
          <template #prefix>
            <Globe class="w-4 h-4" />
          </template>
        </Input>
        <Input
          v-model="nuevaFuente.frecuencia_minutos"
          label="Frecuencia de rastreo (minutos)"
          type="number"
          min="15"
          max="10080"
          :error="getError('frecuencia_minutos')"
          hint="Entre 15 minutos y 7 días (10080 minutos). Por defecto: 1440 (diario)."
          @input="clearField('frecuencia_minutos')"
        />
      </form>
      <template #footer>
        <Button variant="secondary" size="sm" @click="modalFuente = false">Cancelar</Button>
        <Button type="submit" form="form-fuente" size="sm" :loading="guardandoFuente"
          >Guardar</Button
        >
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="Boolean(fuenteAEliminar)"
      title="Eliminar fuente"
      :description="`¿Seguro que deseas eliminar la fuente «${fuenteAEliminar?.nombre ?? ''}»? Dejará de rastrearse automáticamente.`"
      :loading="eliminandoFuente"
      @close="fuenteAEliminar = null"
      @confirm="confirmarEliminarFuente"
    />
  </div>
</template>
