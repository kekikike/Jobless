<script setup lang="ts">
import { reactive, ref } from 'vue'
import { ExternalLink, Link2, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import type { EnlaceProfesional } from '@/types/models'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Input from '@/components/ui/Input.vue'
import Select from '@/components/ui/Select.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Badge from '@/components/ui/Badge.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const perfilStore = usePerfilStore()
const { getError, setFromError, clearField, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const tiposEnlace = [
  { value: 'GitHub', label: 'GitHub' },
  { value: 'LinkedIn', label: 'LinkedIn' },
  { value: 'Portafolio', label: 'Portafolio web' },
  { value: 'GitLab', label: 'GitLab' },
  { value: 'Otro', label: 'Otro' },
]

const modalAbierto = ref(false)
const editandoId = ref<number | null>(null)
const guardando = ref(false)

const modalEliminarAbierto = ref(false)
const enlaceAEliminar = ref<EnlaceProfesional | null>(null)
const eliminando = ref(false)

const form = reactive({
  tipo: 'GitHub',
  url: '',
})

function abrirCrear(): void {
  clearAll()
  editandoId.value = null
  form.tipo = 'GitHub'
  form.url = ''
  modalAbierto.value = true
}

function abrirEditar(enlace: EnlaceProfesional): void {
  clearAll()
  editandoId.value = enlace.id_enlace
  form.tipo = enlace.tipo
  form.url = enlace.url
  modalAbierto.value = true
}

function solicitarEliminar(enlace: EnlaceProfesional): void {
  enlaceAEliminar.value = enlace
  modalEliminarAbierto.value = true
}

async function handleGuardar(): Promise<void> {
  clearAll()
  guardando.value = true
  try {
    const payload = {
      tipo: form.tipo.trim(),
      url: form.url.trim(),
    }
    if (editandoId.value !== null) {
      await perfilStore.actualizarEnlace(editandoId.value, payload)
      showSuccess('Enlace profesional actualizado.')
    } else {
      await perfilStore.crearEnlace(payload)
      showSuccess('Enlace profesional agregado.')
    }
    modalAbierto.value = false
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo guardar el enlace.'))
    }
  } finally {
    guardando.value = false
  }
}

async function confirmarEliminar(): Promise<void> {
  if (!enlaceAEliminar.value) return
  eliminando.value = true
  try {
    await perfilStore.eliminarEnlace(enlaceAEliminar.value.id_enlace)
    showSuccess('Enlace profesional eliminado.')
    modalEliminarAbierto.value = false
    enlaceAEliminar.value = null
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar el enlace.'))
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <Card
    eyebrow="Contacto"
    title="Enlaces profesionales"
    description="Repositorios de código, perfil de LinkedIn y sitio personal."
  >
    <template #actions>
      <Button size="sm" @click="abrirCrear">
        <Plus class="w-4 h-4" aria-hidden="true" />
        Agregar enlace
      </Button>
    </template>

    <EmptyState
      v-if="perfilStore.enlaces.length === 0"
      title="Aún no registras enlaces profesionales"
      description="Agrega tu GitHub, LinkedIn o portafolio para respaldar tu perfil."
      :icon="Link2"
    >
      <template #action>
        <Button size="sm" variant="secondary" @click="abrirCrear">
          <Plus class="w-4 h-4" aria-hidden="true" />
          Agregar primer enlace
        </Button>
      </template>
    </EmptyState>

    <ul v-else class="space-y-2.5">
      <li
        v-for="enlace in perfilStore.enlaces"
        :key="enlace.id_enlace"
        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-[var(--radius-md)] border border-border bg-surface-muted/30 hover:bg-surface hover:border-navy-200 transition-colors"
      >
        <div class="min-w-0 flex items-center gap-3">
          <span
            class="inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] bg-navy-100 text-navy-800 shrink-0"
            aria-hidden="true"
          >
            <Link2 class="w-4 h-4" />
          </span>
          <div class="min-w-0 space-y-1">
            <Badge variant="navy">{{ enlace.tipo }}</Badge>
            <a
              :href="enlace.url"
              target="_blank"
              rel="noopener noreferrer"
              class="group flex items-center gap-1.5 text-sm text-navy-800 hover:text-navy-950 underline-offset-4 hover:underline decoration-acid-500 decoration-2 truncate"
            >
              <span class="truncate">{{ enlace.url }}</span>
              <ExternalLink
                class="w-3.5 h-3.5 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                aria-hidden="true"
              />
            </a>
          </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          <Button
            size="sm"
            variant="ghost"
            :aria-label="`Editar enlace ${enlace.tipo}`"
            @click="abrirEditar(enlace)"
          >
            <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
            Editar
          </Button>
          <Button
            size="sm"
            variant="ghost"
            class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
            :aria-label="`Eliminar enlace ${enlace.tipo}`"
            @click="solicitarEliminar(enlace)"
          >
            <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
            Eliminar
          </Button>
        </div>
      </li>
    </ul>

    <Modal
      :open="modalAbierto"
      :title="editandoId !== null ? 'Editar enlace profesional' : 'Agregar enlace profesional'"
      @close="modalAbierto = false"
    >
      <form id="form-enlace" class="space-y-4" @submit.prevent="handleGuardar">
        <Select
          v-model="form.tipo"
          label="Tipo de enlace"
          :options="tiposEnlace"
          :error="getError('tipo')"
          required
          @change="clearField('tipo')"
        />
        <Input
          v-model="form.url"
          label="URL"
          type="url"
          placeholder="https://github.com/usuario"
          :maxlength="255"
          :error="getError('url')"
          required
          @input="clearField('url')"
        />
      </form>
      <template #footer>
        <Button variant="secondary" :disabled="guardando" @click="modalAbierto = false">
          Cancelar
        </Button>
        <Button type="submit" form="form-enlace" :loading="guardando">
          {{ editandoId !== null ? 'Guardar cambios' : 'Agregar enlace' }}
        </Button>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="modalEliminarAbierto"
      title="Eliminar enlace"
      :description="`¿Seguro que deseas eliminar el enlace de ${enlaceAEliminar?.tipo ?? 'este recurso'}?`"
      :loading="eliminando"
      @close="modalEliminarAbierto = false"
      @confirm="confirmarEliminar"
    />
  </Card>
</template>
