import { ref } from 'vue'

export type ToastVariant = 'success' | 'error' | 'info'

export interface ToastItem {
  id: number
  message: string
  variant: ToastVariant
  duration: number
}

const toasts = ref<ToastItem[]>([])
let nextId = 1

export function useToast() {
  function push(message: string, variant: ToastVariant = 'info', duration = 4200): void {
    const id = nextId++
    toasts.value.push({ id, message, variant, duration })
    window.setTimeout(() => {
      remove(id)
    }, duration)
  }

  function remove(id: number): void {
    toasts.value = toasts.value.filter((item) => item.id !== id)
  }

  function showSuccess(message: string): void {
    push(message, 'success')
  }

  function showError(message: string): void {
    push(message, 'error', 5500)
  }

  return {
    toasts,
    remove,
    showSuccess,
    showError,
  }
}
