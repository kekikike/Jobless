import api from '@/services/api'
import type {
  AnalisisAfinidad,
  FacetaIdioma,
  FacetaModalidad,
  FacetaTecnologia,
  IdiomaOferta,
  ModalidadOferta,
  OfertaLaboral,
} from '@/types/models'

export interface OfertasPaginadasResponse {
  data: OfertaLaboral[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    facetas?: FacetaTecnologia[]
    modalidades?: FacetaModalidad[]
    idiomas?: FacetaIdioma[]
  }
}

export async function listarOfertas(params?: {
  buscar?: string
  modalidad?: ModalidadOferta | ''
  idioma?: IdiomaOferta | ''
  id_habilidad?: number | ''
  tecnologias?: number[]
  modo?: 'any' | 'all'
  page?: number
  por_pagina?: number
}): Promise<OfertasPaginadasResponse> {
  const tecnologias = params?.tecnologias?.length ? params.tecnologias.join(',') : undefined
  const { data } = await api.get<OfertasPaginadasResponse>('/ofertas', {
    params: {
      buscar: params?.buscar,
      modalidad: params?.modalidad || undefined,
      idioma: params?.idioma || undefined,
      id_habilidad: params?.id_habilidad,
      tecnologias,
      modo: params?.modo,
      page: params?.page,
      por_pagina: params?.por_pagina,
    },
  })
  return data
}

export async function obtenerOferta(id: number): Promise<OfertaLaboral> {
  const { data } = await api.get<{ data: OfertaLaboral }>(`/ofertas/${id}`)
  return data.data
}

export async function analizarAfinidad(
  idOferta: number,
  forzarIA = false,
): Promise<AnalisisAfinidad> {
  const { data } = await api.post<{ data: AnalisisAfinidad }>(`/ofertas/${idOferta}/afinidad`, {
    forzar_ia: forzarIA,
  })
  return data.data
}

export async function extraerSkillsOferta(
  idOferta: number,
  usarIA = false,
): Promise<OfertaLaboral> {
  const { data } = await api.post<{ data: OfertaLaboral }>(`/ofertas/${idOferta}/extraer-skills`, {
    usar_ia: usarIA,
  })
  return data.data
}
