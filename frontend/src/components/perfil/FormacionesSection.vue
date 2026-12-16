<script setup lang="ts">
import { reactive, ref } from 'vue'
import { GraduationCap, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import type { Formacion } from '@/types/models'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Input from '@/components/ui/Input.vue'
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
const formacionAEliminar = ref<Formacion | null>(null)
const eliminando = ref(false)

const enCurso = ref(false)
const form = reactive({
  institucion: '',
  titulo: '',
  fecha_inicio: '',
  fecha_fin: '',
})

function abrirCrear(): void {
  clearAll()
  editandoId.value = null
  form.institucion = ''
  form.titulo = ''
  form.fecha_inicio = ''
  form.fecha_fin = ''
  enCurso.value = false
  modalAbierto.value = true
}

function abrirEditar(item: Formacion): void {
  clearAll()
  editandoId.value = item.id_formacion
  form.institucion = item.institucion
  form.titulo = item.titulo
  form.fecha_inicio = item.fecha_inicio
  form.fecha_fin = item.fecha_fin ?? ''
  enCurso.value = item.fecha_fin === null
  modalAbierto.value = true
}

function toggleEnCurso(): void {
  if (enCurso.value) {
    form.fecha_fin = ''
    clearField('fecha_fin')
  }
}

function handleEnCurso(valor: boolean): void {
  enCurso.value = valor
  toggleEnCurso()
}

function solicitarEliminar(item: Formacion): void {
  formacionAEliminar.value = item
  modalEliminarAbierto.value = true
}

async function handleGuardar(): Promise<void> {
  clearAll()
  guardando.value = true
  try {
    const payload = {
      institucion: form.institucion.trim(),
      titulo: form.titulo.trim(),
      fecha_inicio: form.fecha_inicio,
      fecha_fin: enCurso.value || !form.fecha_fin ? null : form.fecha_fin,
    }
    if (editandoId.value !== null) {
      await perfilStore.actualizarFormacion(editandoId.value, payload)
      showSuccess('Formación académica actualizada.')
    } else {
      await perfilStore.crearFormacion(payload)
      showSuccess('Formación académica agregada.')
    }
    modalAbierto.value = false
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo guardar la formación.'))
    }
  } finally {
    guardando.value = false
  }
}

async function confirmarEliminar(): Promise<void> {
  if (!formacionAEliminar.value) return
  eliminando.value = true
  try {
    await perfilStore.eliminarFormacion(formacionAEliminar.value.id_formacion)
    showSuccess('Formación académica eliminada.')
    modalEliminarAbierto.value = false
    formacionAEliminar.value = null
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la formación.'))
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <Card
    eyebrow="Estudios"
    title="Formación académica"
    description="Estudios universitarios, técnicos y certificaciones relevantes."
  >
    <template #actions>
      <Button size="sm" @click="abrirCrear">
        <Plus class="w-4 h-4" aria-hidden="true" />
        Agregar formación
      </Button>
    </template>

    <EmptyState
      v-if="perfilStore.formaciones.length === 0"
      title="Sin formación académica registrada"
      description="Incluye tu carrera, institución y fechas para contextualizar tu perfil."
      :icon="GraduationCap"
    >
      <template #action>
        <Button size="sm" variant="secondary" @click="abrirCrear">
          <Plus class="w-4 h-4" aria-hidden="true" />
          Agregar formación
        </Button>
      </template>
    </EmptyState>

    <ul v-else class="space-y-2.5">
      <li
        v-for="item in perfilStore.formaciones"
        :key="item.id_formacion"
        class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 p-4 border border-border rounded-[var(--radius-md)] bg-surface-muted/30 hover:bg-surface hover:border-navy-200 transition-colors"
      >
        <div class="flex items-start gap-3.5 min-w-0">
          <span
            class="inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] bg-navy-100 text-navy-800 shrink-0"
            aria-hidden="true"
          >
            <GraduationCap class="w-4 h-4" />
          </span>
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm font-semibold text-navy-950">{{ item.titulo }}</h3>
              <Badge v-if="!item.fecha_fin" variant="navy" dot pulse>En curso</Badge>
            </div>
            <p class="text-sm text-ink-700">{{ item.institucion }}</p>
            <p class="text-xs text-ink-500 tabular-nums">
              {{ item.fecha_inicio }} — {{ item.fecha_fin ?? 'Presente' }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          <Button
            size="sm"
            variant="ghost"
            :aria-label="`Editar formación ${item.titulo}`"
            @click="abrirEditar(item)"
          >
            <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
            Editar
          </Button>
          <Button
            size="sm"
            variant="ghost"
            class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
            :aria-label="`Eliminar formación ${item.titulo}`"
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
      :title="editandoId !== null ? 'Editar formación académica' : 'Agregar formación académica'"
      @close="modalAbierto = false"
    >
      <form id="form-formacion" class="space-y-4" @submit.prevent="handleGuardar">
        <Input
          v-model="form.titulo"
          label="Título o carrera"
          placeholder="Ej. Ingeniería de Sistemas"
          :maxlength="120"
          :error="getError('titulo')"
          required
          @input="clearField('titulo')"
        />
        <Input
          v-model="form.institucion"
          label="Institución"
          placeholder="Ej. Universidad Privada Domingo Savio"
          :maxlength="120"
          :error="getError('institucion')"
          required
          @input="clearField('institucion')"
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
            :disabled="enCurso"
            :error="getError('fecha_fin')"
            @input="clearField('fecha_fin')"
          />
        </div>
        <CheckboxField
          :model-value="enCurso"
          label="Actualmente en curso"
          @update:model-value="handleEnCurso"
        />
      </form>
      <template #footer>
        <Button variant="secondary" :disabled="guardando" @click="modalAbierto = false">
          Cancelar
        </Button>
        <Button type="submit" form="form-formacion" :loading="guardando">
          {{ editandoId !== null ? 'Guardar cambios' : 'Agregar formación' }}
        </Button>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="modalEliminarAbierto"
      title="Eliminar formación académica"
      :description="`¿Seguro que deseas eliminar «${formacionAEliminar?.titulo ?? ''}»?`"
      :loading="eliminando"
      @close="modalEliminarAbierto = false"
      @confirm="confirmarEliminar"
    />
  </Card>
</template>
