<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'
import { X } from 'lucide-vue-next'

interface Props {
  open: boolean
  title: string
  description?: string
  size?: 'sm' | 'md' | 'lg'
}

const props = withDefaults(defineProps<Props>(), {
  description: undefined,
  size: 'md',
})

const emit = defineEmits<{
  close: []
}>()

const widthClasses: Record<'sm' | 'md' | 'lg', string> = {
  sm: 'max-w-md',
  md: 'max-w-lg',
  lg: 'max-w-2xl',
}

function handleKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && props.open) {
    emit('close')
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <Teleport to="body">
    <Transition name="modal-fade">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/45"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
        @click.self="emit('close')"
      >
        <div
          :class="[
            'modal-panel w-full bg-surface border border-border rounded-[var(--radius-lg)] shadow-[var(--shadow-modal)] overflow-hidden',
            widthClasses[size],
          ]"
        >
          <header class="flex items-start justify-between gap-4 px-5 py-4 border-b border-border sm:px-6">
            <div class="space-y-0.5">
              <h3 class="text-base font-semibold text-ink-900">{{ title }}</h3>
              <p v-if="description" class="text-sm text-ink-500">{{ description }}</p>
            </div>
            <button
              type="button"
              aria-label="Cerrar ventana"
              class="p-1.5 text-ink-500 rounded-[var(--radius-sm)] hover:bg-surface-muted hover:text-ink-900 transition-colors duration-[var(--duration-fast)] cursor-pointer"
              @click="emit('close')"
            >
              <X class="w-4 h-4" aria-hidden="true" />
            </button>
          </header>
          <div class="px-5 py-4 sm:px-6 max-h-[75vh] overflow-y-auto">
            <slot />
          </div>
          <footer
            v-if="$slots.footer"
            class="flex items-center justify-end gap-2.5 px-5 py-3.5 bg-surface-muted/60 border-t border-border sm:px-6"
          >
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
