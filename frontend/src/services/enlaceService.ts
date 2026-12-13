import api from './api'
import type { EnlaceProfesional } from '@/types/models'

export interface EnlacePayload {
  tipo: string
  url: string
}

export const enlaceService = {
  async listar(): Promise<EnlaceProfesional[]> {
    const { data } = await api.get<{ data: EnlaceProfesional[] }>('/perfil/enlaces')
    return data.data
  },

  async crear(payload: EnlacePayload): Promise<EnlaceProfesional> {
    const { data } = await api.post<{ data: EnlaceProfesional }>('/perfil/enlaces', payload)
    return data.data
  },

  async actualizar(id: number, payload: EnlacePayload): Promise<EnlaceProfesional> {
    const { data } = await api.put<{ data: EnlaceProfesional }>(`/perfil/enlaces/${id}`, payload)
    return data.data
  },

  async eliminar(id: number): Promise<void> {
    await api.delete(`/perfil/enlaces/${id}`)
  },
}
