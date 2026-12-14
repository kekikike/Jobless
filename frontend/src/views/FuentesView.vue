<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { AlertCircle, CheckCircle2, Globe, Play, Plus, RefreshCw, Trash2 } from 'lucide-vue-next'
import type { FuentePortal, RegistroError } from '@/types/models'
import {
  actualizarFuente,
  crearFuente,
  ejecutarFuentes,
  eliminarFuente,
  ingerirUrl,
  listarErrores,
  listarFuentes,
  listarTareas,
  resolverError,
  type TareaIngestaItem,
} from '@/services/fuenteService'
import { extractErrorMessage } from '@/services/api'
import { useToast } from '@/composables/useToast'
import AppLayout from '@/layouts/AppLayout.vue'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'
import Input from '@/components/ui/Input.vue'
import Modal from '@/components/ui/Modal.vue'

const { showSuccess, showError } = useToast()

const fuentes = ref<FuentePortal[]>([])
const errores = ref<RegistroError[]>([])
const tareas = ref<TareaIngestaItem[]>([])
const cargando = ref(false)
const rastreandoUrl = ref(false)
const ejecutandoLote = ref(false)
const modalFuente = ref(false)
const guardandoFuente = ref(false)

const urlDirecta = ref('')
const usarIAEnUrl = ref(false)

const nuevaFuente = reactive({
  nombre: '',
  url_base: '',
  frecuencia_minutos: 1440,
})

async function cargarTodo(): Promise<void> {
  cargando.value = true
  try {
    const [f, e, t] = await Promise.all([listarFuentes(), listarErrores(), listarTareas()])
    fuentes.value = f
    errores.value = e
    tareas.value = t
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cargar el módulo de fuentes e ingesta.'))
  } finally {
    cargando.value = false
  }
}

async function handleRastrearUrl(): Promise<void> {
  if (!urlDirecta.value.trim()) return
  rastreandoUrl.value = true
  try {
    const res = await ingerirUrl({
      url: urlDirecta.value.trim(),
      usar_ia: usarIAEnUrl.value,
    })
    showSuccess(res.message)
    urlDirecta.value = ''
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'Error al rastrear la URL con Firecrawl.'))
    await cargarTodo()
  } finally {
    rastreandoUrl.value = false
  }
}

async function handleEjecutarFuentes(idFuente?: number): Promise<void> {
  ejecutandoLote.value = true
  try {
    const res = await ejecutarFuentes(idFuente)
    showSuccess(
      `Ingesta completada: ${res.creadas} creadas, ${res.duplicadas} duplicadas, ${res.errores} errores.`,
    )
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo ejecutar la ingesta programada.'))
  } finally {
    ejecutandoLote.value = false
  }
}

async function handleCrearFuente(): Promise<void> {
  guardandoFuente.value = true
  try {
    await crearFuente({
      nombre: nuevaFuente.nombre.trim(),
      url_base: nuevaFuente.url_base.trim(),
      activa: true,
      frecuencia_minutos: Number(nuevaFuente.frecuencia_minutos) || 1440,
    })
    showSuccess('Fuente registrada correctamente.')
    modalFuente.value = false
    nuevaFuente.nombre = ''
    nuevaFuente.url_base = ''
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo registrar la fuente.'))
  } finally {
    guardandoFuente.value = false
  }
}

async function handleToggleFuente(fuente: FuentePortal): Promise<void> {
  try {
    await actualizarFuente(fuente.id_fuente, { activa: !fuente.activa })
    showSuccess(fuente.activa ? 'Fuente pausada.' : 'Fuente activada.')
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo cambiar el estado de la fuente.'))
  }
}

async function handleEliminarFuente(id: number): Promise<void> {
  try {
    await eliminarFuente(id)
    showSuccess('Fuente eliminada.')
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo eliminar la fuente.'))
  }
}

async function handleResolverError(id: number): Promise<void> {
  try {
    await resolverError(id)
    showSuccess('Incidencia marcada como resuelta.')
    await cargarTodo()
  } catch (error) {
    showError(extractErrorMessage(error, 'No se pudo actualizar el registro de error.'))
  }
}

