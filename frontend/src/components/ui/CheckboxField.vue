<script setup lang="ts">
import { useId } from 'vue'

interface Props {
  modelValue: boolean
  label: string
  hint?: string
  disabled?: boolean
}

withDefaults(defineProps<Props>(), {
  hint: undefined,
  disabled: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  change: []
}>()

const fieldId = useId()

function onChange(event: Event): void {
  emit('update:modelValue', (event.target as HTMLInputElement).checked)
  emit('change')
}
</script>

<template>
  <label
    :for="fieldId"
    :class="[
      'inline-flex items-start gap-2.5 text-sm text-ink-700 select-none',
      disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer',
    ]"
  >
    <input
      :id="fieldId"
      type="checkbox"
      :checked="modelValue"
      :disabled="disabled"
      class="mt-0.5 w-4 h-4 rounded-[6px] border-border-strong text-navy-900 accent-[var(--color-navy-900)] cursor-pointer"
      @change="onChange"
    />
    <span class="leading-snug">
      {{ label }}
      <span v-if="hint" class="block text-xs text-ink-500 mt-0.5">{{ hint }}</span>
    </span>
  </label>
</template>
