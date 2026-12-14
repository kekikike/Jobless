<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { Clock, GripVertical, StickyNote, Trash2 } from 'lucide-vue-next'
import type { EstadoPostulacion, Postulacion, TableroKanban } from '@/types/models'
import {
  actualizarEstadoPostulacion,
  eliminarPostulacion,
  obtenerKanban,
} from '@/services/postulacionService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import AppLayout from '@/layouts/AppLayout.vue'
import Badge from '@/components/ui/Badge.vue'
import Button from '@/components/ui/Button.vue'
import Modal from '@/components/ui/Modal.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const { showSuccess, showError } = useToast()

const columnas: { id: EstadoPostulacion; titulo: string; badge: 'neutral' | 'navy' | 'warning' | 'success' | 'danger' }[] = [
  { id: 'postulado', titulo: 'Postulado', badge: 'navy' },
  { id: 'en_revision', titulo: 'En revisión', badge: 'neutral' },
  { id: 'entrevista', titulo: 'Entrevista', badge: 'warning' },
  { id: 'oferta', titulo: 'Oferta', badge: 'success' },
  { id: 'cerrado', titulo: 'Cerrado', badge: 'danger' },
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

async function onDrop(destino: EstadoPostulacion): Promise<void> {
  columnaHover.value = null
  const item = arrastrando.value
  arrastrando.value = null

  if (!item || item.estado === destino) return

  await moverTarjeta(item, destino)
}

async function moverTarjeta(item: Postulacion, destino: EstadoPostulacion): Promise<void> {
  const origen = item.estado
  tablero.value[origen] = tablero.value[origen].filter((p) => p.id_postulacion !== item.id_postulacion)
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
  <AppLayout>
    <div class="space-y-6">
      <header class="space-y-1 pb-2 border-b border-border">
        <h1 class="text-2xl font-semibold text-navy-900 tracking-[-0.02em]">
          Tablero Kanban de postulaciones
        </h1>
        <p class="text-sm text-ink-500">
          Arrastra y suelta tus postulaciones entre columnas o cambia su etapa para llevar el seguimiento (RF-20 y RF-21).
        </p>
      </header>

      <div v-if="cargando" class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div v-for="i in 5" :key="i" class="p-4 rounded-[var(--radius-md)] border border-border bg-surface">
          <Skeleton :lines="4" />
        </div>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-5 gap-3.5 items-start">
        <section
          v-for="col in columnas"
          :key="col.id"
          :class="[
            'rounded-[var(--radius-lg)] border p-3 min-h-[340px] transition-colors space-y-3',
            columnaHover === col.id
              ? 'border-navy-700 bg-navy-50/50'
              : 'border-border bg-surface-muted/60',
          ]"
          @dragover.prevent="columnaHover = col.id"
          @dragleave="columnaHover = null"
          @drop.prevent="onDrop(col.id)"
        >
          <div class="flex items-center justify-between gap-2 pb-2 border-b border-border">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-navy-900">
              {{ col.titulo }}
            </h2>
            <Badge :variant="col.badge" class="tabular-nums">
              {{ tablero[col.id].length }}
            </Badge>
          </div>

          <div v-if="tablero[col.id].length === 0" class="text-xs text-ink-400 text-center py-8">
            Suelta tarjetas aquí
          </div>

          <article
            v-for="item in tablero[col.id]"
            :key="item.id_postulacion"
            draggable="true"
            class="p-3 rounded-[var(--radius-md)] bg-surface border border-border shadow-xs cursor-grab active:cursor-grabbing space-y-2 hover:border-navy-700 transition-colors"
            @dragstart="onDragStart(item)"
          >
            <div class="flex items-start justify-between gap-1.5">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-navy-900 leading-snug">
                  {{ item.oferta?.titulo ?? 'Oferta laboral' }}
                </p>
                <p class="text-[11px] text-ink-500 truncate mt-0.5">
                  {{ item.oferta?.empresa }}
                </p>
              </div>
              <GripVertical class="w-3.5 h-3.5 text-ink-400 shrink-0 mt-0.5" aria-hidden="true" />
            </div>

            <p v-if="item.notas" class="text-[11px] text-ink-600 bg-surface-muted/70 p-2 rounded line-clamp-2">
              {{ item.notas }}
            </p>

            <div class="flex items-center justify-between gap-1 pt-2 border-t border-border">
              <select
                :value="item.estado"
                class="text-[11px] bg-surface-muted border border-border rounded px-1.5 py-0.5 text-ink-700 max-w-[110px]"
                aria-label="Cambiar etapa"
                @change="moverTarjeta(item, ($event.target as HTMLSelectElement).value as EstadoPostulacion)"
              >
                <option v-for="op in columnas" :key="op.id" :value="op.id">
                  {{ op.titulo }}
                </option>
              </select>

              <div class="flex items-center gap-1">
                <button
                  type="button"
                  class="p-1 text-ink-500 hover:text-navy-900 rounded cursor-pointer"
                  aria-label="Editar notas"
                  @click="abrirNotas(item)"
                >
                  <StickyNote class="w-3.5 h-3.5" />
                </button>
                <button
                  type="button"
                  class="p-1 text-ink-500 hover:text-danger-text rounded cursor-pointer"
                  aria-label="Eliminar postulación"
                  @click="postulacionAEliminar = item"
                >
                  <Trash2 class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>
          </article>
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
          class="mt-4 pt-3 border-t border-border space-y-2"
        >
          <p class="text-xs font-semibold text-navy-900 flex items-center gap-1.5">
            <Clock class="w-3.5 h-3.5" />
            Historial de etapas
          </p>
          <ul class="space-y-1">
            <li
              v-for="h in postulacionEditando.historial"
              :key="h.id_historial"
              class="flex items-center justify-between text-xs text-ink-600 bg-surface-muted/60 px-2.5 py-1.5 rounded"
            >
              <span class="font-medium capitalize">{{ h.etapa?.replace('_', ' ') }}</span>
              <span class="text-[11px] text-ink-500 tabular-nums">
                {{ h.fecha_cambio ? new Date(h.fecha_cambio).toLocaleString('es-BO') : '' }}
              </span>
            </li>
          </ul>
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
  </AppLayout>
</template>
