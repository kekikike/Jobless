import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { authService, type LoginPayload, type RegistroPayload } from '@/services/authService'
import { getStoredToken, setStoredToken } from '@/services/api'
import type { Usuario } from '@/types/models'

export const useAuthStore = defineStore('auth', () => {
  const usuario = ref<Usuario | null>(null)
  const token = ref<string | null>(getStoredToken())
  const initialized = ref(false)
  const loading = ref(false)

  const estaAutenticado = computed(() => Boolean(token.value && usuario.value))
  const nombreCompleto = computed(() =>
    usuario.value ? `${usuario.value.nombre} ${usuario.value.apellido}`.trim() : '',
  )

  function establecerSesion(nuevoUsuario: Usuario, nuevoToken: string): void {
    usuario.value = nuevoUsuario
    token.value = nuevoToken
    setStoredToken(nuevoToken)
    initialized.value = true
  }

  function limpiarSesion(): void {
    usuario.value = null
    token.value = null
    setStoredToken(null)
    initialized.value = true
  }

  async function hidratarSesion(): Promise<void> {
    if (initialized.value) {
      return
    }
    const tokenActual = getStoredToken()
    if (!tokenActual) {
      limpiarSesion()
      return
    }

    token.value = tokenActual
    loading.value = true
    try {
      usuario.value = await authService.me()
    } catch {
      limpiarSesion()
    } finally {
      loading.value = false
      initialized.value = true
    }
  }

  async function registrar(payload: RegistroPayload): Promise<Usuario> {
    loading.value = true
    try {
      const res = await authService.registro(payload)
      establecerSesion(res.usuario, res.token)
      return res.usuario
    } finally {
      loading.value = false
    }
  }

  async function login(payload: LoginPayload): Promise<Usuario> {
    loading.value = true
    try {
      const res = await authService.login(payload)
      establecerSesion(res.usuario, res.token)
      return res.usuario
    } finally {
      loading.value = false
    }
  }

  async function logout(): Promise<void> {
    loading.value = true
    try {
      if (token.value) {
        await authService.logout()
      }
    } finally {
      limpiarSesion()
      loading.value = false
    }
  }

  return {
    usuario,
    token,
    initialized,
    loading,
    estaAutenticado,
    nombreCompleto,
    establecerSesion,
    limpiarSesion,
    hidratarSesion,
    registrar,
    login,
    logout,
  }
})
