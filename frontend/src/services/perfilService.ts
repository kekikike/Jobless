import api from './api'
import type { Perfil } from '@/types/models'

export interface ActualizarPerfilPayload {
  titular: string
  resumen: string | null
  ubicacion: string | null
}

export const perfilService = {
  async obtener(): Promise<Perfil> {
    const { data } = await api.get<{ data: Perfil }>('/perfil')
    return data.data
  },

  async actualizar(payload: ActualizarPerfilPayload): Promise<Perfil> {
    const { data } = await api.put<{ data: Perfil }>('/perfil', payload)
    return data.data
  },
}
