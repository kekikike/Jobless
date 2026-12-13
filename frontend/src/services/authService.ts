import api from './api'
import type { AuthResponse, Usuario } from '@/types/models'

export interface RegistroPayload {
  nombre_usuario: string
  nombre: string
  apellido: string
  email: string
  password: string
  password_confirmation: string
}

export interface LoginPayload {
  nombre_usuario: string
  password: string
}

export const authService = {
  async registro(payload: RegistroPayload): Promise<AuthResponse> {
    const { data } = await api.post<{ data: AuthResponse }>('/registro', payload)
    return data.data
  },

  async login(payload: LoginPayload): Promise<AuthResponse> {
    const { data } = await api.post<{ data: AuthResponse }>('/login', payload)
    return data.data
  },

  async logout(): Promise<void> {
    await api.post('/logout')
  },

  async me(): Promise<Usuario> {
    const { data } = await api.get<{ data: Usuario }>('/me')
    return data.data
  },
}
