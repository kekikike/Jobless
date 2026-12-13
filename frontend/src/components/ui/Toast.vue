<script setup lang="ts">
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-vue-next'
import { useToast, type ToastVariant } from '@/composables/useToast'

const { toasts, remove } = useToast()

const variantStyles: Record<ToastVariant, string> = {
  success: 'bg-success-bg text-success-text border-success-border',
  error: 'bg-danger-bg text-danger-text border-danger-border',
  info: 'bg-surface text-ink-900 border-border-strong',
}
</script>

<template>
  <Teleport to="body">
    <div
      class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2 w-full max-w-sm px-4 sm:px-0 pointer-events-none"
      aria-live="polite"
      aria-atomic="false"
    >
      <TransitionGroup name="toast-slide">
        <div
          v-for="item in toasts"
          :key="item.id"
          role="status"
          :class="[
            'pointer-events-auto flex items-start gap-3 px-4 py-3 rounded-[var(--radius-md)] border shadow-[var(--shadow-card)] text-sm',
            variantStyles[item.variant],
          ]"
        >
          <CheckCircle2
            v-if="item.variant === 'success'"
            class="w-4 h-4 mt-0.5 shrink-0"
            aria-hidden="true"
          />
          <AlertCircle
            v-else-if="item.variant === 'error'"
            class="w-4 h-4 mt-0.5 shrink-0"
            aria-hidden="true"
          />
          <Info v-else class="w-4 h-4 mt-0.5 shrink-0 text-navy-800" aria-hidden="true" />
          <p class="flex-1 font-medium leading-snug">{{ item.message }}</p>
          <button
            type="button"
            aria-label="Cerrar notificación"
            class="p-0.5 opacity-70 hover:opacity-100 transition-opacity cursor-pointer"
            @click="remove(item.id)"
          >
            <X class="w-4 h-4" aria-hidden="true" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>
