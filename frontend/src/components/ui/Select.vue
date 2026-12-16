<script setup lang="ts">
import { useId } from 'vue'
import { ChevronDown } from 'lucide-vue-next'

export interface SelectOption {
  value: string | number
  label: string
}

interface Props {
  modelValue: string | number | null | undefined
  label: string
  options: SelectOption[]
  id?: string
  placeholder?: string
  error?: string
  hint?: string
  required?: boolean
  disabled?: boolean
  /** Permite volver a la opción vacía ("Todas"), útil para filtros. */
  placeholderSelectable?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Selecciona una opción',
  error: undefined,
  hint: undefined,
  required: false,
  disabled: false,
  placeholderSelectable: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: []
}>()

const fallbackId = useId()
const selectId = props.id ?? fallbackId

function onChange(event: Event): void {
  const target = event.target as HTMLSelectElement
  emit('update:modelValue', target.value)
  emit('change')
}
</script>

<template>
  <div class="space-y-1.5">
    <label :for="selectId" class="block text-sm font-medium text-ink-900">
      {{ label }}
      <span v-if="required" class="text-danger-text" aria-hidden="true">*</span>
    </label>
    <div class="relative">
      <select
        :id="selectId"
        :value="modelValue ?? ''"
        :required="required"
        :disabled="disabled"
        :aria-invalid="Boolean(error)"
        :aria-describedby="error ? `${selectId}-error` : hint ? `${selectId}-hint` : undefined"
        :class="[
          'block w-full h-11 pl-3.5 pr-10 text-sm text-ink-900 bg-surface rounded-[var(--radius-md)] border appearance-none transition-all duration-200 ease-[var(--ease-standard)] disabled:bg-surface-muted disabled:text-ink-500 disabled:cursor-not-allowed hover:border-navy-300 focus:outline-none focus:border-navy-500 focus:ring-4 cursor-pointer',
          error
            ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/15'
            : 'border-border-strong focus:ring-navy-500/15',
        ]"
        @change="onChange"
      >
        <option value="" :disabled="!placeholderSelectable">{{ placeholder }}</option>
        <option v-for="option in options" :key="option.value" :value="option.value">
          {{ option.label }}
        </option>
      </select>
      <ChevronDown
        class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400"
        aria-hidden="true"
      />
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
    <p v-else-if="hint" :id="`${selectId}-hint`" class="text-xs text-ink-500 leading-relaxed">
      {{ hint }}
    </p>
  </div>
</template>
