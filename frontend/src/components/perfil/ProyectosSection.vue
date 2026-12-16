<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { ExternalLink, FolderGit2, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import type { ProyectoPortafolio } from '@/types/models'
import {
  actualizarProyecto,
  crearProyecto,
  eliminarProyecto,
  listarProyectos,
} from '@/services/proyectoService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'
import Skeleton from '@/components/ui/Skeleton.vue'

const { showSuccess, showError } = useToast()

const proyectos = ref<ProyectoPortafolio[]>([])
const cargando = ref(false)
const guardando = ref(false)
const modalAbierto = ref(false)
const editandoId = ref<number | null>(null)
const proyectoAEliminar = ref<ProyectoPortafolio | null>(null)
const eliminando = ref(false)

const form = reactive({
  titulo: '',
  descripcion: '',
  tecnologiasTexto: '',
  url: '',
  repositorio_url: '',
})

async function cargar(): Promise<void> {
  cargando.value = true
  try {
    proyectos.value = await listarProyectos()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar tu portafolio de proyectos.'))
  } finally {
    cargando.value = false
  }
}

function abrirNuevo(): void {
  editandoId.value = null
  form.titulo = ''
  form.descripcion = ''
  form.tecnologiasTexto = ''
  form.url = ''
  form.repositorio_url = ''
  modalAbierto.value = true
}

function abrirEditar(proyecto: ProyectoPortafolio): void {
  editandoId.value = proyecto.id_proyecto
  form.titulo = proyecto.titulo
  form.descripcion = proyecto.descripcion
  form.tecnologiasTexto = (proyecto.tecnologias ?? []).join(', ')
  form.url = proyecto.url ?? ''
  form.repositorio_url = proyecto.repositorio_url ?? ''
  modalAbierto.value = true
}

async function guardar(): Promise<void> {
  guardando.value = true
  try {
    const payload = {
      titulo: form.titulo.trim(),
      descripcion: form.descripcion.trim(),
      tecnologias: form.tecnologiasTexto
        .split(',')
        .map((t) => t.trim())
        .filter(Boolean),
      url: form.url.trim() || null,
      repositorio_url: form.repositorio_url.trim() || null,
    }

    if (editandoId.value) {
      await actualizarProyecto(editandoId.value, payload)
      showSuccess('Proyecto actualizado correctamente.')
    } else {
      await crearProyecto(payload)
      showSuccess('Proyecto agregado al portafolio.')
    }
    modalAbierto.value = false
    await cargar()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo guardar el proyecto.'))
  } finally {
    guardando.value = false
  }
}

async function confirmarEliminacion(): Promise<void> {
  if (!proyectoAEliminar.value) return
  eliminando.value = true
  try {
    await eliminarProyecto(proyectoAEliminar.value.id_proyecto)
    showSuccess('Proyecto eliminado del portafolio.')
    proyectoAEliminar.value = null
    await cargar()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar el proyecto.'))
  } finally {
    eliminando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <Card
    eyebrow="Portafolio"
    title="Portafolio de proyectos"
    description="Registra tus proyectos destacados para que la IA los recomiende según cada vacante (RF-04)."
  >
    <template #actions>
      <Button size="sm" @click="abrirNuevo">
        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
        Agregar proyecto
      </Button>
    </template>

    <div v-if="cargando" class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div
        v-for="i in 2"
        :key="i"
        class="p-4 rounded-[var(--radius-md)] border border-border bg-surface-muted/30"
      >
        <Skeleton :lines="3" />
      </div>
    </div>

    <EmptyState
      v-else-if="proyectos.length === 0"
      title="Aún no registraste proyectos"
      description="Agrega proyectos personales o académicos con sus tecnologías para mejorar las sugerencias de la IA."
      :icon="FolderGit2"
    >
      <template #action>
        <Button size="sm" variant="secondary" @click="abrirNuevo">
          <Plus class="w-3.5 h-3.5" aria-hidden="true" />
          Agregar primer proyecto
        </Button>
      </template>
    </EmptyState>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <article
        v-for="proyecto in proyectos"
        :key="proyecto.id_proyecto"
        class="p-4 rounded-[var(--radius-md)] border border-border bg-surface-muted/30 hover:bg-surface hover:border-navy-200 transition-colors flex flex-col justify-between gap-3"
      >
        <div class="space-y-2">
          <div class="flex items-start justify-between gap-2">
            <h4 class="font-semibold text-navy-950 text-sm flex items-start gap-2">
              <span
                class="inline-flex items-center justify-center w-8 h-8 rounded-[var(--radius-sm)] bg-navy-100 text-navy-800 shrink-0"
                aria-hidden="true"
              >
                <FolderGit2 class="w-4 h-4" />
              </span>
              <span class="pt-1.5">{{ proyecto.titulo }}</span>
            </h4>
            <div class="flex items-center gap-0.5 shrink-0">
              <button
                type="button"
                class="p-1.5 text-ink-500 hover:text-navy-900 hover:bg-surface-muted rounded-[var(--radius-sm)] transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy-500"
                aria-label="Editar proyecto"
                title="Editar proyecto"
                @click="abrirEditar(proyecto)"
              >
                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
              </button>
              <button
                type="button"
                class="p-1.5 text-ink-500 hover:text-danger-text hover:bg-danger-bg rounded-[var(--radius-sm)] transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-text/40"
                aria-label="Eliminar proyecto"
                title="Eliminar proyecto"
                @click="proyectoAEliminar = proyecto"
              >
                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
              </button>
            </div>
          </div>

          <p class="text-xs text-ink-700 leading-relaxed">{{ proyecto.descripcion }}</p>

          <div v-if="proyecto.tecnologias.length" class="flex flex-wrap gap-1.5 pt-1">
            <Badge v-for="tec in proyecto.tecnologias" :key="tec" variant="navy">
              {{ tec }}
            </Badge>
          </div>
        </div>

        <div class="flex items-center gap-3 pt-2 border-t border-border text-xs">
          <a
            v-if="proyecto.url"
            :href="proyecto.url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1 text-navy-800 hover:text-navy-950 hover:underline underline-offset-4 font-semibold"
          >
            Demo
            <ExternalLink class="w-3 h-3" aria-hidden="true" />
          </a>
          <a
            v-if="proyecto.repositorio_url"
            :href="proyecto.repositorio_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1 text-ink-600 hover:text-navy-900 hover:underline underline-offset-4"
          >
            Repositorio
            <ExternalLink class="w-3 h-3" aria-hidden="true" />
          </a>
        </div>
      </article>
    </div>

    <Modal
      :open="modalAbierto"
      :title="editandoId ? 'Editar proyecto' : 'Nuevo proyecto de portafolio'"
      @close="modalAbierto = false"
    >
      <form id="form-proyecto" class="space-y-4" @submit.prevent="guardar">
        <Input
          v-model="form.titulo"
          label="Título del proyecto"
          placeholder="Ej. Plataforma E-commerce API"
          required
        />
        <Textarea
          v-model="form.descripcion"
          label="Descripción"
          placeholder="Describe el problema resuelto, arquitectura e impacto."
          :rows="3"
          required
        />
        <Input
          v-model="form.tecnologiasTexto"
          label="Tecnologías (separadas por coma)"
          placeholder="Laravel, Vue.js, TypeScript, MySQL, Docker"
        />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <Input
            v-model="form.url"
            label="URL Demo (opcional)"
            type="url"
            placeholder="https://mi-proyecto.dev"
          />
          <Input
            v-model="form.repositorio_url"
            label="Repositorio Git (opcional)"
            type="url"
            placeholder="https://github.com/usuario/repo"
          />
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" size="sm" @click="modalAbierto = false">Cancelar</Button>
        <Button type="submit" form="form-proyecto" size="sm" :loading="guardando">Guardar</Button>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="Boolean(proyectoAEliminar)"
      title="Eliminar proyecto"
      :description="`¿Deseas eliminar '${proyectoAEliminar?.titulo ?? ''}' de tu portafolio?`"
      :loading="eliminando"
      @close="proyectoAEliminar = null"
      @confirm="confirmarEliminacion"
    />
  </Card>
</template>
