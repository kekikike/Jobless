<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { Check, ChevronDown } from 'lucide-vue-next'
import type { Habilidad, TipoHabilidad } from '@/types/models'
import TecnologiaLogo from '@/components/tecnologias/TecnologiaLogo.vue'

interface Props {
  modelValue: string | number | null | undefined
  label: string
  options: Habilidad[]
  id?: string
  placeholder?: string
  error?: string
  hint?: string
  required?: boolean
  disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  id: undefined,
  placeholder: 'Selecciona una opción',
  error: undefined,
  hint: undefined,
  required: false,
  disabled: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: []
}>()

const ETIQUETA_TIPO: Record<TipoHabilidad, string> = {
  lenguaje: 'Lenguaje',
  framework: 'Framework',
  base_de_datos: 'Base de datos',
  herramienta: 'Herramienta',
  cloud: 'Cloud',
  otro: 'Otro',
}

const fallbackId = useId()
const selectId = computed(() => props.id ?? fallbackId)
const listboxId = computed(() => `${selectId.value}-listbox`)

const contenedor = ref<HTMLElement | null>(null)
const botonRef = ref<HTMLButtonElement | null>(null)
const listaRef = ref<HTMLElement | null>(null)
const abierto = ref(false)
const indiceActivo = ref(-1)

const seleccionada = computed<Habilidad | undefined>(() =>
  props.options.find((opcion) => String(opcion.id_habilidad) === String(props.modelValue ?? '')),
)

const opcionActiva = computed<Habilidad | undefined>(() => props.options[indiceActivo.value])

const activoId = computed(() =>
  opcionActiva.value ? `${selectId.value}-op-${opcionActiva.value.id_habilidad}` : undefined,
)

function etiquetaOpcion(opcion: Habilidad): string {
  return `${opcion.nombre} (${ETIQUETA_TIPO[opcion.tipo]})`
}

function abrir(): void {
  if (props.disabled || abierto.value) return
  abierto.value = true
  const indiceSeleccionado = props.options.findIndex(
    (opcion) => String(opcion.id_habilidad) === String(props.modelValue ?? ''),
  )
  indiceActivo.value = indiceSeleccionado >= 0 ? indiceSeleccionado : props.options.length ? 0 : -1
  void nextTick(() => enfocarActiva())
}

function cerrar(): void {
  abierto.value = false
  indiceActivo.value = -1
}

function alternar(): void {
  if (abierto.value) cerrar()
  else abrir()
}

function mover(delta: number): void {
  const total = props.options.length
  if (total === 0) {
    indiceActivo.value = -1
    return
  }
  const actual = indiceActivo.value
  if (actual < 0) {
    indiceActivo.value = delta > 0 ? 0 : total - 1
    return
  }
  indiceActivo.value = (actual + delta + total) % total
}

function seleccionar(opcion: Habilidad): void {
  emit('update:modelValue', String(opcion.id_habilidad))
  emit('change')
  cerrar()
  void nextTick(() => botonRef.value?.focus())
}

function onKeydown(event: KeyboardEvent): void {
  if (props.disabled) return
  switch (event.key) {
    case 'ArrowDown':
      event.preventDefault()
      if (!abierto.value) abrir()
      else mover(1)
      break
    case 'ArrowUp':
      event.preventDefault()
      if (!abierto.value) abrir()
      else mover(-1)
      break
    case 'Home':
      if (!abierto.value) break
      event.preventDefault()
      indiceActivo.value = props.options.length ? 0 : -1
      break
    case 'End':
      if (!abierto.value) break
      event.preventDefault()
      indiceActivo.value = props.options.length - 1
      break
    case 'Enter':
    case ' ':
      if (!abierto.value) break
      event.preventDefault()
      if (opcionActiva.value) seleccionar(opcionActiva.value)
      break
    case 'Escape':
      if (abierto.value) {
        event.preventDefault()
        cerrar()
      }
      break
    case 'Tab':
      if (abierto.value) cerrar()
      break
  }
}

function onDocumentPointerDown(event: PointerEvent): void {
  if (!abierto.value) return
  const objetivo = event.target
  if (objetivo instanceof Node && contenedor.value?.contains(objetivo)) return
  cerrar()
}

function enfocarActiva(): void {
  const id = activoId.value
  if (!id) return
  const elemento = listaRef.value?.querySelector<HTMLElement>(`[id="${id}"]`)
  elemento?.scrollIntoView({ block: 'nearest' })
}

watch(opcionActiva, () => {
  void nextTick(() => enfocarActiva())
})

