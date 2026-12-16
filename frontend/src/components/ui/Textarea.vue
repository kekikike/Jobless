<script setup lang="ts">
import { useId } from 'vue'

interface Props {
  modelValue: string | null | undefined
  label: string
  id?: string
  rows?: number
  placeholder?: string
  error?: string
  hint?: string
  required?: boolean
  disabled?: boolean
  maxlength?: number
}

const props = withDefaults(defineProps<Props>(), {
  rows: 4,
  placeholder: '',
  error: undefined,
  hint: undefined,
  required: false,
  disabled: false,
  maxlength: undefined,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  input: []
}>()

const fallbackId = useId()
const textareaId = props.id ?? fallbackId

function onInput(event: Event): void {
  const target = event.target as HTMLTextAreaElement
  emit('update:modelValue', target.value)
  emit('input')
}
</script>

<template>
  <div class="space-y-1.5">
    <label :for="textareaId" class="block text-sm font-medium text-ink-900">
      {{ label }}
      <span v-if="required" class="text-danger-text" aria-hidden="true">*</span>
    </label>
    <textarea
      :id="textareaId"
      :rows="rows"
      :value="modelValue ?? ''"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      :maxlength="maxlength"
      :aria-invalid="Boolean(error)"
      :aria-describedby="error ? `${textareaId}-error` : hint ? `${textareaId}-hint` : undefined"
      :class="[
        'block w-full px-3.5 py-3 text-sm text-ink-900 bg-surface rounded-[var(--radius-md)] border transition-all duration-200 ease-[var(--ease-standard)] placeholder:text-ink-400 disabled:bg-surface-muted disabled:text-ink-500 resize-y hover:border-navy-300 focus:outline-none focus:border-navy-500 focus:ring-4',
        error
          ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/15'
          : 'border-border-strong focus:ring-navy-500/15',
      ]"
      @input="onInput"
    />
    <p
      v-if="error"
      :id="`${textareaId}-error`"
      role="alert"
      aria-live="polite"
      class="text-xs font-medium text-danger-text"
    >
      {{ error }}
    </p>
    <p v-else-if="hint" :id="`${textareaId}-hint`" class="text-xs text-ink-500 leading-relaxed">
      {{ hint }}
    </p>
  </div>
</template>
