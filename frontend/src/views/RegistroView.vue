<script setup lang="ts">
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import AuthLayout from '@/layouts/AuthLayout.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'

const router = useRouter()
const authStore = useAuthStore()
const { getError, setFromError, clearField, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const cargando = ref(false)
const form = reactive({
  nombre_usuario: '',
  nombre: '',
  apellido: '',
  email: '',
  password: '',
  password_confirmation: '',
})

async function handleSubmit(): Promise<void> {
  clearAll()
  cargando.value = true
  try {
    await authStore.registrar({
      nombre_usuario: form.nombre_usuario.trim(),
      nombre: form.nombre.trim(),
      apellido: form.apellido.trim(),
      email: form.email.trim(),
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    showSuccess('Cuenta creada correctamente. Ya puedes completar tu perfil.')
    await router.push({ name: 'inicio' })
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo completar el registro.'))
    }
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <AuthLayout>
    <div class="space-y-6">
      <div class="space-y-2">
        <p class="eyebrow flex items-center gap-2 text-navy-500">
          <span class="w-1.5 h-1.5 rounded-full bg-acid-400" aria-hidden="true" />
          Nuevo postulante
        </p>
        <h2 class="font-display text-[1.65rem] font-extrabold text-navy-950 leading-tight">
          Crear cuenta
        </h2>
        <p class="text-sm text-ink-500 leading-relaxed">
          Regístrate como postulante para estructurar tu perfil profesional.
        </p>
      </div>

      <form class="space-y-4" @submit.prevent="handleSubmit">
        <Input
          v-model="form.nombre_usuario"
          label="Nombre de usuario"
          placeholder="Ej. lucia"
          autocomplete="username"
          :maxlength="40"
          hint="Será tu usuario para iniciar sesión. Solo letras, números, guiones y guiones bajos."
          :error="getError('nombre_usuario')"
          required
          @input="clearField('nombre_usuario')"
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Input
            v-model="form.nombre"
            label="Nombre"
            placeholder="Ej. María"
            autocomplete="given-name"
            :maxlength="80"
            :error="getError('nombre')"
            required
            @input="clearField('nombre')"
          />
          <Input
            v-model="form.apellido"
            label="Apellido"
            placeholder="Ej. Fernández"
            autocomplete="family-name"
            :maxlength="80"
            :error="getError('apellido')"
            required
            @input="clearField('apellido')"
          />
        </div>

        <Input
          v-model="form.email"
          label="Correo electrónico"
          type="email"
          placeholder="correo@ejemplo.com"
          autocomplete="email"
          :maxlength="120"
          :error="getError('email')"
          required
          @input="clearField('email')"
        />

        <Input
          v-model="form.password"
          label="Contraseña"
          type="password"
          placeholder="Mínimo 8 caracteres"
          autocomplete="new-password"
          hint="Usa al menos 8 caracteres combinando letras y números."
          :error="getError('password')"
          required
          @input="clearField('password')"
        />

        <Input
          v-model="form.password_confirmation"
          label="Confirmar contraseña"
          type="password"
          placeholder="Repite tu contraseña"
          autocomplete="new-password"
          :error="getError('password_confirmation')"
          required
          @input="clearField('password_confirmation')"
        />

        <div class="pt-1">
          <Button type="submit" variant="accent" block :loading="cargando"> Registrarme </Button>
        </div>
      </form>

      <p class="pt-5 text-center text-sm text-ink-500 border-t border-border">
        ¿Ya tienes una cuenta?
        <RouterLink
          to="/login"
          class="font-semibold text-navy-800 hover:text-navy-950 underline decoration-acid-400 decoration-2 underline-offset-4 transition-colors"
        >
          Inicia sesión
        </RouterLink>
      </p>
    </div>
  </AuthLayout>
</template>
