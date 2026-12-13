<script setup lang="ts">
import { useId } from 'vue'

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
  required?: boolean
  disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Selecciona una opción',
  error: undefined,
  required: false,
  disabled: false,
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
    <select
      :id="selectId"
      :value="modelValue ?? ''"
      :required="required"
      :disabled="disabled"
      :aria-invalid="Boolean(error)"
      :aria-describedby="error ? `${selectId}-error` : undefined"
      :class="[
        'block w-full h-10 px-3 text-sm text-ink-900 bg-surface rounded-[var(--radius-md)] border transition-colors duration-[var(--duration-fast)] disabled:bg-surface-muted disabled:text-ink-500 disabled:cursor-not-allowed',
        error
          ? 'border-danger-text focus:border-danger-text'
          : 'border-border-strong hover:border-ink-400 focus:border-navy-800',
      ]"
      @change="onChange"
    >
      <option value="" disabled>{{ placeholder }}</option>
      <option v-for="option in options" :key="option.value" :value="option.value">
        {{ option.label }}
      </option>
    </select>
    <p
      v-if="error"
      :id="`${selectId}-error`"
      role="alert"
      aria-live="polite"
      class="text-xs font-medium text-danger-text"
    >
      {{ error }}
    </p>
  </div>
</template>
