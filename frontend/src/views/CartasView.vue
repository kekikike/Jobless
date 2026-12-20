<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { Check, Copy, Download, FileText, Pencil, Plus, Sparkles, Trash2 } from 'lucide-vue-next'
import type { CartaPresentacion, OfertaLaboral } from '@/types/models'
import {
  actualizarCarta,
  crearCarta,
  eliminarCarta,
  generarCartaIA,
  listarCartas,
} from '@/services/cartaService'
import { listarOfertas } from '@/services/ofertaService'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Select from '@/components/ui/Select.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Modal from '@/components/ui/Modal.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import ConfirmDeleteModal from '@/components/ui/ConfirmDeleteModal.vue'

const { showSuccess, showError } = useToast()
const { getError, setFromError, clearField, clearAll } = useFormErrors()

const cartas = ref<CartaPresentacion[]>([])
const cargando = ref(false)
const modalAbierto = ref(false)
const guardando = ref(false)
const editandoId = ref<number | null>(null)
const copiadaId = ref<number | null>(null)
let copiaTimeout: number | undefined

const cartaAEliminar = ref<CartaPresentacion | null>(null)
const eliminando = ref(false)

const modalGenerarIA = ref(false)
const generandoIA = ref(false)
const ofertasDisponibles = ref<OfertaLaboral[]>([])
const formIA = reactive<{
  id_oferta: string
  tono: 'profesional' | 'cercano' | 'directo'
}>({
  id_oferta: '',
  tono: 'profesional',
})

const opcionesOfertas = computed(() =>
  ofertasDisponibles.value.map((o) => ({
    value: o.id_oferta,
    label: `${o.titulo} — ${o.empresa}`,
  })),
)

const opcionesTono = [
  { value: 'profesional', label: 'Profesional' },
  { value: 'cercano', label: 'Cercano' },
  { value: 'directo', label: 'Directo' },
]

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
  clearAll()
  editandoId.value = null
  form.titulo = ''
  form.contenido = ''
  form.id_oferta = null
  modalAbierto.value = true
}

function abrirEditar(carta: CartaPresentacion): void {
  clearAll()
  editandoId.value = carta.id_carta
  form.titulo = carta.titulo
  form.contenido = carta.contenido
  form.id_oferta = carta.id_oferta
  modalAbierto.value = true
}

async function guardar(): Promise<void> {
  clearAll()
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
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo guardar la carta.'))
    }
  } finally {
    guardando.value = false
  }
}

async function copiar(carta: CartaPresentacion): Promise<void> {
  try {
    await navigator.clipboard.writeText(carta.contenido)
  } catch {
    showError('No se pudo copiar el contenido al portapapeles.')
    return
  }
  copiadaId.value = carta.id_carta
  showSuccess('Contenido copiado al portapapeles.')
  window.clearTimeout(copiaTimeout)
  copiaTimeout = window.setTimeout(() => {
    if (copiadaId.value === carta.id_carta) {
      copiadaId.value = null
    }
  }, 1800)
}

function exportarTxt(carta: CartaPresentacion): void {
  const blob = new Blob([`${carta.titulo}\n\n${carta.contenido}`], {
    type: 'text/plain;charset=utf-8',
  })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `${carta.titulo.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.txt`
  link.click()
  URL.revokeObjectURL(url)
}

function solicitarEliminar(carta: CartaPresentacion): void {
  cartaAEliminar.value = carta
}

async function confirmarEliminar(): Promise<void> {
  if (!cartaAEliminar.value) return
  eliminando.value = true
  try {
    await eliminarCarta(cartaAEliminar.value.id_carta)
    showSuccess('Carta eliminada.')
    cartaAEliminar.value = null
    await cargar()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la carta.'))
  } finally {
    eliminando.value = false
  }
}

async function abrirGenerarIA(): Promise<void> {
  clearAll()
  modalGenerarIA.value = true
  if (ofertasDisponibles.value.length === 0) {
    try {
      const res = await listarOfertas({ page: 1 })
      ofertasDisponibles.value = res.data
    } catch {
      ofertasDisponibles.value = []
    }
  }
}

async function handleGenerarConIA(): Promise<void> {
  clearAll()
  if (!formIA.id_oferta) {
    showError('Selecciona una oferta laboral para generar la carta.')
    return
  }
  generandoIA.value = true
  try {
    const res = await generarCartaIA(Number(formIA.id_oferta), formIA.tono)
    if (res.data.generada_con_ia) {
      showSuccess(res.message)
    } else {
      showError(res.message)
    }
    modalGenerarIA.value = false
    formIA.id_oferta = ''
    await cargar()
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo generar la carta con IA.'))
    }
  } finally {
    generandoIA.value = false
  }
}

onMounted(cargar)
onBeforeUnmount(() => window.clearTimeout(copiaTimeout))
</script>

