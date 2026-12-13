<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { Code2, Plus, Search, Trash2 } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import type { Habilidad, HabilidadSyncItem, NivelHabilidad, TipoHabilidad } from '@/types/models'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Input from '@/components/ui/Input.vue'
import Select from '@/components/ui/Select.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Badge from '@/components/ui/Badge.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const perfilStore = usePerfilStore()
const { getError, setFromError, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const busqueda = ref('')
const sincronizando = ref(false)
const modalEliminarAbierto = ref(false)
const habilidadAEliminar = ref<Habilidad | null>(null)

const nuevaHabilidad = reactive<{
  id_habilidad: string
  nivel: NivelHabilidad
  anios_experiencia: string
}>({
  id_habilidad: '',
  nivel: 'intermedio',
  anios_experiencia: '1.0',
})

const opcionesNivel = [
  { value: 'basico', label: 'Básico' },
  { value: 'intermedio', label: 'Intermedio' },
  { value: 'avanzado', label: 'Avanzado' },
]

const etiquetasNivel: Record<NivelHabilidad, string> = {
  basico: 'Básico',
  intermedio: 'Intermedio',
  avanzado: 'Avanzado',
}

const etiquetasTipo: Record<TipoHabilidad, string> = {
  lenguaje: 'Lenguaje',
  framework: 'Framework',
  base_de_datos: 'Base de datos',
  herramienta: 'Herramienta',
  cloud: 'Cloud',
  otro: 'Otro',
}

const idsActuales = computed(() => new Set(perfilStore.habilidades.map((h) => h.id_habilidad)))

const opcionesDisponibles = computed(() =>
  perfilStore.catalogoHabilidades
    .filter((h) => !idsActuales.value.has(h.id_habilidad))
    .map((h) => ({
      value: h.id_habilidad,
      label: `${h.nombre} (${etiquetasTipo[h.tipo]})`,
    })),
)

let searchTimeout: number | undefined

function handleBuscar(): void {
  window.clearTimeout(searchTimeout)
  searchTimeout = window.setTimeout(() => {
    void perfilStore.cargarCatalogoHabilidades(busqueda.value)
  }, 220)
}

function buildPayloadActual(
  modificacion?: (lista: HabilidadSyncItem[]) => HabilidadSyncItem[],
): HabilidadSyncItem[] {
  const base: HabilidadSyncItem[] = perfilStore.habilidades.map((item) => ({
    id_habilidad: item.id_habilidad,
    nivel: item.nivel ?? 'basico',
    anios_experiencia: item.anios_experiencia ?? 0,
  }))
  return modificacion ? modificacion(base) : base
}

async function handleAgregar(): Promise<void> {
  clearAll()
  const idSeleccionado = Number(nuevaHabilidad.id_habilidad)
  if (!idSeleccionado) {
    showError('Selecciona una tecnología del catálogo antes de agregar.')
    return
  }

  const anios = Number(nuevaHabilidad.anios_experiencia)
  if (Number.isNaN(anios) || anios < 0 || anios > 99.9) {
    showError('Ingresa un valor válido entre 0 y 99.9 años de experiencia.')
    return
  }

  sincronizando.value = true
  try {
    const payload = buildPayloadActual((lista) => [
      ...lista,
      {
        id_habilidad: idSeleccionado,
        nivel: nuevaHabilidad.nivel,
        anios_experiencia: anios,
      },
    ])
    await perfilStore.sincronizarHabilidades(payload)
    nuevaHabilidad.id_habilidad = ''
    nuevaHabilidad.nivel = 'intermedio'
    nuevaHabilidad.anios_experiencia = '1.0'
    showSuccess('Habilidad agregada a tu perfil.')
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo agregar la habilidad.'))
    }
  } finally {
    sincronizando.value = false
  }
}

async function handleActualizarHabilidad(
  idHabilidad: number,
  nivel: NivelHabilidad,
  anios: number,
): Promise<void> {
  sincronizando.value = true
  try {
    const payload = buildPayloadActual((lista) =>
      lista.map((item) =>
        item.id_habilidad === idHabilidad
          ? {
              ...item,
              nivel,
              anios_experiencia: Math.min(99.9, Math.max(0, Number.isNaN(anios) ? 0 : anios)),
            }
          : item,
      ),
    )
    await perfilStore.sincronizarHabilidades(payload)
    showSuccess('Nivel de habilidad actualizado.')
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo actualizar la habilidad.'))
  } finally {
    sincronizando.value = false
  }
}

function solicitarEliminar(item: Habilidad): void {
  habilidadAEliminar.value = item
  modalEliminarAbierto.value = true
}

async function confirmarEliminar(): Promise<void> {
  if (!habilidadAEliminar.value) return
  sincronizando.value = true
  try {
    const idEliminar = habilidadAEliminar.value.id_habilidad
    const payload = buildPayloadActual((lista) =>
      lista.filter((item) => item.id_habilidad !== idEliminar),
    )
    await perfilStore.sincronizarHabilidades(payload)
    showSuccess('Habilidad eliminada de tu perfil.')
    modalEliminarAbierto.value = false
    habilidadAEliminar.value = null
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la habilidad.'))
  } finally {
    sincronizando.value = false
  }
}

onMounted(() => {
  if (perfilStore.catalogoHabilidades.length === 0) {
    void perfilStore.cargarCatalogoHabilidades()
  }
})
</script>

