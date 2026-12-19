<script setup lang="ts">
import { computed, onMounted, ref, type Component } from 'vue'
import {
  Award,
  CircleCheck,
  Clock,
  Eye,
  GripHorizontal,
  GripVertical,
  Send,
  StickyNote,
  Trash2,
} from 'lucide-vue-next'
import type { EstadoPostulacion, Postulacion, TableroKanban } from '@/types/models'
import {
  actualizarEstadoPostulacion,
  eliminarPostulacion,
  obtenerKanban,
} from '@/services/postulacionService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import { toneBadge, toneTile, type Tone } from '@/utils/tones'
import Badge from '@/components/ui/Badge.vue'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import CompanyAvatar from '@/components/ui/CompanyAvatar.vue'

const { showSuccess, showError } = useToast()

const columnas: {
  id: EstadoPostulacion
  titulo: string
  icon: Component
  tone: Tone
}[] = [
  { id: 'postulado', titulo: 'Postulado', icon: Send, tone: 'navy' },
  { id: 'en_revision', titulo: 'En revisión', icon: Eye, tone: 'violet' },
  { id: 'entrevista', titulo: 'Entrevista', icon: Clock, tone: 'warning' },
  { id: 'oferta', titulo: 'Oferta', icon: Award, tone: 'success' },
  { id: 'cerrado', titulo: 'Cerrado', icon: CircleCheck, tone: 'danger' },
]

const tablero = ref<TableroKanban>({
  postulado: [],
  en_revision: [],
  entrevista: [],
  oferta: [],
  cerrado: [],
})

const cargando = ref(false)
const arrastrando = ref<Postulacion | null>(null)
const columnaHover = ref<EstadoPostulacion | null>(null)

const postulacionEditando = ref<Postulacion | null>(null)
const notasEditando = ref('')
const guardandoNotas = ref(false)
const postulacionAEliminar = ref<Postulacion | null>(null)
const eliminando = ref(false)

const totalPostulaciones = computed(() =>
  columnas.reduce((total, col) => total + tablero.value[col.id].length, 0),
)

function etiquetaEtapa(etapa: string | null): string {
  return columnas.find((c) => c.id === etapa)?.titulo ?? etapa?.replace('_', ' ') ?? ''
}

async function cargarTablero(): Promise<void> {
  cargando.value = true
  try {
    tablero.value = await obtenerKanban()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar el tablero Kanban.'))
  } finally {
    cargando.value = false
  }
}

function onDragStart(item: Postulacion): void {
  arrastrando.value = item
}

function onDragEnd(): void {
  arrastrando.value = null
  columnaHover.value = null
}

async function onDrop(destino: EstadoPostulacion): Promise<void> {
  columnaHover.value = null
  const item = arrastrando.value
  arrastrando.value = null

  if (!item || item.estado === destino) return

  await moverTarjeta(item, destino)
}

async function moverTarjeta(item: Postulacion, destino: EstadoPostulacion): Promise<void> {
  const origen = item.estado
  tablero.value[origen] = tablero.value[origen].filter(
    (p) => p.id_postulacion !== item.id_postulacion,
  )
  const actualizado: Postulacion = { ...item, estado: destino }
  tablero.value[destino] = [actualizado, ...tablero.value[destino]]

  try {
    await actualizarEstadoPostulacion(item.id_postulacion, { estado: destino, orden: 0 })
    showSuccess(`Postulación movida a "${columnas.find((c) => c.id === destino)?.titulo}".`)
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo actualizar el estado.'))
    await cargarTablero()
  }
}

function abrirNotas(item: Postulacion): void {
  postulacionEditando.value = item
  notasEditando.value = item.notas ?? ''
}

async function guardarNotas(): Promise<void> {
  if (!postulacionEditando.value) return
  guardandoNotas.value = true
  try {
    await actualizarEstadoPostulacion(postulacionEditando.value.id_postulacion, {
      notas: notasEditando.value.trim() || null,
    })
    showSuccess('Notas actualizadas.')
    postulacionEditando.value = null
    await cargarTablero()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudieron guardar las notas.'))
  } finally {
    guardandoNotas.value = false
  }
}

