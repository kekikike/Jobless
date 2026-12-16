<script setup lang="ts">
interface Props {
  modelValue: boolean
  label?: string
  disabled?: boolean
}

withDefaults(defineProps<Props>(), {
  label: undefined,
  disabled: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

function toggle(actual: boolean): void {
  emit('update:modelValue', !actual)
}
</script>

<template>
  <button
    type="button"
    role="switch"
    :aria-checked="modelValue"
    :aria-label="label"
    :disabled="disabled"
    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy-500 focus-visible:ring-offset-2 shrink-0"
    :class="modelValue ? 'bg-navy-900' : 'bg-ink-200 hover:bg-ink-300'"
    @click="toggle(modelValue)"
  >
    <span
      class="inline-block h-4.5 w-4.5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-[var(--ease-spring)]"
      :class="modelValue ? 'translate-x-[22px] bg-acid-300' : 'translate-x-1'"
      style="width: 18px; height: 18px"
      aria-hidden="true"
    />
  </button>
</template>
