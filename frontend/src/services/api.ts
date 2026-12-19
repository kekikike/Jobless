import axios, { AxiosError } from 'axios'
import type { ValidationErrors } from '@/types/models'

const TOKEN_KEY = 'jobless_token'

export function getStoredToken(): string | null {
  return localStorage.getItem(TOKEN_KEY)
}

export function setStoredToken(token: string | null): void {
  if (token) {
    localStorage.setItem(TOKEN_KEY, token)
  } else {
    localStorage.removeItem(TOKEN_KEY)
  }
}

let onUnauthorizedCallback: (() => void) | null = null

export function registerUnauthorizedHandler(handler: () => void): void {
  onUnauthorizedCallback = handler
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = getStoredToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401) {
      const requestUrl = error.config?.url ?? ''
      const esRutaPublicaAuth = requestUrl.includes('/login') || requestUrl.includes('/registro')

      if (!esRutaPublicaAuth && onUnauthorizedCallback) {
        onUnauthorizedCallback()
      }
    }
    return Promise.reject(error)
  },
)

interface ApiErrorPayload {
  message?: string
  errors?: ValidationErrors
}

export function extractValidationErrors(error: unknown): ValidationErrors {
  if (axios.isAxiosError<ApiErrorPayload>(error) && error.response?.status === 422) {
    return error.response.data?.errors ?? {}
  }
  return {}
}

export function extractErrorMessage(
  error: unknown,
  fallback = 'Ocurrió un error inesperado. Intenta nuevamente.',
): string {
  if (axios.isAxiosError<ApiErrorPayload>(error)) {
    const data = error.response?.data
    if (error.response?.status === 422 && data?.errors) {
      const primerCampo = Object.values(data.errors).flat()[0]
      if (primerCampo) {
        return primerCampo
      }
    }
    if (data?.message) {
      return data.message
    }
    if (!error.response) {
      return 'No se pudo conectar con el servidor. Verifica tu conexión.'
    }
  }
  return fallback
}

export default api