<template>
  <Card
    title="Habilidades técnicas"
    description="Selecciona tecnologías del catálogo indicando tu nivel y años de experiencia."
  >
    <div class="space-y-6">
      <form
        class="p-4 bg-surface-muted/50 border border-border rounded-[var(--radius-md)] space-y-4"
        @submit.prevent="handleAgregar"
      >
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
          <div class="md:col-span-4">
            <label for="buscar-habilidad" class="block text-sm font-medium text-ink-900 mb-1.5">
              Filtrar catálogo
            </label>
            <div class="relative">
              <Search
                class="w-4 h-4 text-ink-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                aria-hidden="true"
              />
              <input
                id="buscar-habilidad"
                v-model="busqueda"
                type="search"
                placeholder="Buscar ej. Laravel, Vue, Docker..."
                class="block w-full h-10 pl-9 pr-3 text-sm text-ink-900 bg-surface rounded-[var(--radius-md)] border border-border-strong hover:border-ink-400 focus:border-navy-800 placeholder:text-ink-400"
                @input="handleBuscar"
              />
            </div>
          </div>

          <div class="md:col-span-4">
            <Select
              v-model="nuevaHabilidad.id_habilidad"
              label="Tecnología"
              :options="opcionesDisponibles"
              :placeholder="
                perfilStore.loadingCatalogo
                  ? 'Cargando catálogo...'
                  : opcionesDisponibles.length === 0
                    ? 'Sin coincidencias disponibles'
                    : 'Selecciona una tecnología'
              "
              :error="getError('habilidades')"
            />
          </div>

          <div class="md:col-span-2">
            <Select
              v-model="nuevaHabilidad.nivel"
              label="Nivel"
              :options="opcionesNivel"
            />
          </div>

          <div class="md:col-span-2">
            <Input
              v-model="nuevaHabilidad.anios_experiencia"
              label="Años"
              type="number"
              step="0.5"
              min="0"
              max="99.9"
            />
          </div>
        </div>

        <div class="flex justify-end">
          <Button type="submit" size="sm" :loading="sincronizando" :disabled="!nuevaHabilidad.id_habilidad">
            <Plus class="w-4 h-4" aria-hidden="true" />
            Agregar al perfil
          </Button>
        </div>
      </form>

      <EmptyState
        v-if="perfilStore.habilidades.length === 0"
        title="Todavía no agregas habilidades técnicas"
        description="Busca una tecnología en el catálogo superior y define tu nivel de dominio."
        :icon="Code2"
      />

      <ul v-else class="divide-y divide-border border border-border rounded-[var(--radius-md)]">
        <li
          v-for="hab in perfilStore.habilidades"
          :key="hab.id_habilidad"
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 bg-surface first:rounded-t-[var(--radius-md)] last:rounded-b-[var(--radius-md)]"
        >
          <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-sm font-semibold text-ink-900">{{ hab.nombre }}</span>
            <Badge variant="neutral">{{ etiquetasTipo[hab.tipo] }}</Badge>
            <Badge variant="navy">{{ etiquetasNivel[hab.nivel ?? 'basico'] }}</Badge>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <label class="sr-only" :for="`nivel-${hab.id_habilidad}`">
              Nivel de {{ hab.nombre }}
            </label>
            <select
              :id="`nivel-${hab.id_habilidad}`"
              :value="hab.nivel ?? 'basico'"
              :disabled="sincronizando"
              class="h-8 px-2.5 text-xs text-ink-900 bg-surface border border-border-strong rounded-[var(--radius-sm)]"
              @change="
                handleActualizarHabilidad(
                  hab.id_habilidad,
                  ($event.target as HTMLSelectElement).value as NivelHabilidad,
                  hab.anios_experiencia ?? 0,
                )
              "
            >
              <option v-for="opt in opcionesNivel" :key="opt.value" :value="opt.value">
                {{ opt.label }}
              </option>
            </select>

            <div class="flex items-center gap-1">
              <label class="sr-only" :for="`anios-${hab.id_habilidad}`">
                Años de experiencia en {{ hab.nombre }}
              </label>
              <input
                :id="`anios-${hab.id_habilidad}`"
                type="number"
                step="0.5"
                min="0"
                max="99.9"
                :value="hab.anios_experiencia ?? 0"
                :disabled="sincronizando"
                class="w-16 h-8 px-2 text-xs text-ink-900 bg-surface border border-border-strong rounded-[var(--radius-sm)] tabular-nums"
                @change="
                  handleActualizarHabilidad(
                    hab.id_habilidad,
                    hab.nivel ?? 'basico',
                    Number(($event.target as HTMLInputElement).value),
                  )
                "
              />
              <span class="text-xs text-ink-500">años</span>
            </div>

            <Button
              size="sm"
              variant="ghost"
              class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
              :aria-label="`Eliminar habilidad ${hab.nombre}`"
              @click="solicitarEliminar(hab)"
            >
              <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
              Quitar
            </Button>
          </div>
        </li>
      </ul>
    </div>

    <ConfirmDeleteModal
      :open="modalEliminarAbierto"
      title="Quitar habilidad"
      :description="`¿Seguro que deseas quitar «${habilidadAEliminar?.nombre ?? ''}» de tu perfil?`"
      :loading="sincronizando"
      @close="modalEliminarAbierto = false"
      @confirm="confirmarEliminar"
    />
  </Card>
</template>