onMounted(cargarTodo)
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-2 border-b border-border">
        <div class="space-y-1">
          <h1 class="text-2xl font-semibold text-navy-900 tracking-[-0.02em]">
            Fuentes, Firecrawl y Monitoreo
          </h1>
          <p class="text-sm text-ink-500">
            Administra portales de empleo, rastrea vacantes en tiempo real con Firecrawl y supervisa errores (RF-05 a RF-10).
          </p>
        </div>
        <div class="flex items-center gap-2">
          <Button variant="secondary" size="sm" :loading="ejecutandoLote" @click="handleEjecutarFuentes()">
            <RefreshCw class="w-3.5 h-3.5" />
            Ejecutar fuentes activas
          </Button>
          <Button size="sm" @click="modalFuente = true">
            <Plus class="w-3.5 h-3.5" />
            Nueva fuente
          </Button>
        </div>
      </header>

      <Card
        title="Extraer vacante desde URL (Firecrawl)"
        description="Pega la URL de una oferta laboral para convertirla a JSON limpio, deduplicarla y detectar sus tecnologías."
      >
        <form class="space-y-3" @submit.prevent="handleRastrearUrl">
          <div class="flex flex-col sm:flex-row gap-3 items-end">
            <div class="flex-1 w-full">
              <Input
                v-model="urlDirecta"
                label="URL de la vacante"
                type="url"
                placeholder="https://remoteok.com/remote-jobs/..."
                required
              />
            </div>
            <Button type="submit" :loading="rastreandoUrl">
              <Play class="w-4 h-4" />
              Rastrear con Firecrawl
            </Button>
          </div>
          <label class="inline-flex items-center gap-2 text-xs text-ink-600 cursor-pointer">
            <input v-model="usarIAEnUrl" type="checkbox" class="rounded border-border-strong" />
            Usar Gemini IA adicional para extracción de skills (desmarcado = detección local sin gastar cuota)
          </label>
        </form>
      </Card>

      <Card
        title="Catálogo de fuentes configuradas"
        description="Portales que el Scheduler de Laravel rastrea automáticamente cada día."
      >
        <div v-if="cargando" class="text-sm text-ink-500 py-4">Cargando fuentes...</div>
        <div v-else class="divide-y divide-border">
          <div
            v-for="fuente in fuentes"
            :key="fuente.id_fuente"
            class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="space-y-0.5 min-w-0">
              <p class="text-sm font-semibold text-navy-900 flex items-center gap-2">
                <Globe class="w-4 h-4 text-navy-800 shrink-0" />
                {{ fuente.nombre }}
                <Badge :variant="fuente.activa ? 'success' : 'neutral'">
                  {{ fuente.activa ? 'Activa' : 'Pausada' }}
                </Badge>
                <Badge variant="navy">Cada {{ fuente.frecuencia_minutos }} min</Badge>
              </p>
              <p class="text-xs text-ink-500 truncate">{{ fuente.url_base }}</p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
              <Badge variant="neutral" class="tabular-nums">
                {{ fuente.ofertas_count ?? 0 }} ofertas
              </Badge>
              <Button variant="ghost" size="sm" @click="handleToggleFuente(fuente)">
                {{ fuente.activa ? 'Pausar' : 'Activar' }}
              </Button>
              <Button
                variant="secondary"
                size="sm"
                :loading="ejecutandoLote"
                @click="handleEjecutarFuentes(fuente.id_fuente)"
              >
                <Play class="w-3.5 h-3.5" />
                Rastrear
              </Button>
              <Button variant="ghost" size="sm" @click="handleEliminarFuente(fuente.id_fuente)">
                <Trash2 class="w-3.5 h-3.5 text-danger-text" />
              </Button>
            </div>
          </div>
        </div>
      </Card>

      <Card
        title="Historial de ejecuciones de ingesta"
        description="Registro de tareas ejecutadas con Firecrawl (extraídas vs. nuevas deduplicadas)."
      >
        <div v-if="tareas.length === 0" class="text-sm text-ink-500 py-2">
          Aún no se registraron ejecuciones de ingesta.
        </div>
        <div v-else class="divide-y divide-border">
          <div
            v-for="t in tareas"
            :key="t.id_tarea"
            class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs"
          >
            <div class="flex items-center gap-2">
              <Badge :variant="t.estado === 'completada' ? 'success' : t.estado === 'fallida' ? 'danger' : 'warning'">
                {{ t.estado }}
              </Badge>
              <span class="font-medium text-ink-900">{{ t.fuente }}</span>
            </div>
            <div class="flex items-center gap-3 text-ink-600 tabular-nums">
              <span>Extraídas: {{ t.ofertas_extraidas }}</span>
              <span>Nuevas: {{ t.ofertas_nuevas }}</span>
              <span v-if="t.fecha_inicio" class="text-ink-500">
                {{ new Date(t.fecha_inicio).toLocaleString('es-BO') }}
              </span>
            </div>
          </div>
        </div>
      </Card>

      <Card
        title="Monitoreo y tolerancia a fallos (RF-10)"
        description="Registro reciente de errores de scraping o límites de API."
      >
        <div v-if="errores.length === 0" class="text-sm text-ink-500 py-2 flex items-center gap-2">
          <CheckCircle2 class="w-4 h-4 text-success-text" />
          Sin errores registrados. Todos los procesos operan con normalidad.
        </div>
        <ul v-else class="divide-y divide-border">
          <li
            v-for="err in errores"
            :key="err.id_error"
            class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <AlertCircle class="w-4 h-4 text-danger-text shrink-0" />
                <Badge :variant="err.resuelto ? 'success' : 'danger'">
                  {{ err.resuelto ? 'Resuelto' : 'Pendiente' }}
                </Badge>
                <Badge variant="neutral">{{ err.modulo }}</Badge>
              </div>
              <p class="text-xs text-ink-700">{{ err.mensaje }}</p>
            </div>
            <Button
              v-if="!err.resuelto"
              variant="secondary"
              size="sm"
              @click="handleResolverError(err.id_error)"
            >
              Marcar resuelto
            </Button>
          </li>
        </ul>
      </Card>

      <Modal :open="modalFuente" title="Registrar nueva fuente" @close="modalFuente = false">
        <form id="form-fuente" class="space-y-4" @submit.prevent="handleCrearFuente">
          <Input v-model="nuevaFuente.nombre" label="Nombre del portal" placeholder="Ej. GetOnBoard Tech" required />
          <Input v-model="nuevaFuente.url_base" label="URL base a rastrear" type="url" placeholder="https://..." required />
          <Input
            v-model="nuevaFuente.frecuencia_minutos"
            label="Frecuencia de rastreo (minutos)"
            type="number"
            min="15"
            max="10080"
          />
        </form>
        <template #footer>
          <Button variant="secondary" size="sm" @click="modalFuente = false">Cancelar</Button>
          <Button type="submit" form="form-fuente" size="sm" :loading="guardandoFuente">Guardar</Button>
        </template>
      </Modal>
    </div>
  </AppLayout>
</template>
