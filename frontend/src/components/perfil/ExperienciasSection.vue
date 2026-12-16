<script setup lang="ts">
import { reactive, ref } from 'vue'
import { Briefcase, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import type { Experiencia } from '@/types/models'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Input from '@/components/ui/Input.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Badge from '@/components/ui/Badge.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'
import CheckboxField from '@/components/ui/CheckboxField.vue'

const perfilStore = usePerfilStore()
const { getError, setFromError, clearField, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const modalAbierto = ref(false)
const editandoId = ref<number | null>(null)
const guardando = ref(false)

const modalEliminarAbierto = ref(false)
const experienciaAEliminar = ref<Experiencia | null>(null)
const eliminando = ref(false)

const trabajoActual = ref(false)
const form = reactive({
  empresa: '',
  cargo: '',
  descripcion: '',
  fecha_inicio: '',
  fecha_fin: '',
})

function abrirCrear(): void {
  clearAll()
  editandoId.value = null
  form.empresa = ''
  form.cargo = ''
  form.descripcion = ''
  form.fecha_inicio = ''
  form.fecha_fin = ''
  trabajoActual.value = false
  modalAbierto.value = true
}

function abrirEditar(item: Experiencia): void {
  clearAll()
  editandoId.value = item.id_experiencia
  form.empresa = item.empresa
  form.cargo = item.cargo
  form.descripcion = item.descripcion ?? ''
  form.fecha_inicio = item.fecha_inicio
  form.fecha_fin = item.fecha_fin ?? ''
  trabajoActual.value = item.fecha_fin === null
  modalAbierto.value = true
}

function toggleTrabajoActual(): void {
  if (trabajoActual.value) {
    form.fecha_fin = ''
    clearField('fecha_fin')
  }
}

function handleTrabajoActual(valor: boolean): void {
  trabajoActual.value = valor
  toggleTrabajoActual()
}

function solicitarEliminar(item: Experiencia): void {
  experienciaAEliminar.value = item
  modalEliminarAbierto.value = true
}

async function handleGuardar(): Promise<void> {
  clearAll()
  guardando.value = true
  try {
    const payload = {
      empresa: form.empresa.trim(),
      cargo: form.cargo.trim(),
      descripcion: form.descripcion.trim() || null,
      fecha_inicio: form.fecha_inicio,
      fecha_fin: trabajoActual.value || !form.fecha_fin ? null : form.fecha_fin,
    }
    if (editandoId.value !== null) {
      await perfilStore.actualizarExperiencia(editandoId.value, payload)
      showSuccess('Experiencia laboral actualizada.')
    } else {
      await perfilStore.crearExperiencia(payload)
      showSuccess('Experiencia laboral agregada.')
    }
    modalAbierto.value = false
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo guardar la experiencia.'))
    }
  } finally {
    guardando.value = false
  }
}

async function confirmarEliminar(): Promise<void> {
  if (!experienciaAEliminar.value) return
  eliminando.value = true
  try {
    await perfilStore.eliminarExperiencia(experienciaAEliminar.value.id_experiencia)
    showSuccess('Experiencia laboral eliminada.')
    modalEliminarAbierto.value = false
    experienciaAEliminar.value = null
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la experiencia.'))
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <Card
    eyebrow="Trayectoria"
    title="Experiencia laboral"
    description="Puestos previos, pasantías y responsabilidades técnicas desempeñadas."
  >
    <template #actions>
      <Button size="sm" @click="abrirCrear">
        <Plus class="w-4 h-4" aria-hidden="true" />
        Agregar experiencia
      </Button>
    </template>

    <EmptyState
      v-if="perfilStore.experiencias.length === 0"
      title="Aún no registras experiencia laboral"
      description="Agrega empleos anteriores, prácticas profesionales o trabajo freelance."
      :icon="Briefcase"
    >
      <template #action>
        <Button size="sm" variant="secondary" @click="abrirCrear">
          <Plus class="w-4 h-4" aria-hidden="true" />
          Agregar experiencia
        </Button>
      </template>
    </EmptyState>

    <ul v-else class="space-y-2.5">
      <li
        v-for="item in perfilStore.experiencias"
        :key="item.id_experiencia"
        class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 p-4 border border-border rounded-[var(--radius-md)] bg-surface-muted/30 hover:bg-surface hover:border-navy-200 transition-colors"
      >
        <div class="flex items-start gap-3.5 min-w-0 max-w-2xl">
          <span
            class="inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] bg-navy-100 text-navy-800 shrink-0"
            aria-hidden="true"
          >
            <Briefcase class="w-4 h-4" />
          </span>
          <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm font-semibold text-navy-950">{{ item.cargo }}</h3>
              <Badge v-if="!item.fecha_fin" variant="success" dot pulse>Actual</Badge>
            </div>
            <p class="text-sm text-ink-700 font-medium">{{ item.empresa }}</p>
            <p class="text-xs text-ink-500 tabular-nums">
              {{ item.fecha_inicio }} — {{ item.fecha_fin ?? 'Presente' }}
            </p>
            <p v-if="item.descripcion" class="text-sm text-ink-700 leading-relaxed pt-1">
              {{ item.descripcion }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          <Button
            size="sm"
            variant="ghost"
            :aria-label="`Editar experiencia en ${item.empresa}`"
            @click="abrirEditar(item)"
          >
            <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
            Editar
          </Button>
          <Button
            size="sm"
            variant="ghost"
            class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
            :aria-label="`Eliminar experiencia en ${item.empresa}`"
            @click="solicitarEliminar(item)"
          >
            <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
            Eliminar
          </Button>
        </div>
      </li>
    </ul>

    <Modal
      :open="modalAbierto"
      :title="editandoId !== null ? 'Editar experiencia laboral' : 'Agregar experiencia laboral'"
      @close="modalAbierto = false"
    >
      <form id="form-experiencia" class="space-y-4" @submit.prevent="handleGuardar">
        <Input
          v-model="form.cargo"
          label="Cargo"
          placeholder="Ej. Desarrollador Backend Junior"
          :maxlength="100"
          :error="getError('cargo')"
          required
          @input="clearField('cargo')"
        />
        <Input
          v-model="form.empresa"
          label="Empresa"
          placeholder="Ej. Tech Solutions S.R.L."
          :maxlength="120"
          :error="getError('empresa')"
          required
          @input="clearField('empresa')"
        />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Input
            v-model="form.fecha_inicio"
            label="Fecha de inicio"
            type="date"
            :error="getError('fecha_inicio')"
            required
            @input="clearField('fecha_inicio')"
          />
          <Input
            v-model="form.fecha_fin"
            label="Fecha de fin"
            type="date"
            :disabled="trabajoActual"
            :error="getError('fecha_fin')"
            @input="clearField('fecha_fin')"
          />
        </div>
        <CheckboxField
          :model-value="trabajoActual"
          label="Trabajo aquí actualmente"
          @update:model-value="handleTrabajoActual"
        />
        <Textarea
          v-model="form.descripcion"
          label="Descripción de responsabilidades (opcional)"
          placeholder="Logros técnicos, stack utilizado y tareas principales."
          :rows="3"
          :maxlength="5000"
          :error="getError('descripcion')"
          @input="clearField('descripcion')"
        />
      </form>
      <template #footer>
        <Button variant="secondary" :disabled="guardando" @click="modalAbierto = false">
          Cancelar
        </Button>
        <Button type="submit" form="form-experiencia" :loading="guardando">
          {{ editandoId !== null ? 'Guardar cambios' : 'Agregar experiencia' }}
        </Button>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="modalEliminarAbierto"
      title="Eliminar experiencia laboral"
      :description="`¿Seguro que deseas eliminar tu experiencia en «${experienciaAEliminar?.empresa ?? ''}»?`"
      :loading="eliminando"
      @close="modalEliminarAbierto = false"
      @confirm="confirmarEliminar"
    />
  </Card>
</template>
