import { ref } from 'vue'
import { extractValidationErrors } from '@/services/api'
import type { ValidationErrors } from '@/types/models'

export function useFormErrors() {
  const errors = ref<ValidationErrors>({})

  function setFromError(error: unknown): boolean {
    const parsed = extractValidationErrors(error)
    errors.value = parsed
    return Object.keys(parsed).length > 0
  }

  function getError(field: string): string | undefined {
    const list = errors.value[field]
    return list && list.length > 0 ? list[0] : undefined
  }

  function clearField(field: string): void {
    if (errors.value[field]) {
      const next = { ...errors.value }
      delete next[field]
      errors.value = next
    }
  }

  function clearAll(): void {
    errors.value = {}
  }

  return {
    errors,
    setFromError,
    getError,
    clearField,
    clearAll,
  }
}
