<script setup lang="ts">
import { useId } from 'vue'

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
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  input: []
}>()

const fallbackId = useId()
const inputId = props.id ?? fallbackId

function onInput(event: Event): void {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
  emit('input')
}
</script>

<template>
  <div class="space-y-1.5">
    <label :for="inputId" class="block text-sm font-medium text-ink-900">
      {{ label }}
      <span v-if="required" class="text-danger-text" aria-hidden="true">*</span>
    </label>
    <input
      :id="inputId"
      :type="type"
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
        'block w-full h-10 px-3 text-sm text-ink-900 bg-surface rounded-[var(--radius-md)] border transition-colors duration-[var(--duration-fast)] placeholder:text-ink-400 disabled:bg-surface-muted disabled:text-ink-500 disabled:cursor-not-allowed',
        error
          ? 'border-danger-text focus:border-danger-text'
          : 'border-border-strong hover:border-ink-400 focus:border-navy-800',
      ]"
      @input="onInput"
    />
    <p
      v-if="error"
      :id="`${inputId}-error`"
      role="alert"
      aria-live="polite"
      class="text-xs font-medium text-danger-text"
    >
      {{ error }}
    </p>
    <p v-else-if="hint" :id="`${inputId}-hint`" class="text-xs text-ink-500">
      {{ hint }}
    </p>
  </div>
</template>
