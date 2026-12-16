<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'

interface Props {
  modelValue: string | number | null | undefined
  label: string
  id?: string
  type?: string
  placeholder?: string
  error?: string
  hint?: string
  required?: boolean
  disabled?: boolean
  autocomplete?: string
  maxlength?: number
  step?: string
  min?: string | number
  max?: string | number
  hideLabel?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  type: 'text',
  placeholder: '',
  error: undefined,
  hint: undefined,
  required: false,
  disabled: false,
  autocomplete: undefined,
  maxlength: undefined,
  step: undefined,
  min: undefined,
  max: undefined,
  hideLabel: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  input: []
}>()

const fallbackId = useId()
const inputId = props.id ?? fallbackId

const esPassword = computed(() => props.type === 'password')
const mostrarPassword = ref(false)
const tipoEfectivo = computed(() =>
  esPassword.value ? (mostrarPassword.value ? 'text' : 'password') : props.type,
)

function onInput(event: Event): void {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
  emit('input')
}

const inputClasses = computed(() => [
  'block w-full h-11 text-sm text-ink-900 bg-surface rounded-[var(--radius-md)] border transition-all duration-200 ease-[var(--ease-standard)] placeholder:text-ink-400 disabled:bg-surface-muted disabled:text-ink-500 disabled:cursor-not-allowed hover:border-navy-300 focus:outline-none focus:border-navy-500 focus:ring-4',
  props.error
    ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/15'
    : 'border-border-strong focus:ring-navy-500/15',
])
</script>

<template>
  <div class="space-y-1.5">
    <label
      :for="inputId"
      :class="['block text-sm font-medium text-ink-900', hideLabel ? 'sr-only' : '']"
    >
      {{ label }}
      <span v-if="required" class="text-danger-text" aria-hidden="true">*</span>
    </label>
    <div class="relative">
      <span
        v-if="$slots.prefix"
        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-400"
        aria-hidden="true"
      >
        <slot name="prefix" />
      </span>
      <input
        :id="inputId"
        :type="tipoEfectivo"
        :value="modelValue ?? ''"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :autocomplete="autocomplete"
        :maxlength="maxlength"
        :step="step"
        :min="min"
        :max="max"
        :aria-invalid="Boolean(error)"
        :aria-describedby="error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined"
        :class="[
          inputClasses,
          $slots.prefix ? 'pl-10' : 'pl-3.5',
          esPassword || $slots.suffix ? 'pr-11' : 'pr-3.5',
        ]"
        @input="onInput"
      />
      <button
        v-if="esPassword"
        type="button"
        class="absolute inset-y-0 right-0 flex items-center px-3.5 text-ink-400 hover:text-navy-800 transition-colors cursor-pointer"
        :aria-label="mostrarPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
        :aria-pressed="mostrarPassword"
        tabindex="-1"
        @click="mostrarPassword = !mostrarPassword"
      >
        <EyeOff v-if="mostrarPassword" class="w-4 h-4" aria-hidden="true" />
        <Eye v-else class="w-4 h-4" aria-hidden="true" />
      </button>
      <span
        v-else-if="$slots.suffix"
        class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-ink-400"
        aria-hidden="true"
      >
        <slot name="suffix" />
      </span>
    </div>
    <p
      v-if="error"
      :id="`${inputId}-error`"
      role="alert"
      aria-live="polite"
      class="text-xs font-medium text-danger-text flex items-center gap-1"
    >
      {{ error }}
    </p>
    <p v-else-if="hint" :id="`${inputId}-hint`" class="text-xs text-ink-500 leading-relaxed">
      {{ hint }}
    </p>
  </div>
</template>
