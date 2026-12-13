import api from './api'
import type { Habilidad, HabilidadSyncItem, Perfil } from '@/types/models'

export const habilidadService = {
  async buscarCatalogo(buscar = ''): Promise<Habilidad[]> {
    const { data } = await api.get<{ data: Habilidad[] }>('/habilidades', {
      params: buscar.trim() ? { buscar: buscar.trim() } : undefined,
    })
    return data.data
  },

  async sincronizarPerfil(habilidades: HabilidadSyncItem[]): Promise<Perfil> {
    const { data } = await api.put<{ data: Perfil }>('/perfil/habilidades', { habilidades })
    return data.data
  },
}
