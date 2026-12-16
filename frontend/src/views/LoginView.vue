<script setup lang="ts">
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { User } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { extractErrorMessage } from '@/services/api'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import AuthLayout from '@/layouts/AuthLayout.vue'
import Input from '@/components/ui/Input.vue'
import Button from '@/components/ui/Button.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { getError, setFromError, clearField, clearAll } = useFormErrors()
const { showSuccess, showError } = useToast()

const cargando = ref(false)
const form = reactive({
  nombre_usuario: '',
  password: '',
})

async function handleSubmit(): Promise<void> {
  clearAll()
  cargando.value = true
  try {
    await authStore.login({
      nombre_usuario: form.nombre_usuario.trim(),
      password: form.password,
    })
    showSuccess('Bienvenido de nuevo.')
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    await router.push(redirect)
  } catch (error) {
    const esValidacion = setFromError(error)
    if (!esValidacion) {
      showError(extractErrorMessage(error, 'No se pudo iniciar sesión.'))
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
          Acceso
        </p>
        <h2 class="font-display text-[1.65rem] font-extrabold text-navy-950 leading-tight">
          Iniciar sesión
        </h2>
        <p class="text-sm text-ink-500 leading-relaxed">
          Ingresa con tu nombre de usuario y contraseña para gestionar tu perfil.
        </p>
      </div>

      <form class="space-y-4" @submit.prevent="handleSubmit">
        <Input
          v-model="form.nombre_usuario"
          label="Nombre de usuario"
          type="text"
          placeholder="Ej. favio"
          autocomplete="username"
          :maxlength="40"
          :error="getError('nombre_usuario')"
          required
          @input="clearField('nombre_usuario')"
        >
          <template #prefix>
            <User class="w-4 h-4" />
          </template>
        </Input>

        <Input
          v-model="form.password"
          label="Contraseña"
          type="password"
          placeholder="Ingresa tu contraseña"
          autocomplete="current-password"
          :error="getError('password')"
          required
          @input="clearField('password')"
        />

        <div class="pt-1">
          <Button type="submit" variant="accent" block :loading="cargando"> Iniciar sesión </Button>
        </div>
      </form>

      <p class="pt-5 text-center text-sm text-ink-500 border-t border-border">
        ¿No tienes una cuenta?
        <RouterLink
          to="/registro"
          class="font-semibold text-navy-800 hover:text-navy-950 underline decoration-acid-400 decoration-2 underline-offset-4 transition-colors"
        >
          Crear cuenta
        </RouterLink>
      </p>
    </div>
  </AuthLayout>
</template>
