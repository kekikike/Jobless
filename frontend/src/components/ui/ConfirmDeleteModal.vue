<script setup lang="ts">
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
    <p class="text-sm text-ink-700 leading-relaxed">
      {{ description }}
    </p>
    <template #footer>
      <Button variant="secondary" :disabled="loading" @click="emit('close')">Cancelar</Button>
      <Button variant="danger" :loading="loading" @click="emit('confirm')">Eliminar</Button>
    </template>
  </Modal>
</template>
