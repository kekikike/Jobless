<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch } from 'vue'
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

watch(
  () => props.open,
  (abierto) => {
    document.body.style.overflow = abierto ? 'hidden' : ''
  },
)

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
  document.body.style.overflow = ''
})
</script>

<template>
  <Teleport to="body">
    <Transition name="modal-fade">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/55 backdrop-blur-[3px]"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
        @click.self="emit('close')"
      >
        <div
          :class="[
            'modal-panel w-full bg-surface border border-white/60 rounded-[var(--radius-xl)] shadow-[var(--shadow-modal)] overflow-hidden',
            widthClasses[size],
          ]"
        >
          <div
            class="h-1 w-full bg-gradient-to-r from-navy-900 via-navy-500 to-acid-300"
            aria-hidden="true"
          />
          <header class="flex items-start justify-between gap-4 px-5 pt-4 pb-4 sm:px-6 sm:pt-5">
            <div class="space-y-1 min-w-0">
              <h3 class="font-display text-lg font-bold text-navy-950 leading-snug">
                {{ title }}
              </h3>
              <p v-if="description" class="text-sm text-ink-500 leading-relaxed">
                {{ description }}
              </p>
            </div>
            <button
              type="button"
              aria-label="Cerrar ventana"
              class="p-2 -mr-1 -mt-1 text-ink-500 rounded-full hover:bg-surface-muted hover:text-navy-900 hover:rotate-90 transition-all duration-300 cursor-pointer shrink-0"
              @click="emit('close')"
            >
              <X class="w-4 h-4" aria-hidden="true" />
            </button>
          </header>
          <div class="px-5 pb-5 sm:px-6 max-h-[72vh] overflow-y-auto">
            <slot />
          </div>
          <footer
            v-if="$slots.footer"
            class="flex flex-wrap items-center justify-end gap-2.5 px-5 py-4 bg-surface-muted/60 border-t border-border sm:px-6"
          >
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
