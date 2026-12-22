<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { Check, ChevronDown, Flame, Search, User, X } from 'lucide-vue-next'
import type { FacetaTecnologia, Habilidad, TipoHabilidad } from '@/types/models'
import TecnologiaLogo from '@/components/tecnologias/TecnologiaLogo.vue'

interface Props {
  modelValue: number[]
  catalogo: Habilidad[]
  facetas: FacetaTecnologia[]
  misTecnologias?: number[]
  modo?: 'any' | 'all'
  disabled?: boolean
}

interface OpcionTecnologia {
  id_habilidad: number
  nombre: string
  tipo: TipoHabilidad
  total: number
}

const props = withDefaults(defineProps<Props>(), {
  misTecnologias: () => [],
  modo: 'any',
  disabled: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: number[]]
  'update:modo': [value: 'any' | 'all']
}>()

const inputId = useId()
const contenedor = ref<HTMLElement | null>(null)
const inputRef = ref<HTMLInputElement | null>(null)
const listaRef = ref<HTMLElement | null>(null)

const abierto = ref(false)
const consulta = ref('')
const indiceActivo = ref(-1)

const ORDEN_TIPOS: TipoHabilidad[] = [
  'lenguaje',
  'framework',
  'base_de_datos',
  'herramienta',
  'cloud',
  'otro',
]

const ETIQUETA_TIPO: Record<TipoHabilidad, string> = {
  lenguaje: 'Lenguajes',
  framework: 'Frameworks y librerías',
  base_de_datos: 'Bases de datos',
  herramienta: 'Herramientas',
  cloud: 'Cloud y DevOps',
  otro: 'Otros',
}

const PUNTO_TIPO: Record<TipoHabilidad, string> = {
  lenguaje: 'bg-navy-500',
  framework: 'bg-violet-500',
  base_de_datos: 'bg-success-text',
  herramienta: 'bg-warning-text',
  cloud: 'bg-sky-500',
  otro: 'bg-ink-400',
}

function normalizar(texto: string): string {
  return texto
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
}

const conteo = computed<Map<number, number>>(
  () => new Map(props.facetas.map((f) => [f.id_habilidad, f.total_ofertas])),
)

const seleccionados = computed<Set<number>>(() => new Set(props.modelValue))

const seleccionadas = computed<Habilidad[]>(() =>
  props.modelValue
    .map((id) => props.catalogo.find((h) => h.id_habilidad === id))
    .filter((h): h is Habilidad => Boolean(h)),
)

const todos = computed<OpcionTecnologia[]>(() =>
  props.catalogo.map((h) => ({
    id_habilidad: h.id_habilidad,
    nombre: h.nombre,
    tipo: h.tipo,
    total: conteo.value.get(h.id_habilidad) ?? 0,
  })),
)

const grupos = computed(() => {
  const q = normalizar(consulta.value)
  const filtrados = q
    ? todos.value.filter((opcion) => normalizar(opcion.nombre).includes(q))
    : todos.value

  return ORDEN_TIPOS.map((tipo) => ({
    tipo,
    etiqueta: ETIQUETA_TIPO[tipo],
    opciones: filtrados
      .filter((opcion) => opcion.tipo === tipo)
      .sort((a, b) => b.total - a.total || a.nombre.localeCompare(b.nombre, 'es')),
  })).filter((grupo) => grupo.opciones.length > 0)
})

function habilitada(opcion: OpcionTecnologia): boolean {
  return opcion.total > 0 || seleccionados.value.has(opcion.id_habilidad)
}

const opcionesNavegables = computed<OpcionTecnologia[]>(() =>
  grupos.value.flatMap((grupo) => grupo.opciones).filter(habilitada),
)

const sugeridasPerfil = computed<OpcionTecnologia[]>(() =>
  props.misTecnologias
    .map((id) => todos.value.find((opcion) => opcion.id_habilidad === id))
    .filter(
      (opcion): opcion is OpcionTecnologia =>
        opcion !== undefined && !seleccionados.value.has(opcion.id_habilidad) && opcion.total > 0,
    )
    .slice(0, 6),
)