watch(
  () => props.options.length,
  (total) => {
    if (!abierto.value) return
    if (total === 0) {
      indiceActivo.value = -1
    } else if (indiceActivo.value >= total) {
      indiceActivo.value = total - 1
    } else if (indiceActivo.value < 0) {
      indiceActivo.value = 0
    }
  },
)

onMounted(() => document.addEventListener('pointerdown', onDocumentPointerDown))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onDocumentPointerDown))
</script>

<template>
  <div ref="contenedor" class="space-y-1.5">
    <label :for="selectId" class="block text-sm font-medium text-ink-900">
      {{ label }}
      <span v-if="required" class="text-danger-text" aria-hidden="true">*</span>
    </label>
    <div class="relative">
      <button
        :id="selectId"
        ref="botonRef"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="abierto"
        :aria-controls="listboxId"
        :aria-activedescendant="abierto ? activoId : undefined"
        :aria-invalid="Boolean(error)"
        :aria-describedby="error ? `${selectId}-error` : hint ? `${selectId}-hint` : undefined"
        :disabled="disabled"
        :class="[
          'flex h-11 w-full cursor-pointer items-center gap-2 rounded-[var(--radius-md)] border bg-surface pr-10 pl-2 text-left text-sm text-ink-900 transition-all duration-200 ease-[var(--ease-standard)] disabled:cursor-not-allowed disabled:bg-surface-muted disabled:text-ink-500 hover:border-navy-300 focus:border-navy-500 focus:ring-4 focus:outline-none',
          abierto ? 'border-navy-500 ring-4 ring-navy-500/15' : '',
          error
            ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/15'
            : 'border-border-strong focus:ring-navy-500/15',
        ]"
        @click="alternar"
        @keydown="onKeydown"
      >
        <template v-if="seleccionada">
          <TecnologiaLogo :nombre="seleccionada.nombre" :tipo="seleccionada.tipo" size="xs" />
          <span class="min-w-0 flex-1 truncate font-medium text-ink-900">
            {{ etiquetaOpcion(seleccionada) }}
          </span>
        </template>
        <span v-else class="min-w-0 flex-1 truncate pl-1.5 text-ink-400">
          {{ placeholder }}
        </span>
      </button>
      <ChevronDown
        class="pointer-events-none absolute top-1/2 right-3.5 h-4 w-4 -translate-y-1/2 text-ink-400 transition-transform duration-200"
        :class="abierto ? 'rotate-180' : ''"
        aria-hidden="true"
      />

      <Transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-100 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-1"
      >
        <ul
          v-if="abierto"
          :id="listboxId"
          ref="listaRef"
          role="listbox"
          class="absolute top-full right-0 left-0 z-40 mt-1.5 max-h-64 overflow-y-auto rounded-[var(--radius-lg)] border border-border bg-surface p-1.5 shadow-[var(--shadow-lift)]"
        >
          <template v-if="options.length">
            <li
              v-for="(opcion, index) in options"
              :id="`${selectId}-op-${opcion.id_habilidad}`"
              :key="opcion.id_habilidad"
              role="option"
              :aria-selected="String(opcion.id_habilidad) === String(modelValue ?? '')"
              class="flex w-full cursor-pointer items-center gap-2.5 rounded-[var(--radius-sm)] px-2.5 py-2 text-left text-sm transition-colors"
              :class="[
                String(opcion.id_habilidad) === String(modelValue ?? '')
                  ? 'bg-acid-100 text-navy-950'
                  : 'text-ink-800 hover:bg-navy-50 hover:text-navy-900',
                index === indiceActivo ? 'ring-2 ring-navy-400 ring-inset' : '',
              ]"
              @click="seleccionar(opcion)"
              @mouseenter="indiceActivo = index"
            >
              <TecnologiaLogo :nombre="opcion.nombre" :tipo="opcion.tipo" size="sm" />
              <span class="min-w-0 flex-1 truncate font-medium">{{ etiquetaOpcion(opcion) }}</span>
              <Check
                v-if="String(opcion.id_habilidad) === String(modelValue ?? '')"
                class="h-4 w-4 shrink-0 text-navy-900"
                :stroke-width="2.5"
                aria-hidden="true"
              />
            </li>
          </template>
          <li v-else class="px-3 py-6 text-center text-sm text-ink-500">
            Sin opciones disponibles.
          </li>
        </ul>
      </Transition>
    </div>
    <p
      v-if="error"
      :id="`${selectId}-error`"
      role="alert"
      aria-live="polite"
      class="text-xs font-medium text-danger-text"
    >
      {{ error }}
    </p>
    <p v-else-if="hint" :id="`${selectId}-hint`" class="text-xs leading-relaxed text-ink-500">
      {{ hint }}
    </p>
  </div>
</template>