<template>
  <div class="space-y-6">
    <PageHeader
      eyebrow="Documentos"
      title="Cartas de presentación"
      description="Administra, edita, copia o exporta las cartas generadas con IA para tus postulaciones."
    >
      <Button variant="secondary" size="sm" @click="abrirNueva">
        <Plus class="w-4 h-4" aria-hidden="true" />
        Nueva carta manual
      </Button>
      <Button variant="accent" size="sm" @click="abrirGenerarIA">
        <Sparkles class="w-4 h-4" aria-hidden="true" />
        Generar con Gemini IA
      </Button>
    </PageHeader>

    <div v-if="cargando" class="space-y-4">
      <Card v-for="i in 2" :key="i"><Skeleton :lines="4" /></Card>
    </div>

    <EmptyState
      v-else-if="cartas.length === 0"
      title="Todavía no tienes cartas guardadas"
      description="Abre cualquier vacante en Ofertas y haz clic en 'Generar carta con IA', o redacta una carta manual."
      :icon="FileText"
    >
      <template #action>
        <Button variant="secondary" size="sm" @click="abrirNueva">
          <Plus class="w-4 h-4" aria-hidden="true" />
          Nueva carta manual
        </Button>
      </template>
    </EmptyState>

    <div v-else class="space-y-4">
      <Card
        v-for="(carta, index) in cartas"
        :key="carta.id_carta"
        no-padding
        class="section-reveal relative overflow-hidden"
        :style="{ animationDelay: `${Math.min(index, 6) * 50}ms` }"
      >
        <span
          class="absolute inset-y-0 left-0 w-1.5 bg-gradient-to-b from-navy-800 via-navy-500 to-acid-300"
          aria-hidden="true"
        />
        <div class="space-y-4 p-5 pl-6 sm:p-6 sm:pl-7">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3.5 min-w-0">
              <span
                class="inline-flex items-center justify-center w-10 h-10 rounded-[var(--radius-md)] bg-navy-100 text-navy-800 shrink-0"
                aria-hidden="true"
              >
                <FileText class="w-[18px] h-[18px]" />
              </span>
              <div class="space-y-1.5 min-w-0">
                <h2 class="font-display text-lg font-bold text-navy-950 leading-snug">
                  {{ carta.titulo }}
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                  <Badge :variant="carta.generada_con_ia ? 'acid' : 'neutral'">
                    <Sparkles v-if="carta.generada_con_ia" class="w-3 h-3" aria-hidden="true" />
                    {{ carta.generada_con_ia ? 'Generada con Gemini IA' : 'Manual' }}
                  </Badge>
                  <span v-if="carta.oferta" class="text-xs text-ink-500">
                    Vacante: {{ carta.oferta.empresa }}
                  </span>
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
              <Button variant="secondary" size="sm" @click="copiar(carta)">
                <Check
                  v-if="copiadaId === carta.id_carta"
                  class="w-3.5 h-3.5 text-success-text"
                  aria-hidden="true"
                />
                <Copy v-else class="w-3.5 h-3.5" aria-hidden="true" />
                {{ copiadaId === carta.id_carta ? '¡Copiado!' : 'Copiar' }}
              </Button>
              <Button variant="secondary" size="sm" @click="exportarTxt(carta)">
                <Download class="w-3.5 h-3.5" aria-hidden="true" />
                Exportar .txt
              </Button>
              <Button
                variant="ghost"
                size="sm"
                aria-label="Editar carta"
                title="Editar carta"
                @click="abrirEditar(carta)"
              >
                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
              </Button>
              <Button
                variant="ghost"
                size="sm"
                class="text-danger-text hover:bg-danger-bg hover:text-danger-text"
                aria-label="Eliminar carta"
                title="Eliminar carta"
                @click="solicitarEliminar(carta)"
              >
                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
              </Button>
            </div>
          </div>

          <pre
            class="whitespace-pre-wrap font-sans text-sm text-ink-700 bg-surface-muted/50 border border-border rounded-[var(--radius-md)] p-4 leading-relaxed"
            >{{ carta.contenido }}</pre>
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
          :maxlength="200"
          :error="getError('titulo')"
          required
          @input="clearField('titulo')"
        />
        <Textarea
          v-model="form.contenido"
          label="Contenido"
          :rows="10"
          placeholder="Redacta o ajusta el contenido de tu carta..."
          :maxlength="10000"
          :error="getError('contenido')"
          required
          @input="clearField('contenido')"
        />
      </form>
      <template #footer>
        <Button variant="secondary" size="sm" @click="modalAbierto = false">Cancelar</Button>
        <Button type="submit" form="form-carta" size="sm" :loading="guardando">Guardar</Button>
      </template>
    </Modal>

    <Modal
      :open="modalGenerarIA"
      title="Generar carta personalizada con Gemini IA"
      description="Redacta un borrador adaptado a tu perfil, portafolio y los requisitos de la vacante."
      @close="modalGenerarIA = false"
    >
      <form id="form-carta-ia" class="space-y-4" @submit.prevent="handleGenerarConIA">
        <Select
          v-model="formIA.id_oferta"
          label="Oferta laboral objetivo"
          :options="opcionesOfertas"
          placeholder="Selecciona una vacante"
          :error="getError('id_oferta')"
          required
        />
        <Select
          v-model="formIA.tono"
          label="Tono de redacción"
          :options="opcionesTono"
          :error="getError('tono')"
          required
        />
      </form>
      <template #footer>
        <Button variant="secondary" size="sm" @click="modalGenerarIA = false">Cancelar</Button>
        <Button type="submit" form="form-carta-ia" variant="accent" size="sm" :loading="generandoIA">
          <Sparkles class="w-3.5 h-3.5" aria-hidden="true" />
          Generar con IA
        </Button>
      </template>
    </Modal>

    <ConfirmDeleteModal
      :open="Boolean(cartaAEliminar)"
      title="Eliminar carta de presentación"
      :description="`¿Seguro que deseas eliminar «${cartaAEliminar?.titulo ?? ''}»? Esta acción no se puede deshacer.`"
      :loading="eliminando"
      @close="cartaAEliminar = null"
      @confirm="confirmarEliminar"
    />
  </div>
</template>