const sugeridasPopulares = computed<OpcionTecnologia[]>(() => {
  const idsPerfil = new Set(sugeridasPerfil.value.map((opcion) => opcion.id_habilidad))
  return props.facetas
    .map((faceta) => ({
      id_habilidad: faceta.id_habilidad,
      nombre: faceta.nombre,
      tipo: faceta.tipo,
      total: faceta.total_ofertas,
    }))
    .filter(
      (opcion) =>
        opcion.total > 0 &&
        !seleccionados.value.has(opcion.id_habilidad) &&
        !idsPerfil.has(opcion.id_habilidad),
    )
    .sort((a, b) => b.total - a.total || a.nombre.localeCompare(b.nombre, 'es'))
    .slice(0, 5)
})

const mostrarSugerencias = computed(
  () =>
    !consulta.value.trim() &&
    (sugeridasPerfil.value.length > 0 || sugeridasPopulares.value.length > 0),
)

const opcionActiva = computed<OpcionTecnologia | undefined>(
  () => opcionesNavegables.value[indiceActivo.value],
)

const activoId = computed(() =>
  opcionActiva.value ? `${inputId}-op-${opcionActiva.value.id_habilidad}` : undefined,
)

function abrir(): void {
  if (props.disabled || abierto.value) return
  abierto.value = true
  void nextTick(() => inputRef.value?.focus())
}

function cerrar(): void {
  abierto.value = false
  consulta.value = ''
  indiceActivo.value = -1
}

function alternarPanel(): void {
  if (abierto.value) cerrar()
  else abrir()
}

function notificar(valor: number[]): void {
  emit('update:modelValue', valor)
}

function toggleTecnologia(id: number): void {
  if (seleccionados.value.has(id)) {
    notificar(props.modelValue.filter((item) => item !== id))
  } else {
    const opcion = todos.value.find((item) => item.id_habilidad === id)
    if (!opcion || !habilitada(opcion)) return
    notificar([...props.modelValue, id])
  }
  consulta.value = ''
  indiceActivo.value = -1
  abierto.value = true
  void nextTick(() => inputRef.value?.focus())
}

function quitarTecnologia(id: number): void {
  notificar(props.modelValue.filter((item) => item !== id))
}

function enfocar(opcion: OpcionTecnologia): void {
  if (!habilitada(opcion)) return
  indiceActivo.value = opcionesNavegables.value.findIndex(
    (item) => item.id_habilidad === opcion.id_habilidad,
  )
}

function mover(delta: number): void {
  const total = opcionesNavegables.value.length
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
    case 'Enter': {
      if (!abierto.value) break
      event.preventDefault()
      const activa = opcionActiva.value
      if (activa) toggleTecnologia(activa.id_habilidad)
      break
    }
    case 'Escape':
      if (abierto.value) {
        event.preventDefault()
        cerrar()
      }
      break
    case 'Backspace': {
      const ultimo = props.modelValue[props.modelValue.length - 1]
      if (!consulta.value && ultimo !== undefined) {
        event.preventDefault()
        quitarTecnologia(ultimo)
      }
      break
    }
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

watch(consulta, () => {
  indiceActivo.value = -1
})

watch(indiceActivo, () => {
  const id = activoId.value
  if (!id) return
  void nextTick(() => {
    const elemento = listaRef.value?.querySelector<HTMLElement>(`[id="${id}"]`)
    elemento?.scrollIntoView({ block: 'nearest' })
  })
})

onMounted(() => document.addEventListener('pointerdown', onDocumentPointerDown))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onDocumentPointerDown))
</script>

