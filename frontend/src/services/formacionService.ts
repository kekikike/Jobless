import api from './api'
import type { Formacion } from '@/types/models'

export interface FormacionPayload {
  institucion: string
  titulo: string
  fecha_inicio: string
  fecha_fin: string | null
}

export const formacionService = {
  async listar(): Promise<Formacion[]> {
    const { data } = await api.get<{ data: Formacion[] }>('/perfil/formaciones')
    return data.data
  },

  async crear(payload: FormacionPayload): Promise<Formacion> {
    const { data } = await api.post<{ data: Formacion }>('/perfil/formaciones', payload)
    return data.data
  },

  async actualizar(id: number, payload: FormacionPayload): Promise<Formacion> {
    const { data } = await api.put<{ data: Formacion }>(`/perfil/formaciones/${id}`, payload)
    return data.data
  },

  async eliminar(id: number): Promise<void> {
    await api.delete(`/perfil/formaciones/${id}`)
  },
}
