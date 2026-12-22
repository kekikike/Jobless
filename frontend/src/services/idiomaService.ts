import api from './api'
import type { Idioma, IdiomaSyncItem, Perfil } from '@/types/models'

export const idiomaService = {
  async buscarCatalogo(buscar = ''): Promise<Idioma[]> {
    const { data } = await api.get<{ data: Idioma[] }>('/idiomas', {
      params: buscar.trim() ? { buscar: buscar.trim() } : undefined,
    })
    return data.data
  },

  async sincronizarPerfil(idiomas: IdiomaSyncItem[]): Promise<Perfil> {
    const { data } = await api.put<{ data: Perfil }>('/perfil/idiomas', { idiomas })
    return data.data
  },
}