<template>
  <div ref="contenedor" class="relative space-y-1.5">
    <div class="flex items-center justify-between gap-2">
      <label :for="inputId" class="block text-sm font-medium text-ink-900">Tecnologías</label>
      <span v-if="seleccionadas.length" class="text-[11px] font-medium text-ink-500 tabular-nums">
        {{ seleccionadas.length }}
        {{ seleccionadas.length === 1 ? 'seleccionada' : 'seleccionadas' }}
      </span>
    </div>

    <div
      class="flex min-h-11 w-full cursor-text flex-wrap items-center gap-1.5 rounded-[var(--radius-md)] border bg-surface px-3 py-1.5 transition-all duration-200 ease-[var(--ease-standard)]"
      :class="[
        abierto
          ? 'border-navy-500 ring-4 ring-navy-500/15'
          : 'border-border-strong hover:border-navy-300',
        disabled ? 'cursor-not-allowed opacity-60' : '',
      ]"
      @click="abrir"
    >
      <Search class="h-4 w-4 shrink-0 text-ink-400" aria-hidden="true" />

      <span
        v-for="hab in seleccionadas"
        :key="hab.id_habilidad"
        class="inline-flex items-center gap-1.5 rounded-full bg-navy-900 py-0.5 pr-1 pl-1 text-[11px] leading-5 font-semibold text-white"
      >
        <TecnologiaLogo :nombre="hab.nombre" :tipo="hab.tipo" size="xs" />
        {{ hab.nombre }}
        <button
          type="button"
          class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-full text-navy-200 transition-colors hover:bg-white/15 hover:text-white"
          :aria-label="`Quitar ${hab.nombre} del filtro`"
          @click.stop="quitarTecnologia(hab.id_habilidad)"
        >
          <X class="h-3 w-3" aria-hidden="true" />
        </button>
      </span>

      <input
        :id="inputId"
        ref="inputRef"
        v-model="consulta"
        type="text"
        role="combobox"
        autocomplete="off"
        :disabled="disabled"
        :placeholder="seleccionadas.length ? 'Añadir tecnología…' : 'Buscar tecnología…'"
        :aria-expanded="abierto"
        :aria-controls="`${inputId}-lista`"
        :aria-activedescendant="activoId"
        aria-autocomplete="list"
        class="min-w-[9rem] flex-1 bg-transparent py-1 text-sm text-ink-900 outline-none placeholder:text-ink-400 disabled:cursor-not-allowed"
        @keydown="onKeydown"
      />

      <button
        type="button"
        class="inline-flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-full text-ink-400 transition-colors hover:bg-surface-muted hover:text-navy-800"
        :aria-label="abierto ? 'Cerrar selector de tecnologías' : 'Abrir selector de tecnologías'"
        tabindex="-1"
        @click.stop="alternarPanel"
      >
        <ChevronDown
          class="h-4 w-4 transition-transform duration-200"
          :class="abierto ? 'rotate-180' : ''"
          aria-hidden="true"
        />
      </button>
    </div>

    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="opacity-0 -translate-y-1"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 -translate-y-1"
    >
      <div
        v-if="abierto"
        class="absolute top-full right-0 left-0 z-40 mt-2 overflow-hidden rounded-[var(--radius-lg)] border border-border bg-surface shadow-[var(--shadow-lift)]"
      >
        <div
          v-if="mostrarSugerencias"
          class="space-y-3 border-b border-border bg-surface-muted/40 p-3"
        >
          <div v-if="sugeridasPerfil.length">
            <p class="eyebrow mb-1.5 flex items-center gap-1.5 text-navy-500">
              <User class="h-3 w-3" aria-hidden="true" />
              De tu perfil
            </p>
            <div class="flex flex-wrap gap-1.5">
              <button
                v-for="sugerencia in sugeridasPerfil"
                :key="`perfil-${sugerencia.id_habilidad}`"
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-navy-200 bg-surface py-1 pr-2.5 pl-1.5 text-[11px] font-semibold text-navy-900 transition-all hover:-translate-y-0.5 hover:border-acid-400 hover:bg-acid-50"
                @click="toggleTecnologia(sugerencia.id_habilidad)"
              >
                <TecnologiaLogo :nombre="sugerencia.nombre" :tipo="sugerencia.tipo" size="xs" />
                {{ sugerencia.nombre }}
                <span class="font-normal text-ink-400 tabular-nums">{{ sugerencia.total }}</span>
              </button>
            </div>
          </div>

          <div v-if="sugeridasPopulares.length">
            <p class="eyebrow mb-1.5 flex items-center gap-1.5 text-navy-500">
              <Flame class="h-3 w-3" aria-hidden="true" />
              Populares ahora
            </p>
            <div class="flex flex-wrap gap-1.5">
              <button
                v-for="sugerencia in sugeridasPopulares"
                :key="`popular-${sugerencia.id_habilidad}`"
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-border bg-surface py-1 pr-2.5 pl-1.5 text-[11px] font-semibold text-ink-700 transition-all hover:-translate-y-0.5 hover:border-navy-300 hover:bg-navy-50 hover:text-navy-900"
                @click="toggleTecnologia(sugerencia.id_habilidad)"
              >
                <TecnologiaLogo :nombre="sugerencia.nombre" :tipo="sugerencia.tipo" size="xs" />
                {{ sugerencia.nombre }}
                <span class="font-normal text-ink-400 tabular-nums">{{ sugerencia.total }}</span>
              </button>
            </div>
          </div>
        </div>

        <ul
          :id="`${inputId}-lista`"
          ref="listaRef"
          role="listbox"
          aria-multiselectable="true"
          class="max-h-60 overflow-y-auto p-1.5 sm:max-h-72"
        >
          <template v-for="grupo in grupos" :key="grupo.tipo">
            <li class="px-2 pt-2 pb-1 first:pt-1">
              <p class="eyebrow flex items-center gap-1.5 text-ink-400">
                <span
                  class="h-1.5 w-1.5 rounded-full"
                  :class="PUNTO_TIPO[grupo.tipo]"
                  aria-hidden="true"
                />
                {{ grupo.etiqueta }}
              </p>
            </li>
            <li
              v-for="opcion in grupo.opciones"
              :id="`${inputId}-op-${opcion.id_habilidad}`"
              :key="opcion.id_habilidad"
              role="option"
              :aria-selected="seleccionados.has(opcion.id_habilidad)"
              :aria-disabled="!habilitada(opcion)"
              class="flex w-full items-center gap-2.5 rounded-[var(--radius-sm)] px-2.5 py-2 text-left text-sm transition-colors"
              :class="[
                seleccionados.has(opcion.id_habilidad)
                  ? 'bg-acid-100 text-navy-950'
                  : habilitada(opcion)
                    ? 'cursor-pointer text-ink-800 hover:bg-navy-50 hover:text-navy-900'
                    : 'cursor-not-allowed text-ink-300',
                opcionActiva?.id_habilidad === opcion.id_habilidad
                  ? 'ring-2 ring-navy-400 ring-inset'
                  : '',
              ]"
              @click="toggleTecnologia(opcion.id_habilidad)"
              @mouseenter="enfocar(opcion)"
            >
              <span
                class="flex h-4 w-4 shrink-0 items-center justify-center rounded-[5px] border transition-colors"
                :class="
                  seleccionados.has(opcion.id_habilidad)
                    ? 'border-navy-900 bg-navy-900 text-acid-300'
                    : 'border-border-strong bg-surface'
                "
                aria-hidden="true"
              >
                <Check
                  v-if="seleccionados.has(opcion.id_habilidad)"
                  class="h-3 w-3"
                  :stroke-width="3"
                />
              </span>
              <TecnologiaLogo :nombre="opcion.nombre" :tipo="opcion.tipo" size="sm" />
              <span class="min-w-0 flex-1 truncate font-medium">{{ opcion.nombre }}</span>
              <span
                class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums"
                :class="
                  opcion.total > 0
                    ? 'bg-surface-muted text-ink-600'
                    : 'bg-surface-muted/60 text-ink-400'
                "
              >
                {{ opcion.total }}
                <span class="sr-only">ofertas</span>
              </span>
            </li>
          </template>

          <li v-if="grupos.length === 0" class="px-3 py-8 text-center text-sm text-ink-500">
            Sin tecnologías que coincidan con «{{ consulta.trim() }}».
          </li>
        </ul>

        <div
          v-if="seleccionadas.length >= 2"
          class="flex flex-wrap items-center justify-between gap-2 border-t border-border bg-navy-50/50 px-3 py-2.5"
        >
          <span class="text-[11px] font-medium text-ink-600">Combinar tecnologías</span>
          <div
            class="inline-flex rounded-full border border-border bg-surface p-0.5"
            role="group"
            aria-label="Modo de combinación de tecnologías"
          >
            <button
              type="button"
              class="cursor-pointer rounded-full px-3 py-1 text-[11px] font-semibold transition-colors"
              :class="
                modo === 'any' ? 'bg-navy-900 text-white' : 'text-ink-600 hover:text-navy-900'
              "
              :aria-pressed="modo === 'any'"
              title="Ofertas que pidan al menos una de las tecnologías seleccionadas"
              @click.stop="emit('update:modo', 'any')"
            >
              Cualquiera
            </button>
            <button
              type="button"
              class="cursor-pointer rounded-full px-3 py-1 text-[11px] font-semibold transition-colors"
              :class="
                modo === 'all' ? 'bg-navy-900 text-white' : 'text-ink-600 hover:text-navy-900'
              "
              :aria-pressed="modo === 'all'"
              title="Ofertas que pidan todas las tecnologías seleccionadas"
              @click.stop="emit('update:modo', 'all')"
            >
              Todas
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>
