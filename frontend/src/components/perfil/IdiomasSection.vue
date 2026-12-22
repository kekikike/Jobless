<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { Languages, Plus, Trash2 } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import type { Idioma, IdiomaSyncItem, NivelIdioma } from '@/types/models'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Select, { type SelectOption } from '@/components/ui/Select.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Badge from '@/components/ui/Badge.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const perfilStore = usePerfilStore()
const { getError, setFromError, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const sincronizando = ref(false)
const modalEliminarAbierto = ref(false)
const idiomaAEliminar = ref<Idioma | null>(null)

const nuevoIdioma = reactive<{
  id_idioma: string
  nivel: NivelIdioma
}>({
  id_idioma: '',
  nivel: 'intermedio',
})

const opcionesNivel: SelectOption[] = [
  { value: 'basico', label: 'Básico' },
  { value: 'intermedio', label: 'Intermedio' },
  { value: 'avanzado', label: 'Avanzado' },
  { value: 'nativo', label: 'Nativo' },
]

const etiquetasNivel: Record<NivelIdioma, string> = {
  basico: 'Básico',
  intermedio: 'Intermedio',
  avanzado: 'Avanzado',
  nativo: 'Nativo',
}

const idsActuales = computed(() => new Set(perfilStore.idiomas.map((i) => i.id_idioma)))

const opcionesDisponibles = computed<SelectOption[]>(() =>
  perfilStore.catalogoIdiomas
    .filter((i) => !idsActuales.value.has(i.id_idioma))
    .map((i) => ({
      value: i.id_idioma,
      label: i.nombre,
    })),
)

function buildPayloadActual(
  modificacion?: (lista: IdiomaSyncItem[]) => IdiomaSyncItem[],
): IdiomaSyncItem[] {
  const base: IdiomaSyncItem[] = perfilStore.idiomas.map((item) => ({
    id_idioma: item.id_idioma,
    nivel: item.nivel ?? 'intermedio',
  }))
  return modificacion ? modificacion(base) : base
}

async function handleAgregar(): Promise<void> {
  clearAll()
  const idSeleccionado = Number(nuevoIdioma.id_idioma)
  if (!idSeleccionado) {
    showError('Selecciona un idioma del catálogo antes de agregar.')
    return
  }

  sincronizando.value = true
  try {
    const payload = buildPayloadActual((lista) => [
      ...lista,
      {
        id_idioma: idSeleccionado,
        nivel: nuevoIdioma.nivel,
      },
    ])
    await perfilStore.sincronizarIdiomas(payload)
    nuevoIdioma.id_idioma = ''
    nuevoIdioma.nivel = 'intermedio'
    showSuccess('Idioma agregado a tu perfil.')
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo agregar el idioma.'))
    }
  } finally {
    sincronizando.value = false
  }
}

async function handleActualizarNivel(idIdioma: number, nivel: NivelIdioma): Promise<void> {
  sincronizando.value = true
  try {
    const payload = buildPayloadActual((lista) =>
      lista.map((item) => (item.id_idioma === idIdioma ? { ...item, nivel } : item)),
    )
    await perfilStore.sincronizarIdiomas(payload)
    showSuccess('Nivel de idioma actualizado.')
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo actualizar el idioma.'))
  } finally {
    sincronizando.value = false
  }
}

function solicitarEliminar(item: Idioma): void {
  idiomaAEliminar.value = item
  modalEliminarAbierto.value = true
}

async function confirmarEliminar(): Promise<void> {
  if (!idiomaAEliminar.value) return
  sincronizando.value = true
  try {
    const idEliminar = idiomaAEliminar.value.id_idioma
    const payload = buildPayloadActual((lista) =>
      lista.filter((item) => item.id_idioma !== idEliminar),
    )
    await perfilStore.sincronizarIdiomas(payload)
    showSuccess('Idioma eliminado de tu perfil.')
    modalEliminarAbierto.value = false
    idiomaAEliminar.value = null
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar el idioma.'))
  } finally {
    sincronizando.value = false
  }
}

