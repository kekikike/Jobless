<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { Copy, Download, FileText, Pencil, Plus, Sparkles, Trash2 } from 'lucide-vue-next'
import type { CartaPresentacion } from '@/types/models'
import {
  actualizarCarta,
  crearCarta,
  eliminarCarta,
  listarCartas,
} from '@/services/cartaService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import AppLayout from '@/layouts/AppLayout.vue'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Skeleton from '@/components/ui/Skeleton.vue'

const { showSuccess, showError } = useToast()

const cartas = ref<CartaPresentacion[]>([])
const cargando = ref(false)
const modalAbierto = ref(false)
const guardando = ref(false)
const editandoId = ref<number | null>(null)

const form = reactive({
  titulo: '',
  contenido: '',
  id_oferta: null as number | null,
})

async function cargar(): Promise<void> {
  cargando.value = true
  try {
    cartas.value = await listarCartas()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudieron cargar tus cartas de presentación.'))
  } finally {
    cargando.value = false
  }
}

function abrirNueva(): void {
  editandoId.value = null
  form.titulo = ''
  form.contenido = ''
  form.id_oferta = null
  modalAbierto.value = true
}

function abrirEditar(carta: CartaPresentacion): void {
  editandoId.value = carta.id_carta
  form.titulo = carta.titulo
  form.contenido = carta.contenido
  form.id_oferta = carta.id_oferta
  modalAbierto.value = true
}

async function guardar(): Promise<void> {
  guardando.value = true
  try {
    const payload = {
      titulo: form.titulo.trim(),
      contenido: form.contenido.trim(),
      id_oferta: form.id_oferta,
    }
    if (editandoId.value) {
      await actualizarCarta(editandoId.value, payload)
      showSuccess('Carta actualizada.')
    } else {
      await crearCarta(payload)
      showSuccess('Carta guardada.')
    }
    modalAbierto.value = false
    await cargar()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo guardar la carta.'))
  } finally {
    guardando.value = false
  }
}

async function copiar(carta: CartaPresentacion): Promise<void> {
  await navigator.clipboard.writeText(carta.contenido)
  showSuccess('Contenido copiado al portapapeles.')
}

function exportarTxt(carta: CartaPresentacion): void {
  const blob = new Blob([`${carta.titulo}\n\n${carta.contenido}`], { type: 'text/plain;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `${carta.titulo.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.txt`
  link.click()
  URL.revokeObjectURL(url)
}

async function borrar(carta: CartaPresentacion): Promise<void> {
  try {
    await eliminarCarta(carta.id_carta)
    showSuccess('Carta eliminada.')
    await cargar()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la carta.'))
  }
}

onMounted(cargar)
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-2 border-b border-border">
        <div class="space-y-1">
          <h1 class="text-2xl font-semibold text-navy-900 tracking-[-0.02em]">
            Cartas de presentación
          </h1>
          <p class="text-sm text-ink-500">
            Administra, edita, copia o exporta las cartas generadas con IA para tus postulaciones (RF-15 y RF-17).
          </p>
        </div>
        <Button size="sm" @click="abrirNueva">
          <Plus class="w-4 h-4" />
          Nueva carta manual
        </Button>
      </header>

      <div v-if="cargando" class="space-y-4">
        <Card v-for="i in 2" :key="i"><Skeleton :lines="4" /></Card>
      </div>

      <EmptyState
        v-else-if="cartas.length === 0"
        title="Todavía no tienes cartas guardadas"
        description="Abre cualquier vacante en Ofertas y haz clic en 'Generar carta con IA', o redacta una carta manual."
      />

      <div v-else class="space-y-4">
        <Card v-for="carta in cartas" :key="carta.id_carta">
          <div class="space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="space-y-1">
                <h2 class="text-base font-semibold text-navy-900 flex items-center gap-2">
                  <FileText class="w-4 h-4 text-navy-800 shrink-0" />
                  {{ carta.titulo }}
                </h2>
                <div class="flex items-center gap-2">
                  <Badge :variant="carta.generada_con_ia ? 'navy' : 'neutral'">
                    <Sparkles v-if="carta.generada_con_ia" class="w-3 h-3 mr-1" />
                    {{ carta.generada_con_ia ? 'Generada con Gemini IA' : 'Manual' }}
                  </Badge>
                  <span v-if="carta.oferta" class="text-xs text-ink-500">
                    Vacante: {{ carta.oferta.empresa }}
                  </span>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-1.5">
                <Button variant="secondary" size="sm" @click="copiar(carta)">
                  <Copy class="w-3.5 h-3.5" />
                  Copiar
                </Button>
                <Button variant="secondary" size="sm" @click="exportarTxt(carta)">
                  <Download class="w-3.5 h-3.5" />
                  Exportar .txt
                </Button>
                <Button variant="ghost" size="sm" @click="abrirEditar(carta)">
                  <Pencil class="w-3.5 h-3.5" />
                </Button>
                <Button variant="ghost" size="sm" @click="borrar(carta)">
                  <Trash2 class="w-3.5 h-3.5 text-danger-text" />
                </Button>
              </div>
            </div>

            <pre class="whitespace-pre-wrap font-sans text-sm text-ink-700 bg-surface-muted/60 border border-border rounded-[var(--radius-md)] p-4 leading-relaxed">{{ carta.contenido }}</pre>
          </div>
        </Card>
      </div>

      <Modal
        :open="modalAbierto"
        :title="editandoId ? 'Editar carta de presentación' : 'Nueva carta de presentación'"
        size="lg"
        @close="modalAbierto = false"
      >
        <form id="form-carta" class="space-y-4" @submit.prevent="guardar">
          <Input
            v-model="form.titulo"
            label="Título"
            placeholder="Ej. Carta para Full Stack Developer — AndesCloud"
            required
          />
          <Textarea
            v-model="form.contenido"
            label="Contenido"
            :rows="10"
            placeholder="Redacta o ajusta el contenido de tu carta..."
            required
          />
        </form>
        <template #footer>
          <Button variant="secondary" size="sm" @click="modalAbierto = false">Cancelar</Button>
          <Button type="submit" form="form-carta" size="sm" :loading="guardando">Guardar</Button>
        </template>
      </Modal>
    </div>
  </AppLayout>
</template>
