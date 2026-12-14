import api from '@/services/api'
import type { AnalisisAfinidad, ModalidadOferta, OfertaLaboral } from '@/types/models'

export interface OfertasPaginadasResponse {
  data: OfertaLaboral[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export async function listarOfertas(params?: {
  buscar?: string
  modalidad?: ModalidadOferta | ''
  id_habilidad?: number | ''
  page?: number
}): Promise<OfertasPaginadasResponse> {
  const { data } = await api.get<OfertasPaginadasResponse>('/ofertas', { params })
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
  const { data } = await api.post<{ data: OfertaLaboral }>(
    `/ofertas/${idOferta}/extraer-skills`,
    { usar_ia: usarIA },
  )
  return data.data
}
