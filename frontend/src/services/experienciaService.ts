import api from './api'
import type { Experiencia } from '@/types/models'

export interface ExperienciaPayload {
  empresa: string
  cargo: string
  descripcion: string | null
  fecha_inicio: string
  fecha_fin: string | null
}

export const experienciaService = {
  async listar(): Promise<Experiencia[]> {
    const { data } = await api.get<{ data: Experiencia[] }>('/perfil/experiencias')
    return data.data
  },

  async crear(payload: ExperienciaPayload): Promise<Experiencia> {
    const { data } = await api.post<{ data: Experiencia }>('/perfil/experiencias', payload)
    return data.data
  },

  async actualizar(id: number, payload: ExperienciaPayload): Promise<Experiencia> {
    const { data } = await api.put<{ data: Experiencia }>(`/perfil/experiencias/${id}`, payload)
    return data.data
  },

  async eliminar(id: number): Promise<void> {
    await api.delete(`/perfil/experiencias/${id}`)
  },
}