async function confirmarEliminacion(): Promise<void> {
  if (!postulacionAEliminar.value) return
  eliminando.value = true
  try {
    await eliminarPostulacion(postulacionAEliminar.value.id_postulacion)
    showSuccess('Postulación eliminada del tablero.')
    postulacionAEliminar.value = null
    await cargarTablero()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la postulación.'))
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarTablero)
</script>

<template>
  <div class="space-y-6">
    <PageHeader
      eyebrow="Seguimiento"
      title="Tablero Kanban de postulaciones"
      description="Arrastra y suelta tus postulaciones entre columnas o cambia su etapa para llevar el seguimiento (RF-20 y RF-21)."
    >
      <Badge variant="navy" class="tabular-nums">
        {{ totalPostulaciones }} {{ totalPostulaciones === 1 ? 'postulación' : 'postulaciones' }}
      </Badge>
    </PageHeader>

    <div v-if="cargando" class="grid grid-cols-1 md:grid-cols-5 gap-4">
      <div
        v-for="i in 5"
        :key="i"
        class="p-4 rounded-[var(--radius-lg)] border border-border bg-surface"
      >
        <Skeleton :lines="4" />
      </div>
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-5 gap-3.5 items-start">
      <section
        v-for="col in columnas"
        :key="col.id"
        :class="[
          'rounded-[var(--radius-lg)] border p-3 min-h-[360px] space-y-3 transition-all duration-200 ease-[var(--ease-standard)]',
          columnaHover === col.id
            ? 'border-navy-400 bg-navy-50/80 ring-4 ring-navy-500/10'
            : 'border-border bg-surface-muted/50',
        ]"
        :aria-label="`Columna ${col.titulo}`"
        @dragover.prevent="columnaHover = col.id"
        @dragleave="columnaHover = null"
        @drop.prevent="onDrop(col.id)"
      >
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-border">
          <div class="flex items-center gap-2 min-w-0">
            <span
              :class="[
                'inline-flex items-center justify-center w-7 h-7 rounded-[var(--radius-sm)] shrink-0',
                toneTile[col.tone],
              ]"
              aria-hidden="true"
            >
              <component :is="col.icon" class="w-3.5 h-3.5" />
            </span>
            <h2 class="font-display text-[13px] font-bold text-navy-950 truncate">
              {{ col.titulo }}
            </h2>
          </div>
          <span
            :class="[
              'inline-flex items-center justify-center min-w-6 h-5 px-1.5 rounded-full border text-[11px] font-bold tabular-nums',
              toneBadge[col.tone],
            ]"
          >
            {{ tablero[col.id].length }}
          </span>
        </div>

        <div
          v-if="tablero[col.id].length === 0"
          :class="[
            'flex flex-col items-center justify-center gap-1.5 text-xs text-ink-400 text-center py-8 px-3 rounded-[var(--radius-md)] border border-dashed transition-colors',
            columnaHover === col.id
              ? 'border-navy-400 text-navy-600 bg-surface/70'
              : 'border-border-strong/70',
          ]"
        >
          <GripHorizontal class="w-4 h-4" aria-hidden="true" />
          Suelta tarjetas aquí
        </div>

        <TransitionGroup name="list-pop" tag="div" class="space-y-2.5">
          <article
            v-for="item in tablero[col.id]"
            :key="item.id_postulacion"
            draggable="true"
            :class="[
              'group p-3 rounded-[var(--radius-md)] bg-surface border border-border shadow-[var(--shadow-subtle)] cursor-grab active:cursor-grabbing space-y-2.5 transition-all duration-200 hover:border-navy-300 hover:shadow-[var(--shadow-card)] hover:-translate-y-0.5',
              arrastrando?.id_postulacion === item.id_postulacion
                ? 'opacity-50 scale-[0.98] rotate-[0.6deg]'
                : '',
            ]"
            @dragstart="onDragStart(item)"
            @dragend="onDragEnd"
          >
            <div class="flex items-start gap-2">
              <CompanyAvatar :name="item.oferta?.empresa ?? 'Oferta'" size="sm" />
              <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-navy-950 leading-snug line-clamp-2">
                  {{ item.oferta?.titulo ?? 'Oferta laboral' }}
                </p>
                <p class="text-[11px] text-ink-500 truncate mt-0.5">
                  {{ item.oferta?.empresa }}
                </p>
              </div>
              <GripVertical
                class="w-3.5 h-3.5 text-ink-400 shrink-0 mt-0.5 transition-colors group-hover:text-navy-600"
                aria-hidden="true"
              />
            </div>

            <p
              v-if="item.notas"
              class="text-[11px] text-ink-700 bg-warning-bg/60 border border-warning-border/60 p-2 rounded-[var(--radius-sm)] line-clamp-2 leading-relaxed"
            >
              {{ item.notas }}
            </p>

            <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-border">
              <select
                :value="item.estado"
                class="select-inline min-w-0 flex-1"
                aria-label="Cambiar etapa"
                @change="
                  moverTarjeta(
                    item,
                    ($event.target as HTMLSelectElement).value as EstadoPostulacion,
                  )
                "
              >
                <option v-for="op in columnas" :key="op.id" :value="op.id">
                  {{ op.titulo }}
                </option>
              </select>

              <div class="flex items-center gap-0.5">
                <button
                  type="button"
                  class="p-1.5 text-ink-500 rounded-[var(--radius-sm)] hover:bg-surface-muted hover:text-navy-900 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy-500"
                  aria-label="Editar notas"
                  title="Editar notas"
                  @click="abrirNotas(item)"
                >
                  <StickyNote class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
                <button
                  type="button"
                  class="p-1.5 text-ink-500 rounded-[var(--radius-sm)] hover:bg-danger-bg hover:text-danger-text transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-text/40"
                  aria-label="Eliminar postulación"
                  title="Eliminar postulación"
                  @click="postulacionAEliminar = item"
                >
                  <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
              </div>
            </div>
          </article>
        </TransitionGroup>
      </section>
    </div>

    <Modal
      :open="Boolean(postulacionEditando)"
      title="Notas de la postulación"
      :description="postulacionEditando?.oferta?.titulo ?? ''"
      @close="postulacionEditando = null"
    >
      <Textarea
        v-model="notasEditando"
        label="Seguimiento / recordatorios"
        placeholder="Ej. Entrevista técnica el jueves a las 10:00, repasar Laravel queues."
        :rows="4"
      />

      <div
        v-if="postulacionEditando?.historial?.length"
        class="mt-5 pt-4 border-t border-border space-y-3"
      >
        <p class="eyebrow text-navy-500 flex items-center gap-1.5">
          <Clock class="w-3.5 h-3.5" aria-hidden="true" />
          Historial de etapas
        </p>
        <ol class="relative space-y-3.5 pl-1">
          <span class="absolute left-[5px] top-2 bottom-2 w-px bg-border" aria-hidden="true" />
          <li
            v-for="h in postulacionEditando.historial"
            :key="h.id_historial"
            class="relative flex items-start gap-3 text-xs"
          >
            <span
              class="relative z-10 mt-0.5 inline-flex w-2.5 h-2.5 rounded-full bg-acid-400 ring-4 ring-surface shrink-0"
              aria-hidden="true"
            />
            <div class="flex flex-1 flex-wrap items-center justify-between gap-1">
              <span class="font-semibold text-navy-950">
                {{ etiquetaEtapa(h.etapa) }}
              </span>
              <span class="text-[11px] text-ink-500 tabular-nums">
                {{ h.fecha_cambio ? new Date(h.fecha_cambio).toLocaleString('es-BO') : '' }}
              </span>
            </div>
          </li>
        </ol>
      </div>
      <template #footer>
        <Button variant="secondary" size="sm" @click="postulacionEditando = null">Cancelar</Button>
        <Button size="sm" :loading="guardandoNotas" @click="guardarNotas">Guardar notas</Button>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="Boolean(postulacionAEliminar)"
      title="Eliminar postulación"
      :description="`¿Deseas retirar '${postulacionAEliminar?.oferta?.titulo ?? ''}' de tu tablero Kanban?`"
      :loading="eliminando"
      @close="postulacionAEliminar = null"
      @confirm="confirmarEliminacion"
    />
  </div>
</template>
