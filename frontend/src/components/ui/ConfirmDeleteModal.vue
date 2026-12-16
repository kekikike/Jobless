<script setup lang="ts">
import { AlertTriangle } from 'lucide-vue-next'
import Modal from '@/components/ui/Modal.vue'
import Button from '@/components/ui/Button.vue'

interface Props {
  open: boolean
  title?: string
  description: string
  loading?: boolean
}

withDefaults(defineProps<Props>(), {
  title: 'Confirmar eliminación',
  loading: false,
})

const emit = defineEmits<{
  close: []
  confirm: []
}>()
</script>

<template>
  <Modal :open="open" :title="title" size="sm" @close="emit('close')">
    <div class="flex items-start gap-3.5">
      <span
        class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-danger-bg text-danger-text shrink-0"
        aria-hidden="true"
      >
        <AlertTriangle class="w-5 h-5" />
      </span>
      <p class="text-sm text-ink-700 leading-relaxed pt-1.5">
        {{ description }}
      </p>
    </div>
    <template #footer>
      <Button variant="secondary" size="sm" :disabled="loading" @click="emit('close')">
        Cancelar
      </Button>
      <Button variant="danger" size="sm" :loading="loading" @click="emit('confirm')">
        Eliminar
      </Button>
    </template>
  </Modal>
</template>
