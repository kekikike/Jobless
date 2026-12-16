<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { Save } from 'lucide-vue-next'
import { usePerfilStore } from '@/stores/perfil'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import Card from '@/components/ui/Card.vue'
import Input from '@/components/ui/Input.vue'
import Textarea from '@/components/ui/Textarea.vue'
import Button from '@/components/ui/Button.vue'

const perfilStore = usePerfilStore()
const { getError, setFromError, clearField, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const guardando = ref(false)
const form = reactive({
  titular: '',
  ubicacion: '',
  resumen: '',
})

watch(
  () => perfilStore.perfil,
  (perfil) => {
    if (perfil) {
      form.titular = perfil.titular ?? ''
      form.ubicacion = perfil.ubicacion ?? ''
      form.resumen = perfil.resumen ?? ''
    }
  },
  { immediate: true },
)

async function handleSubmit(): Promise<void> {
  clearAll()
  guardando.value = true
  try {
    await perfilStore.actualizarDatosBasicos({
      titular: form.titular.trim(),
      ubicacion: form.ubicacion.trim() || null,
      resumen: form.resumen.trim() || null,
    })
    showSuccess('Datos básicos actualizados correctamente.')
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudieron actualizar los datos básicos.'))
    }
  } finally {
    guardando.value = false
  }
}
</script>

<template>
  <Card
    eyebrow="Identidad"
    title="Datos básicos"
    description="Información principal que resume tu perfil técnico frente a vacantes."
  >
    <form class="space-y-4" @submit.prevent="handleSubmit">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <Input
          v-model="form.titular"
          label="Titular profesional"
          placeholder="Ej. Desarrollador Full Stack Laravel y Vue"
          :maxlength="120"
          :error="getError('titular')"
          required
          @input="clearField('titular')"
        />
        <Input
          v-model="form.ubicacion"
          label="Ubicación"
          placeholder="Ej. La Paz, Bolivia · Remoto"
          :maxlength="100"
          :error="getError('ubicacion')"
          @input="clearField('ubicacion')"
        />
      </div>

      <Textarea
        v-model="form.resumen"
        label="Resumen profesional"
        placeholder="Describe brevemente tu enfoque técnico, experiencia en proyectos y objetivos."
        :rows="4"
        :maxlength="5000"
        :error="getError('resumen')"
        @input="clearField('resumen')"
      />

      <div class="flex justify-end pt-1">
        <Button type="submit" :loading="guardando">
          <Save class="w-4 h-4" aria-hidden="true" />
          Guardar datos básicos
        </Button>
      </div>
    </form>
  </Card>
</template>
