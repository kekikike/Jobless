<script setup lang="ts">
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-vue-next'
import { useToast, type ToastVariant } from '@/composables/useToast'

const { toasts, remove } = useToast()

const variantStyles: Record<ToastVariant, { box: string; icon: string }> = {
  success: { box: 'bg-surface border-success-border', icon: 'bg-success-bg text-success-text' },
  error: { box: 'bg-surface border-danger-border', icon: 'bg-danger-bg text-danger-text' },
  info: { box: 'bg-surface border-border-strong', icon: 'bg-navy-100 text-navy-800' },
}

const progressStyles: Record<ToastVariant, string> = {
  success: 'bg-success-text',
  error: 'bg-danger-text',
  info: 'bg-navy-700',
}
</script>

<template>
  <Teleport to="body">
    <div
      class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2.5 w-full max-w-sm px-4 sm:px-0 pointer-events-none"
      aria-live="polite"
      aria-atomic="false"
    >
      <TransitionGroup name="toast-slide">
        <div
          v-for="item in toasts"
          :key="item.id"
          role="status"
          :class="[
            'pointer-events-auto relative overflow-hidden flex items-start gap-3 px-4 py-3.5 pr-10 rounded-[var(--radius-md)] border shadow-[var(--shadow-lift)] text-sm',
            variantStyles[item.variant].box,
          ]"
        >
          <span
            :class="[
              'inline-flex items-center justify-center w-7 h-7 rounded-full shrink-0',
              variantStyles[item.variant].icon,
            ]"
            aria-hidden="true"
          >
            <CheckCircle2 v-if="item.variant === 'success'" class="w-4 h-4" />
            <AlertCircle v-else-if="item.variant === 'error'" class="w-4 h-4" />
            <Info v-else class="w-4 h-4" />
          </span>
          <p class="flex-1 font-medium leading-snug text-ink-900 pt-0.5">{{ item.message }}</p>
          <button
            type="button"
            aria-label="Cerrar notificación"
            class="absolute top-3 right-2.5 p-1 text-ink-400 hover:text-navy-900 rounded-full hover:bg-surface-muted transition-colors cursor-pointer"
            @click="remove(item.id)"
          >
            <X class="w-3.5 h-3.5" aria-hidden="true" />
          </button>
          <span
            :class="[
              'absolute bottom-0 left-0 h-0.5 w-full origin-left toast-progress',
              progressStyles[item.variant],
            ]"
            :style="{ animationDuration: `${item.duration}ms` }"
            aria-hidden="true"
          />
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
.toast-progress {
  animation-name: toastBar;
  animation-timing-function: linear;
  animation-fill-mode: forwards;
}

@keyframes toastBar {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}
</style>
