<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import Button from '@/components/ui/Button.vue'

interface Props {
  page: number
  lastPage: number
}

defineProps<Props>()

const emit = defineEmits<{
  change: [page: number]
}>()
</script>

<template>
  <nav
    v-if="lastPage > 1"
    class="flex items-center justify-center gap-3 pt-2"
    aria-label="Paginación"
  >
    <Button
      variant="secondary"
      size="sm"
      :disabled="page <= 1"
      aria-label="Página anterior"
      @click="emit('change', page - 1)"
    >
      <ChevronLeft class="w-4 h-4" aria-hidden="true" />
      Anterior
    </Button>
    <span
      class="px-3 py-1 rounded-full bg-surface border border-border text-xs font-semibold text-ink-600 tabular-nums"
    >
      Página {{ page }} de {{ lastPage }}
    </span>
    <Button
      variant="secondary"
      size="sm"
      :disabled="page >= lastPage"
      aria-label="Página siguiente"
      @click="emit('change', page + 1)"
    >
      Siguiente
      <ChevronRight class="w-4 h-4" aria-hidden="true" />
    </Button>
  </nav>
</template>