onMounted(() => {
  if (perfilStore.catalogoIdiomas.length === 0) {
    void perfilStore.cargarCatalogoIdiomas()
  }
})
</script>

<template>
  <Card
    eyebrow="Comunicación"
    title="Idiomas"
    description="Indica los idiomas que dominas y tu nivel de competencia para complementar tu perfil."
  >
    <div class="space-y-6">
      <form
        class="p-4 sm:p-5 bg-surface-muted/50 border border-border rounded-[var(--radius-md)] space-y-4"
        @submit.prevent="handleAgregar"
      >
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
          <div class="md:col-span-7">
            <Select
              v-model="nuevoIdioma.id_idioma"
              label="Idioma"
              :options="opcionesDisponibles"
              :placeholder="
                perfilStore.loadingCatalogoIdiomas
                  ? 'Cargando catálogo...'
                  : opcionesDisponibles.length === 0
                    ? 'Todos los idiomas ya fueron agregados'
                    : 'Selecciona un idioma'
              "
              :disabled="perfilStore.loadingCatalogoIdiomas || opcionesDisponibles.length === 0"
              :error="getError('idiomas')"
            />
          </div>

          <div class="md:col-span-5">
            <Select v-model="nuevoIdioma.nivel" label="Nivel" :options="opcionesNivel" />
          </div>
        </div>

        <div class="flex justify-end">
          <Button
            type="submit"
            size="sm"
            :loading="sincronizando"
            :disabled="!nuevoIdioma.id_idioma"
          >
            <Plus class="w-4 h-4" aria-hidden="true" />
            Agregar idioma
          </Button>
        </div>
      </form>

      <EmptyState
        v-if="perfilStore.idiomas.length === 0"
        title="Todavía no registras idiomas"
        description="Selecciona un idioma de la lista y especifica tu nivel actual (básico, intermedio, avanzado o nativo)."
        :icon="Languages"
      />

      <ul v-else class="space-y-2.5">
        <li
          v-for="idioma in perfilStore.idiomas"
          :key="idioma.id_idioma"
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-3.5 py-3 rounded-[var(--radius-md)] border border-border bg-surface-muted/30 hover:bg-surface hover:border-navy-200 transition-colors"
        >
          <div class="flex flex-wrap items-center gap-2.5">
            <span
              class="w-7 h-7 rounded-[var(--radius-sm)] bg-navy-900/10 text-navy-900 flex items-center justify-center shrink-0"
              aria-hidden="true"
            >
              <Languages class="w-3.5 h-3.5" />
            </span>
            <span class="text-sm font-semibold text-navy-950">{{ idioma.nombre }}</span>
            <Badge variant="navy">{{ etiquetasNivel[idioma.nivel ?? 'intermedio'] }}</Badge>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <label class="sr-only" :for="`idioma-nivel-${idioma.id_idioma}`">
              Nivel de {{ idioma.nombre }}
            </label>
            <select
              :id="`idioma-nivel-${idioma.id_idioma}`"
              :value="idioma.nivel ?? 'intermedio'"
              :disabled="sincronizando"
              class="select-inline"
              @change="
                handleActualizarNivel(
                  idioma.id_idioma,
                  ($event.target as HTMLSelectElement).value as NivelIdioma,
                )
              "
            >
              <option v-for="opt in opcionesNivel" :key="opt.value" :value="opt.value">
                {{ opt.label }}
              </option>
            </select>

            <Button
              size="sm"
              variant="ghost"
              class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
              :aria-label="`Eliminar idioma ${idioma.nombre}`"
              @click="solicitarEliminar(idioma)"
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
      title="Quitar idioma"
      :description="`¿Seguro que deseas quitar «${idiomaAEliminar?.nombre ?? ''}» de tu perfil?`"
      :loading="sincronizando"
      @close="modalEliminarAbierto = false"
      @confirm="confirmarEliminar"
    />
  </Card>
</template>
