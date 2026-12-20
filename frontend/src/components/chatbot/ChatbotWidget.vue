<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRight, Bot, MessageSquare, RotateCcw, Send, X } from 'lucide-vue-next'
import {
  enviarMensajeChatbot,
  type ChatbotOfertaSugerida,
} from '@/services/chatbotService'
import { extractErrorMessage } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import Badge from '@/components/ui/Badge.vue'

interface MensajeChat {
  id: number
  autor: 'usuario' | 'bot'
  texto: string
  ofertas?: ChatbotOfertaSugerida[]
  sugerencias?: string[]
}

const router = useRouter()
const authStore = useAuthStore()

const abierto = ref(false)
const enviando = ref(false)
const inputTexto = ref('')
const contenedorMensajes = ref<HTMLElement | null>(null)
let siguienteId = 1

function crearMensajeInicial(): MensajeChat {
  const nombre = authStore.usuario?.nombre ?? 'postulante'
  return {
    id: siguienteId++,
    autor: 'bot',
    texto: `Hola, ${nombre}. Soy el asistente tradicional de búsqueda de empleo. Puedo recomendarte vacantes según las habilidades de tu perfil, buscar por tecnología o filtrar por modalidad.`,
    sugerencias: [
      'Empleos para mis habilidades',
      'Ofertas remotas',
      '¿Qué tecnologías aprender?',
      'Mejor pagados',
    ],
  }
}

const mensajes = ref<MensajeChat[]>([crearMensajeInicial()])

async function desplazarseAlFinal(): Promise<void> {
  await nextTick()
  if (contenedorMensajes.value) {
    contenedorMensajes.value.scrollTop = contenedorMensajes.value.scrollHeight
  }
}

function togglePanel(): void {
  abierto.value = !abierto.value
  if (abierto.value) {
    void desplazarseAlFinal()
  }
}

function reiniciarChat(): void {
  mensajes.value = [crearMensajeInicial()]
  void desplazarseAlFinal()
}

async function enviar(textoOpcional?: string): Promise<void> {
  const texto = (textoOpcional ?? inputTexto.value).trim()
  if (!texto || enviando.value) return

  if (!textoOpcional) {
    inputTexto.value = ''
  }

  mensajes.value.push({
    id: siguienteId++,
    autor: 'usuario',
    texto,
  })
  await desplazarseAlFinal()

  enviando.value = true
  try {
    const res = await enviarMensajeChatbot(texto)
    mensajes.value.push({
      id: siguienteId++,
      autor: 'bot',
      texto: res.respuesta,
      ofertas: res.ofertas,
      sugerencias: res.sugerencias,
    })
  } catch (error) {
    mensajes.value.push({
      id: siguienteId++,
      autor: 'bot',
      texto: extractErrorMessage(error, 'No pude procesar tu consulta en este momento.'),
      sugerencias: ['Empleos para mis habilidades', 'Ayuda'],
    })
  } finally {
    enviando.value = false
    await desplazarseAlFinal()
  }
}

async function irAOferta(oferta: ChatbotOfertaSugerida): Promise<void> {
  abierto.value = false
  await router.push({
    name: 'ofertas',
    query: { buscar: oferta.titulo },
  })
}

function handleKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && abierto.value) {
    abierto.value = false
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <div class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3">
    <Transition name="modal-fade">
      <section
        v-if="abierto"
        class="modal-panel w-[min(25rem,calc(100vw-2rem))] h-[min(34rem,calc(100vh-7rem))] bg-surface border border-border rounded-[var(--radius-xl)] shadow-[var(--shadow-modal)] flex flex-col overflow-hidden"
        role="dialog"
        aria-label="Asistente de búsqueda de empleo"
      >
        <header
          class="flex items-center justify-between gap-3 px-4 py-3 bg-navy-950 text-white border-b border-white/10"
        >
          <div class="flex items-center gap-2.5 min-w-0">
            <span
              class="inline-flex items-center justify-center w-8 h-8 rounded-[var(--radius-md)] bg-white/10 text-acid-300 shrink-0"
              aria-hidden="true"
            >
              <Bot class="w-4 h-4" />
            </span>
            <div class="min-w-0">
              <h2 class="text-sm font-semibold leading-tight truncate">Asistente de Empleo</h2>
              <p class="text-[11px] text-navy-200/75 truncate">
                Motor local por reglas · Sin IA externa
              </p>
            </div>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button
              type="button"
              class="p-1.5 rounded-[var(--radius-sm)] text-navy-200 hover:bg-white/10 hover:text-white transition-colors cursor-pointer"
              aria-label="Reiniciar conversación"
              title="Reiniciar conversación"
              @click="reiniciarChat"
            >
              <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
            <button
              type="button"
              class="p-1.5 rounded-[var(--radius-sm)] text-navy-200 hover:bg-white/10 hover:text-white transition-colors cursor-pointer"
              aria-label="Cerrar asistente"
              title="Cerrar asistente"
              @click="abierto = false"
            >
              <X class="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
        </header>

        <div
          ref="contenedorMensajes"
          class="flex-1 overflow-y-auto p-4 space-y-3.5 bg-canvas/70"
          aria-live="polite"
        >
          <div
            v-for="msg in mensajes"
            :key="msg.id"
            :class="['flex flex-col gap-2', msg.autor === 'usuario' ? 'items-end' : 'items-start']"
          >
            <div
              :class="[
                'max-w-[88%] px-3.5 py-2.5 rounded-[var(--radius-lg)] text-xs leading-relaxed',
                msg.autor === 'usuario'
                  ? 'bg-navy-900 text-white rounded-br-xs'
                  : 'bg-surface border border-border text-ink-800 rounded-bl-xs shadow-[var(--shadow-subtle)]',
              ]"
            >
              {{ msg.texto }}
            </div>

            <div v-if="msg.ofertas?.length" class="w-full space-y-2">
              <article
                v-for="oferta in msg.ofertas"
                :key="oferta.id_oferta"
                class="p-3 rounded-[var(--radius-md)] bg-surface border border-border shadow-[var(--shadow-subtle)] space-y-2"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-navy-950 leading-snug">
                      {{ oferta.titulo }}
                    </p>
                    <p class="text-[11px] text-ink-500 truncate">{{ oferta.empresa }}</p>
                  </div>
                  <Badge
                    :variant="oferta.afinidad >= 60 ? 'success' : oferta.afinidad > 0 ? 'navy' : 'neutral'"
                    class="shrink-0 tabular-nums"
                  >
                    {{ oferta.afinidad }}% match
                  </Badge>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                  <Badge variant="neutral" class="capitalize">{{ oferta.modalidad }}</Badge>
                  <Badge v-if="oferta.salario" variant="acid">{{ oferta.salario }}</Badge>
                </div>

                <p v-if="oferta.coincidentes.length" class="text-[11px] text-success-text">
                  Cumples: {{ oferta.coincidentes.join(', ') }}
                </p>

                <button
                  type="button"
                  class="inline-flex items-center gap-1 text-[11px] font-semibold text-navy-800 hover:text-navy-950 hover:underline cursor-pointer"
                  @click="irAOferta(oferta)"
                >
                  Ver en Ofertas
                  <ArrowRight class="w-3 h-3" aria-hidden="true" />
                </button>
              </article>
            </div>

            <div v-if="msg.sugerencias?.length" class="flex flex-wrap gap-1.5 max-w-full">
              <button
                v-for="sug in msg.sugerencias"
                :key="sug"
                type="button"
                :disabled="enviando"
                class="px-2.5 py-1 text-[11px] font-medium rounded-full border border-navy-200 bg-surface text-navy-800 hover:bg-navy-50 hover:border-navy-400 transition-colors cursor-pointer disabled:opacity-50"
                @click="enviar(sug)"
              >
                {{ sug }}
              </button>
            </div>
          </div>

          <div v-if="enviando" class="flex items-start">
            <div
              class="px-3.5 py-2 rounded-[var(--radius-lg)] bg-surface border border-border text-xs text-ink-500"
            >
              Buscando coincidencias…
            </div>
          </div>
        </div>

        <form
          class="flex items-center gap-2 p-3 bg-surface border-t border-border"
          @submit.prevent="enviar()"
        >
          <label for="chatbot-input" class="sr-only">Consulta para el asistente de empleo</label>
          <input
            id="chatbot-input"
            v-model="inputTexto"
            type="text"
            placeholder="Ej. Empleos con Laravel, remoto..."
            maxlength="500"
            class="flex-1 h-9 px-3 text-xs text-ink-900 bg-surface-muted/60 border border-border-strong rounded-[var(--radius-md)] focus:outline-none focus:border-navy-500"
          />
          <button
            type="submit"
            :disabled="enviando || !inputTexto.trim()"
            class="inline-flex items-center justify-center w-9 h-9 rounded-[var(--radius-md)] bg-navy-900 text-white hover:bg-navy-800 transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shrink-0"
            aria-label="Enviar consulta"
          >
            <Send class="w-3.5 h-3.5" aria-hidden="true" />
          </button>
        </form>
      </section>
    </Transition>

    <button
      type="button"
      class="inline-flex items-center gap-2.5 h-12 px-4 rounded-full bg-navy-950 text-white border border-white/15 shadow-[var(--shadow-modal)] hover:bg-navy-800 transition-all duration-200 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300"
      :aria-expanded="abierto"
      aria-label="Abrir asistente tradicional de empleo"
      @click="togglePanel"
    >
      <span class="w-2 h-2 rounded-full bg-acid-300" aria-hidden="true" />
      <MessageSquare class="w-4 h-4 text-acid-300" aria-hidden="true" />
      <span class="text-xs font-semibold">Asistente de empleo</span>
    </button>
  </div>
</template>
